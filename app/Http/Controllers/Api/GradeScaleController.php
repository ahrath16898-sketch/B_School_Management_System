<?php

namespace App\Http\Controllers\Api;

use App\Models\GradeScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeScaleController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = GradeScale::query()->orderByDesc('min_mark');

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade' => ['required', 'string', 'max:10'],
            'min_mark' => ['required', 'numeric', 'min:0'],
            'max_mark' => ['required', 'numeric', 'gte:min_mark'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $scale = GradeScale::create($validated);

        return $this->created($scale, 'Grade scale created');
    }

    public function show(GradeScale $gradeScale): JsonResponse
    {
        return $this->success($gradeScale);
    }

    public function update(Request $request, GradeScale $gradeScale): JsonResponse
    {
        $validated = $request->validate([
            'grade' => ['sometimes', 'string', 'max:10'],
            'min_mark' => ['sometimes', 'numeric', 'min:0'],
            'max_mark' => ['sometimes', 'numeric', 'gte:min_mark'],
            'remark' => ['nullable', 'string', 'max:255'],
        ]);

        $gradeScale->update($validated);

        return $this->success($gradeScale, 'Grade scale updated');
    }

    public function destroy(GradeScale $gradeScale): JsonResponse
    {
        $gradeScale->delete();

        return $this->success(null, 'Grade scale deleted');
    }
}
