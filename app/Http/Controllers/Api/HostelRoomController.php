<?php

namespace App\Http\Controllers\Api;

use App\Models\HostelRoom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HostelRoomController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = HostelRoom::with('hostel')->orderBy('room_no');

        if ($request->filled('hostel_id')) {
            $query->where('hostel_id', $request->integer('hostel_id'));
        }

        $this->applySearch($query, $request, ['room_no']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hostel_id' => ['required', 'integer', 'exists:hostels,id'],
            'room_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('hostel_rooms', 'room_no')->where('hostel_id', $request->input('hostel_id')),
            ],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'occupied' => ['sometimes', 'integer', 'min:0'],
        ]);

        $room = HostelRoom::create($validated);

        return $this->created($room->load('hostel'), 'Hostel room created');
    }

    public function show(HostelRoom $hostelRoom): JsonResponse
    {
        return $this->success($hostelRoom->load(['hostel', 'students.user']));
    }

    public function update(Request $request, HostelRoom $hostelRoom): JsonResponse
    {
        $hostelId = $request->input('hostel_id', $hostelRoom->hostel_id);

        $validated = $request->validate([
            'hostel_id' => ['sometimes', 'integer', 'exists:hostels,id'],
            'room_no' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('hostel_rooms', 'room_no')->where('hostel_id', $hostelId)->ignore($hostelRoom->id),
            ],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'occupied' => ['sometimes', 'integer', 'min:0'],
        ]);

        $hostelRoom->update($validated);

        return $this->success($hostelRoom->load('hostel'), 'Hostel room updated');
    }

    public function destroy(HostelRoom $hostelRoom): JsonResponse
    {
        $hostelRoom->delete();

        return $this->success(null, 'Hostel room deleted');
    }
}
