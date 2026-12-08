<?php

namespace App\Http\Controllers\Api;

use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Student::with(['user', 'grade', 'section', 'guardian', 'hostelRoom', 'transportRoute'])
            ->latest('id');

        foreach (['grade_id', 'section_id', 'guardian_id', 'hostel_room_id', 'transport_route_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        $this->applySearch($query, $request, ['admission_no', 'blood_group', 'address']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:students,user_id'],
            'name' => ['required_without:user_id', 'string', 'max:255'],
            'email' => ['required_without:user_id', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required_without:user_id', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'admission_no' => ['required', 'string', 'max:100', 'unique:students,admission_no'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:users,id'],
            'hostel_room_id' => ['nullable', 'integer', 'exists:hostel_rooms,id'],
            'transport_route_id' => ['nullable', 'integer', 'exists:transport_routes,id'],
            'dob' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string'],
        ]);

        $student = DB::transaction(function () use ($validated, $request) {
            $userId = $this->resolveLinkedUserId($validated);

            return Student::create([
                'user_id' => $userId,
                'admission_no' => $validated['admission_no'],
                'grade_id' => $validated['grade_id'] ?? null,
                'section_id' => $validated['section_id'] ?? null,
                'guardian_id' => $validated['guardian_id'] ?? null,
                'hostel_room_id' => $validated['hostel_room_id'] ?? null,
                'transport_route_id' => $validated['transport_route_id'] ?? null,
                'dob' => $validated['dob'] ?? null,
                'blood_group' => $validated['blood_group'] ?? null,
                'address' => $validated['address'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        });

        return $this->created(
            $student->load(['user', 'grade', 'section', 'guardian', 'hostelRoom', 'transportRoute']),
            'Student created'
        );
    }

    public function show(Student $student): JsonResponse
    {
        return $this->success(
            $student->load(['user', 'grade', 'section', 'guardian', 'hostelRoom', 'transportRoute', 'documents'])
        );
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'admission_no' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('students', 'admission_no')->ignore($student->id),
            ],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:users,id'],
            'hostel_room_id' => ['nullable', 'integer', 'exists:hostel_rooms,id'],
            'transport_route_id' => ['nullable', 'integer', 'exists:transport_routes,id'],
            'dob' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'address' => ['nullable', 'string'],
        ]);

        $student->update($validated);

        return $this->success(
            $student->load(['user', 'grade', 'section', 'guardian', 'hostelRoom', 'transportRoute']),
            'Student updated'
        );
    }

    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return $this->success(null, 'Student deleted');
    }
}
