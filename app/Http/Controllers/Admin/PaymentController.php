<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use App\Models\YearlyReport;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    /**
     * Record a payment for an active or completed rental assignment.
     */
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

        $paymentYear = (int) Carbon::parse(
            $validated['payment_date']
        )->year;

        if ($paymentYear > now()->year) {
            throw ValidationException::withMessages([
                'payment_date' =>
                    'Payments cannot be recorded for a future year.',
            ]);
        }

        // Process the payment inside a database transaction.
        $payment = DB::transaction(function () use ($validated, $paymentYear) {

            // Ensure the yearly record exists.
            DB::table('yearly_reports')->insertOrIgnore([
                'year' => $paymentYear,
                'total_collections' => 0,
                'total_maintenance_cost' => 0,
                'payment_count' => 0,
                'maintenance_count' => 0,
                'is_closed' => false,
                'archived_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Lock the year before allowing a payment.
            $yearlyReport = YearlyReport::where('year', $paymentYear)
                ->lockForUpdate()
                ->firstOrFail();

            if ($yearlyReport->is_closed) {
                throw ValidationException::withMessages([
                    'payment_date' =>
                        "The financial year {$paymentYear} is archived. New payments cannot be added to it.",
                ]);
            }

            // Lock the assignment to prevent simultaneous overpayments.
            $assignment = Assignment::whereKey(
                $validated['assignment_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            // Allow payments for active or completed assignments.
            if (!in_array($assignment->status, ['active', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'assignment_id' =>
                        'Payments can only be recorded for active or completed assignments.',
                ]);
            }

            // If still active, temporarily set return date to today for fee calculation.
            if (!$assignment->actual_return_date) {
                $assignment->actual_return_date = now()->toDateString();
            }

            // Calculate the rental fee as of return date / today.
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

            return Payment::create([
                'assignment_id' => $assignment->id,
                'amount' => $paymentAmount,
                'payment_date' => $validated['payment_date'],
                'receipt_reference' =>
                    $validated['receipt_reference'] ?? null,
                'status' => 'recorded',
            ]);
        });

        // Load related information after the transaction succeeds.
        $payment->load([
            'assignment.driver.user',
            'assignment.tricycle',
        ]);

        $assignment = $payment->assignment;

        $driverName = $assignment->driver->user->name
            ?? 'Unknown Driver';

        $unitNumber = $assignment->tricycle->unit_number
            ?? 'Unknown Unit';

        // Record the successful payment in Activity History.
        app(ActivityLogger::class)->log(
            'Recorded',
            'Recorded a payment of ₱' .
            number_format((float) $payment->amount, 2) .
            ' from driver ' . $driverName .
            ' for tricycle ' . $unitNumber . '.',
            $payment,
            [
                'payment_id' => $payment->id,
                'assignment_id' => $assignment->id,
                'driver_name' => $driverName,
                'unit_number' => $unitNumber,
                'amount' => $payment->amount,
                'payment_date' => $payment->payment_date?->toDateString(),
                'receipt_reference' => $payment->receipt_reference,
                'payment_status' => $payment->status,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Payment recorded successfully!')
            ->with('active_admin_page', 'collections');
    }
}