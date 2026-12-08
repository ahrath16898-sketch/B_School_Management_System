<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendance;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends BaseApiController
{
    private const STATUSES = ['present', 'absent', 'late', 'excused'];

    private const MORPH_MAP = [
        'student' => Student::class,
        'staff' => Staff::class,
        Student::class => Student::class,
        Staff::class => Staff::class,
    ];

    public function index(Request $request): JsonResponse
    {
        $query = Attendance::with(['attendable', 'recorder'])->latest('date')->latest('id');

        if ($request->filled('attendable_type')) {
            $type = $this->resolveAttendableType($request->query('attendable_type'));
            $query->where('attendable_type', $type);
        }

        if ($request->filled('attendable_id')) {
            $query->where('attendable_id', $request->integer('attendable_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->query('date'));
        }

        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->query('to'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attendable_type' => ['required', 'string', Rule::in(array_keys(self::MORPH_MAP))],
            'attendable_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string'],
        ]);

        $record = $this->upsertAttendanceRecord($validated, $request->user()?->id);

        return $this->created($record->load(['attendable', 'recorder']), 'Attendance recorded');
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'records' => ['required', 'array', 'min:1'],
            'records.*.attendable_type' => ['required', 'string', Rule::in(array_keys(self::MORPH_MAP))],
            'records.*.attendable_id' => ['required', 'integer'],
            'records.*.date' => ['required', 'date'],
            'records.*.status' => ['required', Rule::in(self::STATUSES)],
            'records.*.remarks' => ['nullable', 'string'],
        ]);

        $recordedBy = $request->user()?->id;

        $saved = DB::transaction(function () use ($validated, $recordedBy) {
            $results = [];
            foreach ($validated['records'] as $item) {
                $results[] = $this->upsertAttendanceRecord($item, $recordedBy);
            }

            return $results;
        });

        return $this->created($saved, 'Bulk attendance recorded');
    }

    public function show(Attendance $attendance): JsonResponse
    {
        return $this->success($attendance->load(['attendable', 'recorder']));
    }

    public function update(Request $request, Attendance $attendance): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string'],
            'date' => ['sometimes', 'date'],
        ]);

        $attendance->update([
            ...$validated,
            'recorded_by' => $request->user()?->id ?? $attendance->recorded_by,
        ]);

        return $this->success($attendance->load(['attendable', 'recorder']), 'Attendance updated');
    }

    public function destroy(Attendance $attendance): JsonResponse
    {
        $attendance->delete();

        return $this->success(null, 'Attendance deleted');
    }

    private function resolveAttendableType(string $type): string
    {
        $key = strtolower($type);

        return self::MORPH_MAP[$type] ?? self::MORPH_MAP[$key] ?? $type;
    }

    private function upsertAttendanceRecord(array $item, ?int $recordedBy): Attendance
    {
        $modelClass = $this->resolveAttendableType($item['attendable_type']);
        if (! $modelClass::whereKey($item['attendable_id'])->exists()) {
            throw ValidationException::withMessages([
                'attendable_id' => ["Target {$item['attendable_type']} #{$item['attendable_id']} was not found."],
            ]);
        }

        return Attendance::updateOrCreate(
            [
                'attendable_type' => $modelClass,
                'attendable_id' => $item['attendable_id'],
                'date' => $item['date'],
            ],
            [
                'status' => $item['status'],
                'remarks' => $item['remarks'] ?? null,
                'recorded_by' => $recordedBy,
            ]
        );
    }
}
