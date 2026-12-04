<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $payments = Payment::with('assignment.tricycle')
            ->where('status', 'recorded')
            ->whereHas('assignment', function ($query) use ($user) {
                $query->where('driver_id', $user->driver->id ?? $user->id);
            })
            ->latest('payment_date')
            ->get();

        return view('user.Payment', compact('payments'));
    }
}