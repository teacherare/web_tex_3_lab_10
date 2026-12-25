<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class StudentWriter
{
    private const FILE_FIELDS = [
        'card_photo' => 'cards',
        'profile_photo' => 'profiles',
    ];

    public function saveOwn(Request $request): Student
    {
        $request->validate(['publish_consent' => 'accepted']);
        $data = $this->validateStudent($request);
        $userId = $request->user()->id;

        return $this->write(function (&$newFiles, &$oldFiles) use ($request, $data, $userId) {
            // Serialize submissions by the same account, including first creation.
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('submit', Student::class);

            $student = Student::where('user_id', $userId)
                ->lockForUpdate()->first();

            if ($student) {
                Gate::forUser($user)->authorize('update', $student);
            } else {
                $student = new Student();
            }

            $approved = $user->role === 'extended_user';
            $student->forceFill([
                'user_id' => $userId,
                'status' => $approved ? 'approved' : 'pending',
                'approved_at' => $approved ? now() : null,
                'approved_by' => null,
                'rejection_reason' => null,
            ]);

            return $this->saveRecord($request, $student, $data, $newFiles, $oldFiles);
        });
    }

    public function saveAdmin(Request $request, ?Student $student = null): Student
    {
        $data = $this->validateStudent($request);
        $id = $student?->id;

        return $this->write(function (&$newFiles, &$oldFiles) use ($request, $data, $id) {
            if ($id === null) {
                $record = new Student();
                $record->forceFill([
                    'status' => 'approved',
                    'approved_at' => now(),
                    'approved_by' => $request->user()->id,
                ]);
            } else {
                $record = Student::whereKey($id)->lockForUpdate()->firstOrFail();
                // Editing by an administrator does not implicitly change moderation.
            }

            return $this->saveRecord($request, $record, $data, $newFiles, $oldFiles);
        });
    }

    public function delete(Student $student): void
    {
        $paths = DB::transaction(function () use ($student) {
            $record = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $paths = [];
            foreach (self::FILE_FIELDS as $field => $directory) {
                if ($record->$field) {
                    $paths[] = $record->$field;
                }
            }
            if (!$record->delete()) {
                throw new RuntimeException('Record could not be deleted.');
            }
            return $paths;
        });
        $this->deleteFiles($paths);
    }

    private function validateStudent(Request $request): array
    {
        return $request->validate([
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:short_description,profile_description',
            'translations.uz.short_description' => 'nullable|string|max:10000',
            'translations.uz.profile_description' => 'nullable|string|max:10000',
            'category' => 'required|in:bachelor,master,other',
            'name' => 'required|string|max:150',
            'card_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'short_description' => 'nullable|string|max:10000',
            'profile_description' => 'nullable|string|max:10000',
        ]);
    }

    private function saveRecord(Request $request, Student $student, array $data,
        array &$newFiles, array &$oldFiles): Student
    {
        $linked = $student->user_id !== null;
        $disk = $linked ? 'local' : 'public';
        $prefix = $linked ? 'student-submissions/' : 'students/';

        foreach (self::FILE_FIELDS as $field => $directory) {
            unset($data[$field]);
            if (!$request->hasFile($field)) {
                continue;
            }

            $path = $request->file($field)->store($prefix . $directory, $disk);
            if ($path === false) {
                throw ValidationException::withMessages([
                    $field => __('The image could not be saved.'),
                ]);
            }
            $newFiles[] = $path;
            $data[$field] = $path;
            if ($student->$field) {
                $oldFiles[] = $student->$field;
            }
        }

        if (!$student->fill($data)->save()) {
            throw new RuntimeException('Record could not be saved.');
        }
        return $student;
    }

    private function write(Closure $callback): Student
    {
        $newFiles = [];
        $oldFiles = [];
        try {
            $student = DB::transaction(function () use ($callback, &$newFiles, &$oldFiles) {
                return $callback($newFiles, $oldFiles);
            });
        } catch (Throwable $e) {
            $this->deleteFiles($newFiles);
            throw $e;
        }
        $this->deleteFiles($oldFiles);
        return $student;
    }

    public static function diskFor(string $path): string
    {
        return str_starts_with($path, 'student-submissions/') ? 'local' : 'public';
    }

    private function deleteFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if (!Storage::disk(self::diskFor($path))->delete($path)) {
                    report(new RuntimeException('Could not delete file: ' . $path));
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
