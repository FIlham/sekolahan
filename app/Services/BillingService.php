<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /** Aman diulang: tagihan yang sudah ada dilewati. */
    public function generate(FeeType $fee, int $yearId, string $period, string $dueDate): int
    {
        $period = $fee->frequency === 'once' ? 'once' : $period;

        return DB::transaction(function () use ($fee, $yearId, $period, $dueDate) {
            $created = 0;
            Enrollment::where('academic_year_id', $yearId)
                ->whereHas('student', fn ($q) => $q->where('status', 'active'))
                ->eachById(function (Enrollment $e) use ($fee, $period, $dueDate, &$created) {
                    $invoice = Invoice::firstOrCreate(
                        ['enrollment_id' => $e->id, 'fee_type_id' => $fee->id, 'period' => $period],
                        ['amount' => $fee->amount, 'due_date' => $dueDate],
                    );
                    $created += (int) $invoice->wasRecentlyCreated;
                });

            return $created;
        });
    }

    public function pay(Invoice $invoice, int $amount, string $method, User $by): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $by) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $remaining = $invoice->amount - $invoice->paidAmount();

            if ($amount <= 0 || $amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => "Nominal melebihi sisa tagihan ({$remaining}).",
                ]);
            }

            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'method' => $method,
                'paid_at' => now(),
                'received_by' => $by->id,
            ]);
            $payment->update(['receipt_number' => sprintf('KW-%s-%06d', now()->format('Y'), $payment->id)]);

            $this->refreshStatus($invoice);
            $this->audit($by, 'payment.created', $payment, ['amount' => $amount]);

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason, User $by): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $by) {
            $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at) {
                throw ValidationException::withMessages(['payment' => 'Sudah dibatalkan.']);
            }

            $payment->update(['voided_at' => now(), 'voided_by' => $by->id, 'void_reason' => $reason]);
            $this->refreshStatus($invoice);
            $this->audit($by, 'payment.voided', $payment, ['reason' => $reason]);

            return $payment;
        });
    }

    private function refreshStatus(Invoice $invoice): void
    {
        $paid = $invoice->paidAmount();
        $invoice->update(['status' => match (true) {
            $paid === 0 => 'unpaid',
            $paid < $invoice->amount => 'partial',
            default => 'paid',
        }]);
    }

    private function audit(User $by, string $action, Payment $payment, array $meta): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $by->id,
            'action' => $action,
            'subject' => "payment:{$payment->id}",
            'meta' => json_encode($meta),
        ]);
    }
}
