<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->currentUser();

        abort_if(
            ! $user->institution_id,
            403,
            'El usuario no tiene una institución asignada.'
        );

        $query = StudentPayment::query()
            ->with([
                'student',
                'concept',
                'registeredBy',
            ])
            ->where('institution_id', $user->institution_id);

        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $payments = (clone $query)
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $confirmed = $payments
            ->where('status', StudentPayment::STATUS_CONFIRMED);

        $totalCollected = $confirmed->sum('amount');
        $confirmedCount = $confirmed->count();

        $voidedCount = $payments
            ->where('status', StudentPayment::STATUS_VOIDED)
            ->count();

        $averagePayment = $confirmedCount > 0
            ? $totalCollected / $confirmedCount
            : 0;

        return view('payments.report', [
            'payments' => $payments,
            'totalCollected' => $totalCollected,
            'confirmedCount' => $confirmedCount,
            'voidedCount' => $voidedCount,
            'averagePayment' => $averagePayment,
        ]);
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User,
            403,
            'Usuario no autenticado.'
        );

        return $user;
    }
}