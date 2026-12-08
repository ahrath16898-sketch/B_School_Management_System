<?php

namespace App\Http\Controllers\Api;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\GradeScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamResultController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = ExamResult::with(['exam', 'student.user', 'subject', 'enteredBy'])->latest('id');

        foreach (['exam_id', 'student_id', 'subject_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'grade' => ['nullable', 'string', 'max:10'],
            'published_at' => ['nullable', 'date'],
        ]);

        $result = $this->upsertResult($validated, $request->user()?->id);

        return $this->created($result->load(['exam', 'student.user', 'subject']), 'Exam result saved');
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'results' => ['required', 'array', 'min:1'],
            'results.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'results.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'results.*.marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'results.*.grade' => ['nullable', 'string', 'max:10'],
            'results.*.published_at' => ['nullable', 'date'],
        ]);

        $enteredBy = $request->user()?->id;

        $saved = DB::transaction(function () use ($validated, $enteredBy) {
            $rows = [];
            foreach ($validated['results'] as $item) {
                $rows[] = $this->upsertResult([
                    ...$item,
                    'exam_id' => $validated['exam_id'],
                ], $enteredBy);
            }

            return $rows;
        });

        return $this->created($saved, 'Exam results saved');
    }

    public function publish(Exam $exam): JsonResponse
    {
        $updated = ExamResult::where('exam_id', $exam->id)
            ->whereNull('published_at')
            ->update(['published_at' => now()]);

        return $this->success(['published_count' => $updated], 'Exam results published');
    }

    public function show(ExamResult $examResult): JsonResponse
    {
        return $this->success($examResult->load(['exam', 'student.user', 'subject', 'enteredBy']));
    }

    public function update(Request $request, ExamResult $examResult): JsonResponse
    {
        $validated = $request->validate([
            'marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'grade' => ['nullable', 'string', 'max:10'],
            'published_at' => ['nullable', 'date'],
        ]);

        $marks = array_key_exists('marks', $validated) ? $validated['marks'] : $examResult->marks;
        $grade = $validated['grade'] ?? $this->resolveGrade($marks !== null ? (float) $marks : null);

        $examResult->update([
            ...$validated,
            'grade' => $grade,
            'entered_by' => $request->user()?->id ?? $examResult->entered_by,
        ]);

        return $this->success($examResult->load(['exam', 'student.user', 'subject']), 'Exam result updated');
    }

    public function destroy(ExamResult $examResult): JsonResponse
    {
        $examResult->delete();

        return $this->success(null, 'Exam result deleted');
    }

    private function upsertResult(array $data, ?int $enteredBy): ExamResult
    {
        $marks = isset($data['marks']) ? (float) $data['marks'] : null;
        $grade = $data['grade'] ?? $this->resolveGrade($marks);

        return ExamResult::updateOrCreate(
            [
                'exam_id' => $data['exam_id'],
                'student_id' => $data['student_id'],
                'subject_id' => $data['subject_id'],
            ],
            [
                'marks' => $marks,
                'grade' => $grade,
                'published_at' => $data['published_at'] ?? null,
                'entered_by' => $enteredBy,
            ]
        );
    }

    private function resolveGrade(?float $marks): ?string
    {
        if ($marks === null) {
            return null;
        }

        return GradeScale::where('min_mark', '<=', $marks)
            ->where('max_mark', '>=', $marks)
            ->orderByDesc('min_mark')
            ->value('grade');
    }
}
