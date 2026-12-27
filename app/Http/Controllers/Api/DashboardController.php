<?php

namespace App\Http\Controllers\Api;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;

class DashboardController extends Controller
{
    public function __invoke(): array
    {
        $billed = (int) Invoice::sum('amount');
        $paid = (int) Payment::whereNull('voided_at')->sum('amount');

        return [
            'active_students' => Student::where('status', StudentStatus::Active)->count(),
            'attendance_today' => Attendance::whereDate('date', today())
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'outstanding' => $billed - $paid,
            'received_this_month' => (int) Payment::whereNull('voided_at')
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
        ];
    }
}
