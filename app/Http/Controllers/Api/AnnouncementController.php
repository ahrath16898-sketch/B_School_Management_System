<?php

namespace App\Http\Controllers\Api;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends BaseApiController
{
    private const AUDIENCES = ['all', 'students', 'staff', 'parents'];

    public function index(Request $request): JsonResponse
    {
        $query = Announcement::with(['author', 'grade'])->latest('id');

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->integer('grade_id'));
        }

        if ($request->filled('audience')) {
            $query->where('audience', $request->query('audience'));
        }

        $this->applySearch($query, $request, ['title', 'body']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'audience' => ['sometimes', Rule::in(self::AUDIENCES)],
            'published_at' => ['nullable', 'date'],
        ]);

        $announcement = Announcement::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'audience' => $validated['audience'] ?? 'all',
            'published_at' => $validated['published_at'] ?? now(),
        ]);

        return $this->created($announcement->load(['author', 'grade']), 'Announcement created');
    }

    public function show(Announcement $announcement): JsonResponse
    {
        return $this->success($announcement->load(['author', 'grade']));
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'audience' => ['sometimes', Rule::in(self::AUDIENCES)],
            'published_at' => ['nullable', 'date'],
        ]);

        $announcement->update($validated);

        return $this->success($announcement->load(['author', 'grade']), 'Announcement updated');
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return $this->success(null, 'Announcement deleted');
    }
}
