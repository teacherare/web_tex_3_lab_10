<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function edit()
    {
        $profile = Profile::find(1) ?? new Profile();

        return view('admin.home.edit', compact('profile'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:position,short_intro',
            'translations.uz.position' => 'nullable|string|max:255',
            'translations.uz.short_intro' => 'nullable|string',
            'name' => 'required|string|max:150',
            'position' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'student_email' => 'nullable|email|max:255',
            'research_email' => 'nullable|email|max:255',
            'university_email' => 'nullable|email|max:255',
            'short_intro' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // The portfolio uses a single profile with id = 1.
        $profile = Profile::find(1) ?? new Profile();
        $profile->id = 1;

        $oldPhoto = $profile->photo;
        $newPhoto = null;
        unset($validated['photo']);

        try {
            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('profiles', 'public');

                if ($path === false) {
                    throw ValidationException::withMessages([
                        'photo' => 'The photo could not be saved.',
                    ]);
                }

                $newPhoto = $path;
                $validated['photo'] = $path;
            }

            $profile->fill($validated);
            if (!$profile->save()) {
                throw new RuntimeException('Profile could not be saved.');
            }
        } catch (Throwable $exception) {
            $this->deletePhoto($newPhoto);
            throw $exception;
        }

        // Remove the old photo only after the new profile data is saved.
        if ($newPhoto !== null && $oldPhoto !== $newPhoto) {
            $this->deletePhoto($oldPhoto);
        }

        return redirect()->route('admin.home.edit')
            ->with('success', __('Profile information was saved successfully.'));
    }

    private function deletePhoto(?string $path): void
    {
        if (!$path) {
            return;
        }

        try {
            if (!Storage::disk('public')->delete($path)) {
                report(new RuntimeException('Could not delete photo: '.$path));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
