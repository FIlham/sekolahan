<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX;

/** Semua baris diperiksa dulu. Bila ada satu saja yang salah, tidak ada yang disimpan. */
class StudentImporter
{
    private const MAX_ROWS = 2000;

    private const MAX_CELL_LENGTH = 1000;

    private const REQUIRED_COLUMNS = ['nis', 'nama', 'jenis_kelamin'];

    private const OPTIONAL_COLUMNS = ['nisn', 'tanggal_lahir', 'kelas'];

    /** @var array<string, list<string>> */
    private array $errors = [];

    /** @var list<string> */
    private array $warnings = [];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @return array{created: int, existing: int, enrolled: int, warnings: list<string>}
     */
    public function import(UploadedFile $file, ?AcademicYear $year, User $by): array
    {
        $this->errors = $this->warnings = [];
        $rows = $this->read($file);

        if (! $year && $rows->contains(fn (array $row) => $row['kelas'] !== null)) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Tahun ajaran wajib dipilih karena kolom kelas terisi.',
            ]);
        }

        $rows->each($this->validateRow(...));
        $this->rejectDuplicates($rows, 'nis');
        $this->rejectDuplicates($rows, 'nisn');
        $this->throwIfInvalid();

        try {
            return DB::transaction(fn () => $this->save($rows, $year, $by));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['file' => 'Data siswa berubah saat impor berjalan. Silakan ulangi.']);
        }
    }

    /**
     * @param  Collection<int, array<string, ?string>>  $rows
     * @return array{created: int, existing: int, enrolled: int, warnings: list<string>}
     */
    private function save(Collection $rows, ?AcademicYear $year, User $by): array
    {
        $students = Student::whereIn('nis', $rows->pluck('nis'))->get()->keyBy(fn (Student $s) => Str::lower($s->nis));
        $nisnOwners = Student::whereIn('nisn', $rows->pluck('nisn')->filter())->pluck('nis', 'nisn');
        $classrooms = $year
            ? Classroom::whereBelongsTo($year)->get()->keyBy(fn (Classroom $c) => Str::lower($c->name))
            : collect();
        $placements = $year
            ? Enrollment::whereBelongsTo($year)->whereIn('student_id', $students->pluck('id'))->pluck('classroom_id', 'student_id')
            : collect();

        $newStudents = [];
        $newPlacements = [];

        foreach ($rows as $line => $row) {
            $student = $students->get(Str::lower($row['nis']));
            $nisnOwner = $nisnOwners->get($row['nisn'] ?? '');

            if ($nisnOwner !== null && Str::lower($nisnOwner) !== Str::lower($row['nis'])) {
                $this->fail($line, "NISN {$row['nisn']} sudah dipakai siswa dengan NIS {$nisnOwner}.");
            }

            if (! $student) {
                $newStudents[] = ['nis' => $row['nis'], 'nisn' => $row['nisn'], 'name' => $row['nama'],
                    'gender' => $row['jenis_kelamin'], 'birth_date' => $row['tanggal_lahir'],
                    'status' => StudentStatus::Active->value, 'created_at' => now(), 'updated_at' => now()];
            }

            if ($row['kelas'] === null) {
                continue;
            }

            $classroom = $classrooms->get(Str::lower($row['kelas']));
            $currentClassroomId = $student ? $placements->get($student->id) : null;

            if (! $classroom) {
                $this->fail($line, "Kelas {$row['kelas']} tidak ada di tahun ajaran {$year->name}.");
            } elseif ($currentClassroomId !== null && $currentClassroomId != $classroom->id) {
                $this->fail($line, "Siswa {$row['nis']} sudah ditempatkan di kelas lain pada tahun ajaran ini.");
            } elseif ($currentClassroomId === null && $student && $student->status !== StudentStatus::Active) {
                $this->fail($line, "Siswa {$row['nis']} tidak aktif sehingga tidak bisa ditempatkan.");
            } elseif ($currentClassroomId === null) {
                $newPlacements[$row['nis']] = $classroom->id;
            }
        }

        $this->throwIfInvalid();

        foreach (array_chunk($newStudents, 500) as $chunk) {
            Student::insert($chunk);
        }

        $ids = Student::whereIn('nis', array_map(strval(...), array_keys($newPlacements)))->pluck('id', 'nis')
            ->mapWithKeys(fn (int $id, string|int $nis) => [Str::lower((string) $nis) => $id]);
        $enrollments = collect($newPlacements)->map(fn (int $classroomId, string|int $nis) => [
            'student_id' => $ids[Str::lower((string) $nis)],
            'classroom_id' => $classroomId,
            'academic_year_id' => $year?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($enrollments->chunk(500) as $chunk) {
            Enrollment::insert($chunk->values()->all());
        }

        $counts = ['created' => count($newStudents), 'existing' => $students->count(), 'enrolled' => $enrollments->count()];
        $this->audit->log($by, 'students.imported', 'students', $counts);

        return [...$counts, 'warnings' => $this->warnings];
    }

    /**
     * Kunci hasil adalah nomor baris di file, supaya pesan kesalahan mudah dicari.
     *
     * @return Collection<int, array<string, ?string>>
     */
    private function read(UploadedFile $file): Collection
    {
        $reader = $this->reader($file);
        $header = null;
        $rows = [];

        try {
            $reader->open($file->getRealPath());

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = array_map($this->normalizeCell(...), $row->toArray());

                    if (array_filter($cells, fn (?string $cell) => $cell !== null) === []) {
                        continue;
                    }

                    if ($header === null) {
                        $header = $this->readHeader($cells);

                        continue;
                    }

                    if (count($rows) === self::MAX_ROWS) {
                        throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_ROWS.' baris per file.']);
                    }

                    $rows[$line] = $this->mapRow($line, $header, $cells);
                }

                break; // hanya sheet pertama
            }
        } catch (OpenSpoutException) {
            throw ValidationException::withMessages(['file' => 'File tidak bisa dibaca. Simpan ulang sebagai CSV atau XLSX.']);
        } finally {
            $reader->close();
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi data siswa.']);
        }

        return collect($rows);
    }

    private function reader(UploadedFile $file): ReaderInterface
    {
        if (Str::lower($file->getClientOriginalExtension()) === 'xlsx') {
            $options = new XLSX\Options;
            $options->SHOULD_PRESERVE_EMPTY_ROWS = true; // agar nomor baris sama dengan di Excel

            return new XLSX\Reader($options);
        }

        $content = $file->getContent();
        $firstLine = strtok($content, "\r\n") ?: '';
        $options = new CSV\Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $options->FIELD_DELIMITER = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        if (! mb_check_encoding($content, 'UTF-8')) {
            $options->ENCODING = 'Windows-1252'; // bawaan Excel saat menyimpan CSV biasa
        }

        return new CSV\Reader($options);
    }

    private function normalizeCell(mixed $value): ?string
    {
        $text = match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_float($value) && floor($value) === $value => number_format($value, 0, '', ''),
            is_scalar($value) => Str::trim((string) $value),
            default => '',
        };

        if (mb_strlen($text) > self::MAX_CELL_LENGTH) {
            throw ValidationException::withMessages([
                'file' => 'Sel di file terlalu panjang (maksimal '.self::MAX_CELL_LENGTH.' karakter).',
            ]);
        }

        return $text === '' ? null : $text;
    }

    /**
     * @param  array<int, ?string>  $cells
     * @return array<string, int> nama kolom => posisi
     */
    private function readHeader(array $cells): array
    {
        $names = array_map(fn (?string $cell) => Str::snake(Str::lower($cell ?? '')), $cells);
        $known = [...self::REQUIRED_COLUMNS, ...self::OPTIONAL_COLUMNS];
        $missing = array_diff(self::REQUIRED_COLUMNS, $names);

        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'.']);
        }

        foreach (array_diff(array_filter($names), $known) as $ignored) {
            $this->warnings[] = "Kolom {$ignored} tidak dikenal dan diabaikan.";
        }

        return array_intersect_key(array_flip($names), array_flip($known));
    }

    /**
     * @param  array<string, int>  $header
     * @param  array<int, ?string>  $cells
     * @return array<string, ?string>
     */
    private function mapRow(int $line, array $header, array $cells): array
    {
        $row = array_fill_keys([...self::REQUIRED_COLUMNS, ...self::OPTIONAL_COLUMNS], null);

        foreach ($header as $column => $position) {
            $row[$column] = $cells[$position] ?? null;
        }

        $row['jenis_kelamin'] = $row['jenis_kelamin'] === null ? null : Str::upper($row['jenis_kelamin']);

        if (preg_match('/^\d{8,9}$/', $row['nisn'] ?? '')) {
            $row['nisn'] = str_pad($row['nisn'], 10, '0', STR_PAD_LEFT);
            $this->warnings[] = "Baris {$line}: NISN dilengkapi nol di depan menjadi {$row['nisn']}.";
        }

        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $row['tanggal_lahir'] ?? '', $date)) {
            $row['tanggal_lahir'] = sprintf('%s-%02d-%02d', $date[3], $date[2], $date[1]);
        }

        return $row;
    }

    /**
     * @param  array<string, ?string>  $row
     */
    private function validateRow(array $row, int $line): void
    {
        $validator = Validator::make($row, [
            'nis' => 'required|max:255',
            'nama' => 'required|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'nisn' => 'nullable|digits:10',
            'tanggal_lahir' => 'bail|nullable|date_format:Y-m-d|before:today',
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute terlalu panjang.',
            'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            'nisn.digits' => 'NISN harus 10 digit.',
            'tanggal_lahir.date_format' => 'Tanggal lahir harus berformat YYYY-MM-DD atau DD/MM/YYYY.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        foreach ($validator->errors()->all() as $message) {
            $this->fail($line, $message);
        }
    }

    /**
     * @param  Collection<int, array<string, ?string>>  $rows
     */
    private function rejectDuplicates(Collection $rows, string $column): void
    {
        $firstLines = [];

        foreach ($rows as $line => $row) {
            if ($row[$column] === null) {
                continue;
            }

            $value = Str::lower($row[$column]);

            if (isset($firstLines[$value])) {
                $this->fail($line, Str::upper($column)." {$row[$column]} sama dengan baris {$firstLines[$value]}.");
            }

            $firstLines[$value] ??= $line;
        }
    }

    private function fail(int $line, string $message): void
    {
        $this->errors["baris_{$line}"][] = $message;
    }

    private function throwIfInvalid(): void
    {
        if ($this->errors !== []) {
            throw ValidationException::withMessages($this->errors);
        }
    }
}
