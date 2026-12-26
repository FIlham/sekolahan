<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicYearRequest;
use App\Models\AcademicYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index(): LengthAwarePaginator
    {
        return AcademicYear::orderByDesc('starts_on')->orderByDesc('id')->paginate(25);
    }

    public function store(AcademicYearRequest $request): AcademicYear
    {
        return $this->save(new AcademicYear, $request->validated());
    }

    public function update(AcademicYearRequest $request, AcademicYear $academicYear): AcademicYear
    {
        return $this->save($academicYear, $request->validated());
    }

    public function destroy(AcademicYear $academicYear): Response
    {
        abort_if($academicYear->classrooms()->exists(), 409, 'Tahun ajaran masih memiliki kelas.');
        $academicYear->delete();

        return response()->noContent();
    }

    /**
     * Hanya satu tahun ajaran yang aktif.
     *
     * @param  array<string, mixed>  $data
     */
    private function save(AcademicYear $year, array $data): AcademicYear
    {
        return DB::transaction(function () use ($year, $data) {
            $year->fill($data)->save();

            if ($year->is_active) {
                AcademicYear::whereKeyNot($year->id)->where('is_active', true)->update(['is_active' => false]);
            }

            return $year;
        });
    }
}
