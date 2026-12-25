<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StudentModerationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('moderate-students');

        $data = $request->validate([
            'status' => 'nullable|in:pending,approved,rejected,all',
        ]);
        $status = $data['status'] ?? 'pending';

        $students = Student::whereNotNull('user_id')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        // Review the exact record version shown on this page.
        $revisions = $students->getCollection()->mapWithKeys(
            fn (Student $student) => [$student->id => $this->revision($student)]
        );

        return view('admin.students.moderation', compact('students', 'status', 'revisions'));
    }

    public function update(Request $request, Student $student)
    {
        Gate::authorize('moderate-students');

        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:status,rejected|nullable|string|max:1000',
            'revision' => 'required|string|size:64',
        ]);

        DB::transaction(function () use ($request, $student, $data) {
            $record = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            abort_if($record->user_id === null, 403);

            if (!hash_equals($this->revision($record), $data['revision'])) {
                throw ValidationException::withMessages([
                    'revision' => __('The information has changed. Review the latest version before saving a decision.'),
                ]);
            }

            $approved = $data['status'] === 'approved';
            if ($approved && !User::whereKey($record->user_id)
                ->where('is_active', true)->whereNotNull('email_verified_at')->exists()) {
                throw ValidationException::withMessages([
                    'status' => __('Only information linked to an active, verified account can be approved.'),
                ]);
            }

            $record->forceFill([
                'status' => $data['status'],
                'approved_at' => $approved ? now() : null,
                'approved_by' => $approved ? $request->user()->id : null,
                'rejection_reason' => $approved ? null : $data['rejection_reason'],
            ])->saveOrFail();
        });

        return redirect()->route('admin.students.moderation.index')
            ->with('moderation_status', __('The moderation decision has been saved.'));
    }

    private function revision(Student $student): string
    {
        $attributes = $student->getRawOriginal();
        ksort($attributes);
        return hash('sha256', serialize($attributes));
    }
}
