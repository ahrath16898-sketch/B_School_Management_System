<?php

namespace App\Http\Controllers\Api;

use App\Models\Term;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TermController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Term::with('academicYear')->latest('id');

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->integer('academic_year_id'));
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $term = Term::create($validated);

        return $this->created($term->load('academicYear'), 'Term created');
    }

    public function show(Term $term): JsonResponse
    {
        return $this->success($term->load(['academicYear', 'exams']));
    }

    public function update(Request $request, Term $term): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $term->update($validated);

        return $this->success($term->load('academicYear'), 'Term updated');
    }

    public function destroy(Term $term): JsonResponse
    {
        $term->delete();

        return $this->success(null, 'Term deleted');
    }
}
