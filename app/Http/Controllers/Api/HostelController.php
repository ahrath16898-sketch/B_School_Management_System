<?php

namespace App\Http\Controllers\Api;

use App\Models\Hostel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelController extends BaseApiController
{
    private const TYPES = ['boys', 'girls', 'mixed'];

    public function index(Request $request): JsonResponse
    {
        $query = Hostel::with(['warden.user'])->withCount('rooms')->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'warden_id' => ['nullable', 'integer', 'exists:staff,id'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'type' => ['sometimes', Rule::in(self::TYPES)],
        ]);

        $hostel = Hostel::create([
            ...$validated,
            'type' => $validated['type'] ?? 'mixed',
        ]);

        return $this->created($hostel->load('warden.user'), 'Hostel created');
    }

    public function show(Hostel $hostel): JsonResponse
    {
        return $this->success($hostel->load(['warden.user', 'rooms']));
    }

    public function update(Request $request, Hostel $hostel): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'warden_id' => ['nullable', 'integer', 'exists:staff,id'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'type' => ['sometimes', Rule::in(self::TYPES)],
        ]);

        $hostel->update($validated);

        return $this->success($hostel->load('warden.user'), 'Hostel updated');
    }

    public function destroy(Hostel $hostel): JsonResponse
    {
        $hostel->delete();

        return $this->success(null, 'Hostel deleted');
    }
}
