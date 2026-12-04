<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use Illuminate\Http\Request;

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

        $assignment = Assignment::findOrFail(
            $validated['assignment_id']
        );

        Payment::create([
            'assignment_id' => $assignment->id,
            'amount' => $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'receipt_reference' => $validated['receipt_reference'] ?? null,
            'status' => 'recorded',
        ]);

        return redirect()
            ->back()
            ->with('success', 'Payment recorded successfully!')
            ->with('active_admin_page', 'collections');
    }
}