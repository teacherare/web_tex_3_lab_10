<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExperienceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $experiences = Experience::orderByDesc('start_date')
            ->orderByDesc('id')->get();

        return view('admin.experience.index', compact('experiences'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.experience.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateExperience($request);

        Experience::create($validated);

        return redirect()
            ->route('admin.experience.index')
            ->with(
                'success',
                __('Experience information was added successfully.')
            );
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Experience $experience)
    {
        return view('admin.experience.edit', compact('experience'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        Experience $experience
    ) {
        $validated = $this->validateExperience($request);

        $experience->update($validated);

        return redirect()
            ->route('admin.experience.index')
            ->with(
                'success',
                __('Experience information was updated successfully.')
            );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Experience $experience)
    {
        $experience->delete();

        return redirect()
            ->route('admin.experience.index')
            ->with(
                'success',
                __('Experience information was deleted successfully.')
            );
    }
    private function validateExperience(Request $request): array
    {
        $rules = [
            'translations' => 'sometimes|array:uz',
            'translations.uz' => 'sometimes|array:organization,position,description',
            'translations.uz.organization' => 'nullable|string|max:255',
            'translations.uz.position' => 'nullable|string|max:255',
            'translations.uz.description' => 'nullable|string',
            'category' => 'required|in:main,additional',
            'organization' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => [
                Rule::excludeIf($request->boolean('is_current')),
                'nullable',
                'date_format:Y-m-d',
            ],
            'is_current' => 'required|boolean',
            'description' => 'nullable|string',
        ];
        if ($request->filled('start_date')) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }
        $validated = $request->validate($rules);
        $validated['is_current'] = $request->boolean('is_current');
        $validated['start_date'] = $validated['start_date'] ?? null;
        $validated['end_date'] = $validated['is_current'] ? null : ($validated['end_date'] ?? null);
        return $validated;
    }
}
