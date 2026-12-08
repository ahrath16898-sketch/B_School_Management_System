<?php

namespace App\Http\Controllers\Api;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends BaseApiController
{
    private const METHODS = ['cash', 'bank', 'card', 'online'];

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['invoice.student.user', 'recorder'])->latest('id');

        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->integer('invoice_id'));
        }

        if ($request->filled('method')) {
            $query->where('method', $request->query('method'));
        }

        $this->applySearch($query, $request, ['reference']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(self::METHODS)],
            'reference' => ['nullable', 'string', 'max:255', 'unique:payments,reference'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $payment = DB::transaction(function () use ($validated, $request) {
            $invoice = Invoice::lockForUpdate()->findOrFail($validated['invoice_id']);

            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'paid_at' => $validated['paid_at'] ?? now(),
                'recorded_by' => $request->user()?->id,
            ]);

            $invoice->refreshPaymentStatus();

            return $payment;
        });

        return $this->created($payment->load(['invoice', 'recorder']), 'Payment recorded');
    }

    public function show(Payment $payment): JsonResponse
    {
        return $this->success($payment->load(['invoice.student.user', 'recorder']));
    }

    public function destroy(Payment $payment): JsonResponse
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice;
            $payment->delete();
            $invoice?->refreshPaymentStatus();
        });

        return $this->success(null, 'Payment deleted');
    }
}
