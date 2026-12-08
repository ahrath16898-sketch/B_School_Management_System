<?php

namespace App\Http\Controllers\Api;

use App\Models\Exam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamController extends BaseApiController
{
    private const TYPES = ['written', 'practical', 'quiz'];

    public function index(Request $request): JsonResponse
    {
        $query = Exam::with(['term.academicYear', 'creator'])->latest('id');

        if ($request->filled('term_id')) {
            $query->where('term_id', $request->integer('term_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(self::TYPES)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $exam = Exam::create([
            ...$validated,
            'type' => $validated['type'] ?? 'written',
            'created_by' => $request->user()?->id,
        ]);

        return $this->created($exam->load(['term', 'creator']), 'Exam created');
    }

    public function show(Exam $exam): JsonResponse
    {
        return $this->success($exam->load(['term', 'creator', 'results.student.user', 'results.subject']));
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        $validated = $request->validate([
            'term_id' => ['sometimes', 'integer', 'exists:terms,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(self::TYPES)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $exam->update($validated);

        return $this->success($exam->load(['term', 'creator']), 'Exam updated');
    }

    public function destroy(Exam $exam): JsonResponse
    {
        $exam->delete();

        return $this->success(null, 'Exam deleted');
    }
}
