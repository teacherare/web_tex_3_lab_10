<?php

namespace App\Http\Controllers;

use App\Models\Teaching;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class TeachingController extends Controller
{
    private const MATERIAL_FIELDS = [
        'textbook_files' => 'teaching/textbooks',
        'book_files' => 'teaching/books',
        'presentation_files' => 'teaching/presentations',
        'additional_files' => 'teaching/additional',
    ];

    public function index()
    {
        $teachings = Teaching::orderByDesc('id')->get();

        return view('admin.teaching.index', compact('teachings'));
    }

    public function create()
    {
        return view('admin.teaching.create');
    }

    public function store(Request $request)
    {
        $this->saveTeaching($request);

        return redirect()->route('admin.teaching.index')
            ->with('success', __('Teaching record was added successfully.'));
    }

    public function edit(Teaching $teaching)
    {
        return view('admin.teaching.edit', compact('teaching'));
    }

    public function update(Request $request, Teaching $teaching)
    {
        $this->saveTeaching($request, $teaching);

        return redirect()->route('admin.teaching.index')
            ->with('success', __('Teaching record was updated successfully.'));
    }

    public function destroy(Teaching $teaching)
    {
        $paths = $teaching->card_image ? [$teaching->card_image] : [];

        foreach (self::MATERIAL_FIELDS as $field => $directory) {
            $paths = array_merge($paths, $teaching->$field ?? []);
        }

        if ($teaching->delete() === false) {
            throw new RuntimeException('Teaching record could not be deleted.');
        }

        $this->deleteFiles($paths);

        return redirect()->route('admin.teaching.index')
            ->with('success', __('Teaching record was deleted successfully.'));
    }

    private function validateTeaching(Request $request): array
    {
        return $request->validate([
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:subject_name,short_description,full_description,video_lessons,additional_material_links',
            'translations.uz.subject_name' => 'nullable|string|max:255',
            'translations.uz.short_description' => 'nullable|string',
            'translations.uz.full_description' => 'nullable|string',
            'translations.uz.video_lessons' => 'nullable|string',
            'translations.uz.additional_material_links' => 'nullable|string',
            'category' => 'required|in:main,additional',
            'subject_name' => 'required|string|max:255',
            'card_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'short_description' => 'nullable|string',
            'full_description' => 'nullable|string',
            'video_lessons' => 'nullable|string',
            'additional_material_links' => 'nullable|string',
            'textbook_files' => 'nullable|array|max:5',
            'textbook_files.*' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'book_files' => 'nullable|array|max:5',
            'book_files.*' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'presentation_files' => 'nullable|array|max:5',
            'presentation_files.*' => 'required|file|mimes:ppt,pptx,pdf|max:10240',
            'additional_files' => 'nullable|array|max:5',
            'additional_files.*' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt|max:10240',
        ]);
    }

    private function saveTeaching(
        Request $request,
        ?Teaching $teaching = null
    ): void {
        $validated = $this->validateTeaching($request);
        $newFiles = [];
        $oldFiles = [];

        try {
            // Single image follows the same pattern as Publications.
            unset($validated['card_image']);
            if ($request->hasFile('card_image')) {
                $validated['card_image'] = $this->storeUploadedFile(
                    $request->file('card_image'), 'teaching/images', 'card_image', $newFiles
                );

                if ($teaching && $teaching->card_image) {
                    $oldFiles[] = $teaching->card_image;
                }
            }

            // A new selection replaces only the corresponding material group.
            foreach (self::MATERIAL_FIELDS as $field => $directory) {
                unset($validated[$field]);

                if ($request->hasFile($field)) {
                    $paths = [];

                    foreach ($request->file($field) as $file) {
                        $paths[] = $this->storeUploadedFile(
                            $file, $directory, $field, $newFiles
                        );
                    }

                    $validated[$field] = $paths;
                    $oldFiles = array_merge(
                        $oldFiles, $teaching?->$field ?? []
                    );
                }
            }

            if ($teaching === null) {
                $created = Teaching::create($validated);
                if (!$created->exists) {
                    throw new RuntimeException('Teaching record could not be created.');
                }
            } else {
                if (!$teaching->update($validated)) {
                    throw new RuntimeException('Teaching record could not be updated.');
                }
            }
        } catch (Throwable $exception) {
            $this->deleteFiles($newFiles);
            throw $exception;
        }

        // Old files are deleted only after the database write succeeds.
        $this->deleteFiles($oldFiles);
    }

    private function storeUploadedFile(
        UploadedFile $file,
        string $directory,
        string $field,
        array &$newFiles
    ): string {
        $path = $file->store($directory, 'public');

        if ($path === false) {
            throw ValidationException::withMessages([
                $field => 'The file could not be saved.',
            ]);
        }

        $newFiles[] = $path;

        return $path;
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
