<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\StudentWriter;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::orderByDesc('id')->get();
        return view('admin.students.index', compact('students'));
    }

    public function create()
    {
        return view('admin.students.create');
    }

    public function store(Request $request, StudentWriter $writer)
    {
        $writer->saveAdmin($request);
        return redirect()->route('admin.students.index')
            ->with('success', __('Student information was added successfully.'));
    }

    public function edit(Student $student)
    {
        return view('admin.students.edit', compact('student'));
    }

    public function update(Request $request, Student $student, StudentWriter $writer)
    {
        $writer->saveAdmin($request, $student);
        return redirect()->route('admin.students.index')
            ->with('success', __('Student information was updated successfully.'));
    }

    public function destroy(Student $student, StudentWriter $writer)
    {
        $writer->delete($student);
        return redirect()->route('admin.students.index')
            ->with('success', __('Student information was deleted successfully.'));
    }
}
