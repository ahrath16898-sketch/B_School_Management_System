<?php

namespace App\Http\Controllers\Api;

use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Section::with(['grade', 'teacher.user'])->orderBy('name');

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->integer('grade_id'));
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $section = Section::create($validated);

        return $this->created($section->load(['grade', 'teacher.user']), 'Section created');
    }

    public function show(Section $section): JsonResponse
    {
        return $this->success($section->load(['grade', 'teacher.user', 'students.user']));
    }

    public function update(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['sometimes', 'integer', 'exists:grades,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $section->update($validated);

        return $this->success($section->load(['grade', 'teacher.user']), 'Section updated');
    }

    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return $this->success(null, 'Section deleted');
    }
}
