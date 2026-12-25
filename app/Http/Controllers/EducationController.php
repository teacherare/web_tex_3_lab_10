<?php

namespace App\Http\Controllers;

use App\Models\Education;
use Illuminate\Http\Request;


class EducationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $educations = Education::orderBy(
            'start_year',
            'desc'
        )->get();

        return view(
            'admin.education.index',
            compact('educations')
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.education.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $rules = [
            'level' => 'required|string|max:100',
            'institution' => 'required|string|max:255',
            'speciality' => 'nullable|string|max:255',
            'start_year' => 'nullable|integer|between:1900,2100',
            'end_year' => 'nullable|integer|between:1900,2100',
            'description' => 'nullable|string',
            'translations' => 'sometimes|array:uz',

            'translations.uz' =>'sometimes|array:institution,speciality,description',
            'translations.uz.institution' => 'nullable|string|max:255',
            'translations.uz.speciality' => 'nullable|string|max:255',
            'translations.uz.description' => 'nullable|string',
        ];

        if ($request->filled('start_year')) {
            $rules['end_year'] .= '|gte:start_year';
        }

        $validated = $request->validate($rules);

        Education::create($validated);

        return redirect()
            ->route('admin.education.create')
            ->with(
                'success',
                __('Education information was added successfully.')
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
    public function edit(Education $education)
    {
        return view(
            'admin.education.edit',
            compact('education')
        );
    }
    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, Education $education)
    {
        $rules = [
            'level' => 'required|string|max:100',
            'institution' => 'required|string|max:255',
            'speciality' => 'nullable|string|max:255',
            'start_year' => 'nullable|integer|between:1900,2100',
            'end_year' => 'nullable|integer|between:1900,2100',
            'description' => 'nullable|string',
            'translations' => 'sometimes|array:uz',
            'translations.uz' =>'sometimes|array:institution,speciality,description',
            'translations.uz.institution' => 'nullable|string|max:255',
            'translations.uz.speciality' => 'nullable|string|max:255',
            'translations.uz.description' => 'nullable|string',
        ];

        if ($request->filled('start_year')) {
            $rules['end_year'] .= '|gte:start_year';
        }

        $validated = $request->validate($rules);

        $education->update($validated);

        return redirect()
            ->route('admin.education.index')
            ->with(
                'success',
                __('Education information was updated successfully.')
            );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Education $education)
    {
        $education->delete();

        return redirect()
            ->route('admin.education.index')
            ->with(
                'success',
                __('Education information was deleted successfully.')
            );
    }
}
