<?php

namespace App\Http\Controllers\Api;

use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Subject::with('creator')->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $this->applySearch($query, $request, ['name', 'code']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:subjects,code'],
            'type' => ['sometimes', Rule::in(['core', 'elective'])],
        ]);

        $subject = Subject::create([
            ...$validated,
            'type' => $validated['type'] ?? 'core',
            'created_by' => $request->user()?->id,
        ]);

        return $this->created($subject->load('creator'), 'Subject created');
    }

    public function show(Subject $subject): JsonResponse
    {
        return $this->success($subject->load(['creator', 'grades']));
    }

    public function update(Request $request, Subject $subject): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'type' => ['sometimes', Rule::in(['core', 'elective'])],
        ]);

        $subject->update($validated);

        return $this->success($subject->load('creator'), 'Subject updated');
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $subject->delete();

        return $this->success(null, 'Subject deleted');
    }
}
