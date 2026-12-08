<?php

namespace App\Http\Controllers\Api;

use App\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimetableController extends BaseApiController
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function index(Request $request): JsonResponse
    {
        $query = Timetable::with(['term', 'section.grade', 'subject', 'teacher.user'])
            ->orderBy('day')
            ->orderBy('start_time');

        foreach (['term_id', 'section_id', 'subject_id', 'teacher_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        if ($request->filled('day')) {
            $query->where('day', $request->query('day'));
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:staff,id'],
            'day' => ['required', Rule::in(self::DAYS)],
            'start_time' => [
                'required',
                'date_format:H:i',
                Rule::unique('timetables', 'start_time')
                    ->where('section_id', $request->input('section_id'))
                    ->where('day', $request->input('day')),
            ],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $timetable = Timetable::create($validated);

        return $this->created(
            $timetable->load(['term', 'section', 'subject', 'teacher.user']),
            'Timetable entry created'
        );
    }

    public function show(Timetable $timetable): JsonResponse
    {
        return $this->success($timetable->load(['term', 'section.grade', 'subject', 'teacher.user']));
    }

    public function update(Request $request, Timetable $timetable): JsonResponse
    {
        $sectionId = $request->input('section_id', $timetable->section_id);
        $day = $request->input('day', $timetable->day);

        $validated = $request->validate([
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'section_id' => ['sometimes', 'integer', 'exists:sections,id'],
            'subject_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['sometimes', 'integer', 'exists:staff,id'],
            'day' => ['sometimes', Rule::in(self::DAYS)],
            'start_time' => [
                'sometimes',
                'date_format:H:i',
                Rule::unique('timetables', 'start_time')
                    ->where('section_id', $sectionId)
                    ->where('day', $day)
                    ->ignore($timetable->id),
            ],
            'end_time' => ['sometimes', 'date_format:H:i', 'after:start_time'],
        ]);

        $timetable->update($validated);

        return $this->success(
            $timetable->load(['term', 'section', 'subject', 'teacher.user']),
            'Timetable entry updated'
        );
    }

    public function destroy(Timetable $timetable): JsonResponse
    {
        $timetable->delete();

        return $this->success(null, 'Timetable entry deleted');
    }
}
