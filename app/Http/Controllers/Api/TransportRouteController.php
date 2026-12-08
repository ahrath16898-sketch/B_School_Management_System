<?php

namespace App\Http\Controllers\Api;

use App\Models\TransportRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransportRouteController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = TransportRoute::with(['vehicle', 'driver.user'])->orderBy('name');

        foreach (['vehicle_id', 'driver_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['required', 'string', 'max:255'],
            'fare' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $route = TransportRoute::create([
            ...$validated,
            'fare' => $validated['fare'] ?? 0,
        ]);

        return $this->created($route->load(['vehicle', 'driver.user']), 'Transport route created');
    }

    public function show(TransportRoute $transportRoute): JsonResponse
    {
        return $this->success($transportRoute->load(['vehicle', 'driver.user', 'assignments.student.user']));
    }

    public function update(Request $request, TransportRoute $transportRoute): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['sometimes', 'integer', 'exists:vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:staff,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'fare' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $transportRoute->update($validated);

        return $this->success($transportRoute->load(['vehicle', 'driver.user']), 'Transport route updated');
    }

    public function destroy(TransportRoute $transportRoute): JsonResponse
    {
        $transportRoute->delete();

        return $this->success(null, 'Transport route deleted');
    }
}
