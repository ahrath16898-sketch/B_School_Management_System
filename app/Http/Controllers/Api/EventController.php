<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Event::with(['creator', 'grade'])->orderBy('start_at');

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->integer('grade_id'));
        }

        if ($request->filled('from')) {
            $query->where('start_at', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->where('end_at', '<=', $request->query('to'));
        }

        $this->applySearch($query, $request, ['title', 'description', 'location']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);

        $event = Event::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return $this->created($event->load(['creator', 'grade']), 'Event created');
    }

    public function show(Event $event): JsonResponse
    {
        return $this->success($event->load(['creator', 'grade']));
    }

    public function update(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
        ]);

        $event->update($validated);

        return $this->success($event->load(['creator', 'grade']), 'Event updated');
    }

    public function destroy(Event $event): JsonResponse
    {
        $event->delete();

        return $this->success(null, 'Event deleted');
    }
}
