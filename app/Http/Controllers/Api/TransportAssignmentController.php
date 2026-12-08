<?php

namespace App\Http\Controllers\Api;

use App\Models\TransportAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransportAssignmentController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = TransportAssignment::with(['route.vehicle', 'student.user'])->latest('id');

        foreach (['route_id', 'student_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        $this->applySearch($query, $request, ['pickup_point']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_id' => ['required', 'integer', 'exists:transport_routes,id'],
            'student_id' => [
                'required',
                'integer',
                'exists:students,id',
                Rule::unique('transport_assignments', 'student_id')->where('route_id', $request->input('route_id')),
            ],
            'pickup_point' => ['nullable', 'string', 'max:255'],
        ]);

        $assignment = TransportAssignment::create($validated);

        return $this->created($assignment->load(['route', 'student.user']), 'Transport assignment created');
    }

    public function show(TransportAssignment $transportAssignment): JsonResponse
    {
        return $this->success($transportAssignment->load(['route.vehicle', 'student.user']));
    }

    public function update(Request $request, TransportAssignment $transportAssignment): JsonResponse
    {
        $routeId = $request->input('route_id', $transportAssignment->route_id);

        $validated = $request->validate([
            'route_id' => ['sometimes', 'integer', 'exists:transport_routes,id'],
            'student_id' => [
                'sometimes',
                'integer',
                'exists:students,id',
                Rule::unique('transport_assignments', 'student_id')->where('route_id', $routeId)->ignore($transportAssignment->id),
            ],
            'pickup_point' => ['nullable', 'string', 'max:255'],
        ]);

        $transportAssignment->update($validated);

        return $this->success($transportAssignment->load(['route', 'student.user']), 'Transport assignment updated');
    }

    public function destroy(TransportAssignment $transportAssignment): JsonResponse
    {
        $transportAssignment->delete();

        return $this->success(null, 'Transport assignment deleted');
    }
}
