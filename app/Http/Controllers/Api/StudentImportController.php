<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\StudentImporter;
use Illuminate\Http\Request;

class StudentImportController extends Controller
{
    /**
     * @return array{created: int, existing: int, enrolled: int, warnings: list<string>}
     */
    public function store(Request $request, StudentImporter $importer): array
    {
        $data = $request->validate([
            'file' => 'required|file|max:5120|extensions:csv,xlsx|mimes:csv,txt,xlsx',
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
        ]);

        return $importer->import(
            $data['file'],
            isset($data['academic_year_id']) ? AcademicYear::find($data['academic_year_id']) : null,
            $request->user(),
        );
    }
}
