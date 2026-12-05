<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'assignment_id' => [
                'required',
                'integer',
                'exists:assignments,id',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:99999999.99',
            ],
            'payment_date' => [
                'required',
                'date',
            ],
            'receipt_reference' => [
                'nullable',
                'string',
                'max:80',
            ],
        ]);

        DB::transaction(function () use ($validated) {

            // Lock the assignment to prevent simultaneous overpayments.
            $assignment = Assignment::whereKey(
                $validated['assignment_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            // Payments are allowed only after the tricycle is returned.
            if (
                $assignment->status !== 'completed' ||
                !$assignment->actual_return_date
            ) {
                throw ValidationException::withMessages([
                    'assignment_id' =>
                        'Payments can only be recorded after the tricycle has been returned.',
                ]);
            }

            // Calculate the final rental fee.
            $totalRentalFee = $assignment->totalRentalFee();

            // Calculate previously recorded payments.
            $totalPaid = (float) $assignment->payments()
                ->where('status', 'recorded')
                ->sum('amount');

            // Calculate the remaining balance.
            $remainingBalance = round(
                $totalRentalFee - $totalPaid,
                2
            );

            if ($remainingBalance <= 0) {
                throw ValidationException::withMessages([
                    'assignment_id' =>
                        'This assignment is already fully paid.',
                ]);
            }

            $paymentAmount = round(
                (float) $validated['amount'],
                2
            );

            // Prevent payments exceeding the remaining balance.
            if ($paymentAmount > $remainingBalance) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'Payment exceeds the remaining balance of ₱' .
                        number_format($remainingBalance, 2) . '.',
                ]);
            }

            Payment::create([
                'assignment_id' => $assignment->id,
                'amount' => $paymentAmount,
                'payment_date' => $validated['payment_date'],
                'receipt_reference' =>
                    $validated['receipt_reference'] ?? null,
                'status' => 'recorded',
            ]);
        });

        return redirect()
            ->back()
            ->with('success', 'Payment recorded successfully!')
            ->with('active_admin_page', 'collections');
    }
}