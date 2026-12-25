<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PublicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $publications = Publication::orderByDesc('year')
            ->orderByDesc('id')->get();

        return view('admin.publications.index', compact('publications'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.publications.create');
    }

    public function store(Request $request)
    {
        $this->savePublication($request);

        return redirect()->route('admin.publications.index')
            ->with('success', __('Publication was added successfully.'));
    }

    public function edit(Publication $publication)
    {
        return view('admin.publications.edit', compact('publication'));
    }

    public function update(Request $request, Publication $publication)
    {
        $this->savePublication($request, $publication);

        return redirect()->route('admin.publications.index')
            ->with('success', __('Publication was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Publication $publication)
    {
        $paths = [];

        foreach (self::FILE_FIELDS as $field => $directory) {
            if ($publication->$field) {
                $paths[] = $publication->$field;
            }
        }

        if ($publication->delete() === false) {
            throw new RuntimeException('Publication could not be deleted.');
        }

        $this->deleteFiles($paths);

        return redirect()->route('admin.publications.index')
            ->with('success', __('Publication was deleted successfully.'));
    }

    private const FILE_FIELDS = [
        'pdf_file' => 'publications/pdf',
        'word_file' => 'publications/word',
        'translation_file' => 'publications/translations',
    ];
    private function validatePublication(Request $request): array
    {
        return $request->validate([
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:title,abstract',
            'translations.uz.title' => 'nullable|string',
            'translations.uz.abstract' => 'nullable|string',
            'category' => 'required|in:international_journal,national_journal,international_conference,national_conference,monograph,book_chapter,book,other,software_license,handbook',
            'title' => 'required|string',
            'abstract' => 'nullable|string',
            'authors' => 'nullable|string',
            'source' => 'nullable|string|max:500',
            'year' => 'nullable|integer|between:1901,2155',
            'academic_year' => 'nullable|string|max:20',
            'pages' => 'nullable|string|max:50',
            'doi' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:50',
            'pdf_file' => 'nullable|file|mimes:pdf|max:10240',
            'word_file' => 'nullable|file|mimes:doc,docx|max:10240',
            'translation_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'indexed_database' => 'nullable|string|max:100',
            'citation' => 'nullable|string',
            'citation_format' => 'nullable|string|max:50',
        ]);
    }
    private function savePublication(
        Request $request,
        ?Publication $publication = null
    ): void {
        $validated = $this->validatePublication($request);
        $newFiles = [];
        $oldFiles = [];

        try {
            foreach (self::FILE_FIELDS as $field => $directory) {
                // No new file: keep the existing database value on update.
                unset($validated[$field]);

                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($directory, 'public');

                    if ($path === false) {
                        throw ValidationException::withMessages([
                            $field => 'The file could not be saved.',
                        ]);
                    }

                    $newFiles[] = $path;
                    $validated[$field] = $path;

                    if ($publication && $publication->$field) {
                        $oldFiles[] = $publication->$field;
                    }
                }
            }

            if ($publication === null) {
                $created = Publication::create($validated);
                if (!$created->exists) {
                    throw new RuntimeException('Publication could not be created.');
                }
            } else {
                if (!$publication->update($validated)) {
                    throw new RuntimeException('Publication could not be updated.');
                }
            }
        } catch (Throwable $exception) {
            // If the operation fails, remove only the newly uploaded files.
            $this->deleteFiles($newFiles);
            throw $exception;
        }

        // Delete replaced files only after the database write succeeds.
        $this->deleteFiles($oldFiles);
    }
    private function deleteFiles(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            try {
                if (!Storage::disk('public')->delete($path)) {
                    report(new RuntimeException('Could not delete file: ' . $path));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
