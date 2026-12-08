<?php

namespace App\Http\Controllers\Api;

use App\Models\Grade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Grade::with(['academicYear', 'supervisor.user', 'sections'])->orderBy('level')->orderBy('name');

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
            'supervisor_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'integer'],
        ]);

        $grade = Grade::create($validated);

        return $this->created($grade->load(['academicYear', 'supervisor.user']), 'Grade created');
    }

    public function show(Grade $grade): JsonResponse
    {
        return $this->success($grade->load(['academicYear', 'supervisor.user', 'sections', 'subjects']));
    }

    public function update(Request $request, Grade $grade): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'level' => ['nullable', 'integer'],
        ]);

        $grade->update($validated);

        return $this->success($grade->load(['academicYear', 'supervisor.user']), 'Grade updated');
    }

    public function syncSubjects(Request $request, Grade $grade): JsonResponse
    {
        $validated = $request->validate([
            'subject_ids' => ['required', 'array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
        ]);

        $grade->subjects()->sync($validated['subject_ids']);

        return $this->success($grade->load('subjects'), 'Grade subjects updated');
    }

    public function destroy(Grade $grade): JsonResponse
    {
        $grade->delete();

        return $this->success(null, 'Grade deleted');
    }
}
