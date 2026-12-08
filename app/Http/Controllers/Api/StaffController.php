<?php

namespace App\Http\Controllers\Api;

use App\Models\Staff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Staff::with(['user', 'creator'])->latest('id');

        if ($request->filled('department')) {
            $query->where('department', $request->query('department'));
        }

        if ($request->filled('designation')) {
            $query->where('designation', $request->query('designation'));
        }

        $this->applySearch($query, $request, ['staff_no', 'designation', 'department']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:staff,user_id'],
            'name' => ['required_without:user_id', 'string', 'max:255'],
            'email' => ['required_without:user_id', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required_without:user_id', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'staff_no' => ['required', 'string', 'max:100', 'unique:staff,staff_no'],
            'designation' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'joining_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $staff = DB::transaction(function () use ($validated, $request) {
            $userId = $this->resolveLinkedUserId($validated);

            return Staff::create([
                'user_id' => $userId,
                'staff_no' => $validated['staff_no'],
                'designation' => $validated['designation'] ?? null,
                'department' => $validated['department'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'salary' => $validated['salary'] ?? null,
                'created_by' => $request->user()?->id,
            ]);
        });

        return $this->created($staff->load(['user', 'creator']), 'Staff created');
    }

    public function show(Staff $staff): JsonResponse
    {
        return $this->success($staff->load(['user', 'creator', 'supervisedGrades', 'sections']));
    }

    public function update(Request $request, Staff $staff): JsonResponse
    {
        $validated = $request->validate([
            'staff_no' => ['sometimes', 'string', 'max:100', Rule::unique('staff', 'staff_no')->ignore($staff->id)],
            'designation' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'joining_date' => ['nullable', 'date'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $staff->update($validated);

        return $this->success($staff->load('user'), 'Staff updated');
    }

    public function destroy(Staff $staff): JsonResponse
    {
        $staff->delete();

        return $this->success(null, 'Staff deleted');
    }
}
