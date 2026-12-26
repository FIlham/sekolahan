<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        return Student::when($request->string('q')->toString(), fn ($q, $term) =>
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('nis', $term)))
            ->orderBy('name')->paginate(25);
    }

    public function store(Request $request)
    {
        return Student::create($request->validate([
            'nis' => 'required|string|unique:students',
            'nisn' => 'nullable|digits:10|unique:students',
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'birth_date' => 'nullable|date|before:today',
        ]));
    }
}
