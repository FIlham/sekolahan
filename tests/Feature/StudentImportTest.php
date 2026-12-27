<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->role(Role::Admin)->create(), ['*']);
    }

    private function importCsv(string $content, ?AcademicYear $year = null): TestResponse
    {
        return $this->postJson('/api/students/import', array_filter([
            'file' => UploadedFile::fake()->createWithContent('siswa.csv', $content),
            'academic_year_id' => $year?->id,
        ]));
    }

    #[TestWith([','])]
    #[TestWith([';'])]
    public function test_impor_csv_membuat_siswa_dan_penempatan_lalu_aman_diulang(string $delimiter): void
    {
        $classroom = Classroom::factory()->create(['name' => 'VII-A']);
        $csv = "\u{FEFF}".str_replace(',', $delimiter, "NIS,Nama,Jenis Kelamin,NISN,Tanggal Lahir,Kelas\r\n"
            ."0001,Aisyah,P,0012345678,20/05/2013,vii-a\r\n"
            ."0002,Budi,l,,2013-01-02,VII-A\r\n"
            ."0003,Citra,P,,,\r\n");

        $this->importCsv($csv, $classroom->academicYear)
            ->assertOk()->assertExactJson(['created' => 3, 'existing' => 0, 'enrolled' => 2, 'warnings' => []]);
        $this->importCsv($csv, $classroom->academicYear)
            ->assertOk()->assertExactJson(['created' => 0, 'existing' => 3, 'enrolled' => 0, 'warnings' => []]);

        $this->assertDatabaseCount('students', 3);
        $this->assertDatabaseHas('students', ['nis' => '0001', 'nisn' => '0012345678', 'name' => 'Aisyah',
            'gender' => 'P', 'birth_date' => '2013-05-20', 'status' => 'active']);
        $this->assertSame(2, $classroom->enrollments()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'students.imported']);
    }

    public function test_impor_xlsx_membaca_tanggal_dan_angka_dari_excel(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'impor');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['nis', 'nisn', 'nama', 'jenis_kelamin', 'tanggal_lahir']));
        $writer->addRow(new Row([
            ...Row::fromValues([260001, 12345678, 'Aisyah', 'P'])->getCells(),
            Cell::fromValue(new DateTimeImmutable('2013-05-20'), (new Style)->setFormat('dd/mm/yyyy')),
        ]));
        $writer->close();

        $this->postJson('/api/students/import', ['file' => new UploadedFile($path, 'siswa.xlsx', test: true)])
            ->assertOk()->assertJson(['created' => 1,
                'warnings' => ['Baris 2: NISN dilengkapi nol di depan menjadi 0012345678.']]);
        unlink($path);

        $student = Student::sole();
        $this->assertSame(['260001', '0012345678', '2013-05-20'],
            [$student->nis, $student->nisn, $student->birth_date]);
    }

    public function test_satu_baris_salah_membatalkan_seluruh_impor_dan_menyebut_nomor_barisnya(): void
    {
        $this->importCsv("nis,nama,jenis_kelamin,tanggal_lahir\n1,Aisyah,P,\n\n2,,X,31/02/2013\n1,Citra,P,\n")
            ->assertUnprocessable()->assertExactJson([
                'message' => 'Kolom nama wajib diisi. (and 3 more errors)',
                'errors' => [
                    'baris_4' => ['Kolom nama wajib diisi.', 'Jenis kelamin harus L atau P.',
                        'Tanggal lahir harus berformat YYYY-MM-DD atau DD/MM/YYYY.'],
                    'baris_5' => ['NIS 1 sama dengan baris 2.'],
                ],
            ]);

        $this->assertDatabaseEmpty('students');
    }

    public function test_siswa_lama_tidak_ditimpa_tetapi_penempatannya_dilengkapi(): void
    {
        $student = Student::factory()->create(['nis' => '260001', 'name' => 'Nama Benar']);
        $classroom = Classroom::factory()->create(['name' => 'VII-A']);

        $this->importCsv("nis,nama,jenis_kelamin,kelas\n260001,Nama Lain,L,VII-A\n", $classroom->academicYear)
            ->assertOk()->assertJson(['created' => 0, 'existing' => 1, 'enrolled' => 1]);

        $this->assertSame('Nama Benar', $student->refresh()->name);
        $this->assertSame($classroom->id, $student->enrollments()->sole()->classroom_id);
    }

    public function test_menolak_kelas_yang_tidak_ada_dan_siswa_yang_sudah_di_kelas_lain(): void
    {
        $placed = Enrollment::factory()->create();
        Classroom::factory()->for($placed->academicYear)->create(['name' => 'VII-Z']);

        $this->importCsv("nis,nama,jenis_kelamin,kelas\n{$placed->student->nis},A,L,VII-Z\n999,B,P,IX-Q\n", $placed->academicYear)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['baris_2', 'baris_3']);

        $this->assertDatabaseCount('students', 1);
    }

    public function test_menolak_siswa_tidak_aktif_dan_nisn_milik_siswa_lain(): void
    {
        $classroom = Classroom::factory()->create(['name' => 'VII-A']);
        $graduated = Student::factory()->create(['status' => 'graduated']);

        $this->importCsv("nis,nama,jenis_kelamin,nisn,kelas\n{$graduated->nis},A,L,,VII-A\n999,B,P,{$graduated->nisn},\n",
            $classroom->academicYear)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['baris_2', 'baris_3']);

        $this->assertDatabaseEmpty('enrollments');
    }

    public function test_kolom_kelas_membutuhkan_tahun_ajaran(): void
    {
        $this->importCsv("nis,nama,jenis_kelamin,kelas\n1,Aisyah,P,VII-A\n")
            ->assertUnprocessable()->assertOnlyJsonValidationErrors('academic_year_id');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unreadableFiles(): array
    {
        return [
            'kolom wajib hilang' => ["nis,nama\n1,Aisyah\n", 'Kolom wajib tidak ditemukan: jenis_kelamin.'],
            'hanya judul kolom' => ["nis,nama,jenis_kelamin\n", 'File tidak berisi data siswa.'],
            'terlalu banyak baris' => ["nis,nama,jenis_kelamin\n".implode('', array_map(
                fn (int $i) => "{$i},Siswa,L\n", range(1, 2001))), 'Maksimal 2000 baris per file.'],
            'sel terlalu panjang' => ["nis,nama,jenis_kelamin\n1,".str_repeat('a', 1001).",L\n",
                'Sel di file terlalu panjang (maksimal 1000 karakter).'],
        ];
    }

    #[DataProvider('unreadableFiles')]
    public function test_menolak_file_yang_isinya_tidak_sesuai(string $content, string $message): void
    {
        $this->importCsv($content)->assertUnprocessable()->assertJsonValidationErrors(['file' => $message]);

        $this->assertDatabaseEmpty('students');
    }

    public function test_menolak_file_yang_bukan_spreadsheet(): void
    {
        foreach (['siswa.pdf', 'siswa.xlsx'] as $name) {
            $this->postJson('/api/students/import', ['file' => UploadedFile::fake()->createWithContent($name, 'bukan excel')])
                ->assertUnprocessable()->assertOnlyJsonValidationErrors('file');
        }
    }

    public function test_csv_bawaan_excel_dan_kolom_asing_tetap_terbaca(): void
    {
        $this->importCsv(mb_convert_encoding("nis;nama;jenis_kelamin;hobi\n1;René;L;catur\n", 'Windows-1252', 'UTF-8'))
            ->assertOk()->assertJson(['created' => 1, 'warnings' => ['Kolom hobi tidak dikenal dan diabaikan.']]);

        $this->assertSame('René', Student::sole()->name);
    }

    public function test_menerima_2000_baris(): void
    {
        $classroom = Classroom::factory()->create(['name' => 'VII-A']);
        $lines = array_map(fn (int $i) => "{$i},Siswa {$i},L,VII-A\n", range(1, 2000));

        $this->importCsv("nis,nama,jenis_kelamin,kelas\n".implode('', $lines), $classroom->academicYear)
            ->assertOk()->assertJson(['created' => 2000, 'enrolled' => 2000]);
    }
}
