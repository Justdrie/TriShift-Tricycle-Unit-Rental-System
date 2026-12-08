<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $driverId = $user->driver->id ?? $user->id;
        $today = Carbon::today();

        // Active/today's assignment for the logged-in driver
        $todayAssignment = Assignment::with('tricycle')
            ->where('driver_id', $driverId)
            ->whereDate('start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('expected_return_date')
                      ->orWhereDate('expected_return_date', '>=', $today);
            })
            ->latest('start_date')
            ->first();

        // Rental summary figures for the active assignment
        $expectedRental = (float) ($todayAssignment->daily_rate ?? 0);

        $recordedPayment = 0;

        if ($todayAssignment) {
            $recordedPayment = (float) Payment::where('status', 'recorded')
                ->where('assignment_id', $todayAssignment->id)
                ->sum('amount');
        }

        $remainingBalance = max(0, $expectedRental - $recordedPayment);

        // Recent payments list (compact table takes the top 3)
        $recentPayments = Payment::with('assignment.tricycle')
            ->where('status', 'recorded')
            ->whereHas('assignment', fn ($q) => $q->where('driver_id', $driverId))
            ->latest('payment_date')
            ->take(5)
            ->get();

        return view('user.Dashoard', compact(
            'user',
            'todayAssignment',
            'expectedRental',
            'recordedPayment',
            'remainingBalance',
            'recentPayments'
        ));
    }
}