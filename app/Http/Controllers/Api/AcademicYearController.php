<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = AcademicYear::with(['creator', 'terms'])->latest('id');
        $this->applySearch($query, $request, ['name']);

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $year = DB::transaction(function () use ($validated, $request) {
            if (! empty($validated['is_active'])) {
                AcademicYear::query()->update(['is_active' => false]);
            }

            return AcademicYear::create([
                ...$validated,
                'is_active' => $validated['is_active'] ?? false,
                'created_by' => $request->user()?->id,
            ]);
        });

        return $this->created($year->load('creator'), 'Academic year created');
    }

    public function show(AcademicYear $academicYear): JsonResponse
    {
        return $this->success($academicYear->load(['creator', 'terms', 'grades']));
    }

    public function update(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $academicYear) {
            if (! empty($validated['is_active'])) {
                AcademicYear::where('id', '!=', $academicYear->id)->update(['is_active' => false]);
            }

            $academicYear->update($validated);
        });

        return $this->success($academicYear->fresh(['creator', 'terms']), 'Academic year updated');
    }

    public function activate(AcademicYear $academicYear): JsonResponse
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::query()->update(['is_active' => false]);
            $academicYear->update(['is_active' => true]);
        });

        return $this->success($academicYear->fresh(), 'Academic year activated');
    }

    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        $academicYear->delete();

        return $this->success(null, 'Academic year deleted');
    }
}
