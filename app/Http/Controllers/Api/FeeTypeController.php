<?php

namespace App\Http\Controllers\Api;

use App\Models\FeeType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeeTypeController extends BaseApiController
{
    private const FREQUENCIES = ['one_time', 'termly', 'yearly', 'monthly'];

    public function index(Request $request): JsonResponse
    {
        $query = FeeType::with('grade')->orderBy('name');

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->integer('grade_id'));
        }

        if ($request->filled('frequency')) {
            $query->where('frequency', $request->query('frequency'));
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'frequency' => ['sometimes', Rule::in(self::FREQUENCIES)],
        ]);

        $feeType = FeeType::create([
            ...$validated,
            'frequency' => $validated['frequency'] ?? 'termly',
        ]);

        return $this->created($feeType->load('grade'), 'Fee type created');
    }

    public function show(FeeType $feeType): JsonResponse
    {
        return $this->success($feeType->load('grade'));
    }

    public function update(Request $request, FeeType $feeType): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'frequency' => ['sometimes', Rule::in(self::FREQUENCIES)],
        ]);

        $feeType->update($validated);

        return $this->success($feeType->load('grade'), 'Fee type updated');
    }

    public function destroy(FeeType $feeType): JsonResponse
    {
        $feeType->delete();

        return $this->success(null, 'Fee type deleted');
    }
}
