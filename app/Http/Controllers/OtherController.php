<?php

namespace App\Http\Controllers;

use App\Models\Other;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OtherController extends Controller
{
    private const FILE_FIELDS = [
        'image' => 'others/images',
    ];

    public function index()
    {
        $others = Other::orderByDesc('event_date')->orderByDesc('id')->get();

        return view('admin.others.index', compact('others'));
    }

    public function create()
    {
        return view('admin.others.create');
    }

    public function store(Request $request)
    {
        $this->saveOther($request);

        return redirect()->route('admin.others.index')
            ->with('success', __('Other content was added successfully.'));
    }

    public function edit(Other $other)
    {
        return view('admin.others.edit', compact('other'));
    }

    public function update(Request $request, Other $other)
    {
        $this->saveOther($request, $other);

        return redirect()->route('admin.others.index')
            ->with('success', __('Other content was updated successfully.'));
    }

    public function destroy(Other $other)
    {
        $paths = [];

        foreach (self::FILE_FIELDS as $field => $directory) {
            if ($other->$field) {
                $paths[] = $other->$field;
            }
        }

        if ($other->delete() === false) {
            throw new RuntimeException('Record could not be deleted.');
        }

        $this->deleteFiles($paths);

        return redirect()->route('admin.others.index')
            ->with('success', __('Other content was deleted successfully.'));
    }

    private function validateOther(Request $request): array
    {
        return $request->validate([
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:title,description',
            'translations.uz.title' => 'nullable|string|max:255',
            'translations.uz.description' => 'nullable|string',
            'category' => 'required|in:family,achievement,interest',
            'title' => 'required|string|max:255',
            'event_date' => 'nullable|date_format:Y-m-d',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string',
        ]);
    }

    private function saveOther(Request $request, ?Other $other = null): void
    {
        $validated = $this->validateOther($request);
        $newFiles = [];
        $oldFiles = [];

        try {
            foreach (self::FILE_FIELDS as $field => $directory) {
                // Keep the previous image if no replacement is uploaded.
                unset($validated[$field]);

                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($directory, 'public');

                    if ($path === false) {
                        throw ValidationException::withMessages([
                            $field => __('The image could not be saved.'),
                        ]);
                    }

                    $newFiles[] = $path;
                    $validated[$field] = $path;

                    if ($other && $other->$field) {
                        $oldFiles[] = $other->$field;
                    }
                }
            }

            if ($other === null) {
                $created = Other::create($validated);
                if (!$created->exists) {
                    throw new RuntimeException('Record could not be created.');
                }
            } elseif (!$other->update($validated)) {
                throw new RuntimeException('Record could not be updated.');
            }
        } catch (Throwable $exception) {
            $this->deleteFiles($newFiles);
            throw $exception;
        }

        // Remove replaced images only after the database write succeeds.
        $this->deleteFiles($oldFiles);
    }

    private function deleteFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if (!Storage::disk('public')->delete($path)) {
                    report(new RuntimeException('Could not delete file: '.$path));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
