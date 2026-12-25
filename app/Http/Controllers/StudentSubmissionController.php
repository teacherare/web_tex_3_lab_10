<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Services\StudentWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class StudentSubmissionController extends Controller
{
    public function form(Request $request)
    {
        Gate::authorize('submit', Student::class);

        $student = Student::where('user_id', $request->user()->id)->first();

        return view('sahifalar.student-form', compact('student'));
    }

    public function store(Request $request, StudentWriter $writer)
    {
        $student = $writer->saveOwn($request);

        return redirect()->route('student.form')->with('status',
            $student->status === 'approved'
                ? __('Your information has been saved and approved.')
                : __('Your information is awaiting administrator approval.'));
    }

    public function photo(Student $student, string $field)
    {
        abort_unless(in_array($field, ['card_photo', 'profile_photo'], true), 404);

        $public = $student->status === 'approved' && (
            $student->user_id === null || User::whereKey($student->user_id)
                ->where('is_active', true)->whereNotNull('email_verified_at')->exists()
        );

        abort_unless($public || Gate::allows('update', $student), 404);

        $path = $student->$field;
        abort_unless($path, 404);
        $disk = Storage::disk(StudentWriter::diskFor($path));
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
