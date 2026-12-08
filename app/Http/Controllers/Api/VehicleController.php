<?php

namespace App\Http\Controllers\Api;

use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends BaseApiController
{
    private const STATUSES = ['active', 'maintenance', 'retired'];

    public function index(Request $request): JsonResponse
    {
        $query = Vehicle::query()->orderBy('plate_no');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $this->applySearch($query, $request, ['plate_no', 'model']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plate_no' => ['required', 'string', 'max:50', 'unique:vehicles,plate_no'],
            'model' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
        ]);

        $vehicle = Vehicle::create([
            ...$validated,
            'status' => $validated['status'] ?? 'active',
        ]);

        return $this->created($vehicle, 'Vehicle created');
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        return $this->success($vehicle->load('routes'));
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $validated = $request->validate([
            'plate_no' => ['sometimes', 'string', 'max:50', Rule::unique('vehicles', 'plate_no')->ignore($vehicle->id)],
            'model' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
        ]);

        $vehicle->update($validated);

        return $this->success($vehicle, 'Vehicle updated');
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $vehicle->delete();

        return $this->success(null, 'Vehicle deleted');
    }
}
