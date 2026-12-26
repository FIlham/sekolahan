<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Services\BillingService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return Invoice::with('enrollment.student')
            ->when($user->role === Role::Ortu, fn ($q) => $q->whereHas(
                'enrollment.student', fn ($s) => $s->where('guardian_user_id', $user->id)))
            ->latest('id')->paginate(25);
    }

    public function generate(Request $request, BillingService $billing)
    {
        $data = $request->validate([
            'fee_type_id' => 'required|exists:fee_types,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'period' => 'required|date_format:Y-m',
            'due_date' => 'required|date',
        ]);

        return ['created' => $billing->generate(
            FeeType::findOrFail($data['fee_type_id']),
            (int) $data['academic_year_id'], $data['period'], $data['due_date'])];
    }
}
