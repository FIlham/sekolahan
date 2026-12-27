<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice, BillingService $billing): JsonResponse
    {
        $data = $request->validate([
            'amount' => 'required|integer|min:1',
            'method' => 'required|in:cash,transfer',
        ]);

        return response()->json(
            $billing->pay($invoice, (int) $data['amount'], $data['method'], $request->user()), 201);
    }

    public function void(Request $request, Payment $payment, BillingService $billing): Payment
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);

        return $billing->void($payment, $data['reason'], $request->user());
    }
}
