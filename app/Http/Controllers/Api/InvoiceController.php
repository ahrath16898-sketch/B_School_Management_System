<?php

namespace App\Http\Controllers\Api;

use App\Models\FeeType;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends BaseApiController
{
    private const STATUSES = ['unpaid', 'partial', 'paid', 'overdue'];

    public function index(Request $request): JsonResponse
    {
        $query = Invoice::with(['student.user', 'term', 'items.feeType', 'payments'])
            ->latest('id');

        foreach (['student_id', 'term_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->integer($filter));
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'due_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_type_id' => ['required', 'integer', 'exists:fee_types,id'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($validated, $request) {
            $resolvedItems = $this->resolveItems($validated['items']);
            $total = array_sum(array_column($resolvedItems, 'amount'));

            $invoice = Invoice::create([
                'student_id' => $validated['student_id'],
                'term_id' => $validated['term_id'],
                'total' => $total,
                'status' => $validated['status'] ?? 'unpaid',
                'due_date' => $validated['due_date'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            $invoice->items()->createMany($resolvedItems);

            return $invoice;
        });

        return $this->created($invoice->load(['student.user', 'term', 'items.feeType']), 'Invoice created');
    }

    public function show(Invoice $invoice): JsonResponse
    {
        return $this->success($invoice->load(['student.user', 'term', 'items.feeType', 'payments', 'creator']));
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'due_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.fee_type_id' => ['required_with:items', 'integer', 'exists:fee_types,id'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $invoice) {
            if (isset($validated['items'])) {
                $resolvedItems = $this->resolveItems($validated['items']);
                $invoice->items()->delete();
                $invoice->items()->createMany($resolvedItems);
                $invoice->total = array_sum(array_column($resolvedItems, 'amount'));
            }

            if (array_key_exists('due_date', $validated)) {
                $invoice->due_date = $validated['due_date'];
            }
            if (isset($validated['status'])) {
                $invoice->status = $validated['status'];
            }

            $invoice->save();

            if (isset($validated['items']) && ! isset($validated['status'])) {
                $invoice->refreshPaymentStatus();
            }
        });

        return $this->success($invoice->fresh(['student.user', 'term', 'items.feeType', 'payments']), 'Invoice updated');
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $invoice->delete();

        return $this->success(null, 'Invoice deleted');
    }

    private function resolveItems(array $items): array
    {
        $feeAmounts = FeeType::whereIn('id', array_column($items, 'fee_type_id'))
            ->pluck('amount', 'id');

        return array_map(function (array $item) use ($feeAmounts) {
            $feeTypeId = (int) $item['fee_type_id'];

            return [
                'fee_type_id' => $feeTypeId,
                'amount' => isset($item['amount']) ? (float) $item['amount'] : (float) $feeAmounts[$feeTypeId],
            ];
        }, $items);
    }
}
