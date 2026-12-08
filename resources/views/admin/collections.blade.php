
<section data-admin-page="collections"
         data-title="Rental Collections"
         data-description="Record daily rental payments and review payment history."
         hidden>

    {{-- COLLECTION METRICS --}}
    
<div class="ts-metrics ts-metrics-three">

    <x-admin.metric
        label="Collections This Month"
        :value="'₱' . number_format((float) ($collectionsMonthly ?? 0), 2)"
        note="Total recorded payments this month"
        tone="primary"
    />

    <x-admin.metric
        label="Payments This Month"
        :value="$paymentCount ?? 0"
        note="Number of recorded payments"
    />

    <x-admin.metric
        label="Collections Today"
        :value="'₱' . number_format((float) ($collectionsToday ?? 0), 2)"
        note="Recorded payments today"
    />

</div>


    {{-- PAYMENT ACTION --}}
    <div class="ts-toolbar justify-content-end">
        <button type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#payment-dialog">
            + Record Payment
        </button>
    </div>

    {{-- DAILY COLLECTION SUMMARY --}}
<x-admin.panel title="Daily Collection Summary">

    <p class="ts-muted">
        Review the total rental payments collected for each day.
    </p>

    <div class="collection-table-scroll">
        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Collection Date</th>
                    <th>Number of Payments</th>
                    <th>Total Collected</th>
                </tr>
            </thead>

            <tbody>
                @forelse($dailyCollections ?? [] as $daily)
                    <tr>
                        <td>
                            {{ $daily->payment_date->format('M d, Y') }}
                        </td>

                        <td>
                            {{ $daily->payment_count }}
                            {{ $daily->payment_count == 1 ? 'Payment' : 'Payments' }}
                        </td>

                        <td class="fw-semibold">
                            ₱{{ number_format((float) $daily->total_amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center">
                            No daily collection records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

</x-admin.panel>

    {{-- PAYMENT HISTORY --}}
    <x-admin.panel title="Recent Payment History">

        <p class="ts-muted">
            Review payments recorded for driver assignments.
        </p>

        <div class="collection-table-scroll">
            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Tricycle</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Receipt Reference</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($payments ?? [] as $payment)
                        <tr>
                            <td>
                                {{ $payment->assignment?->driver?->user?->name ?? 'Unknown Driver' }}
                            </td>

                            <td>
                                {{ $payment->assignment?->tricycle?->unit_number ?? 'Unknown Unit' }}
                            </td>

                            <td>
                                ₱{{ number_format((float) $payment->amount, 2) }}
                            </td>

                            <td>
                                {{ $payment->payment_date?->format('M d, Y') }}
                            </td>

                            <td>
                                {{ $payment->receipt_reference ?? '—' }}
                            </td>

                            <td>
                                @if($payment->status === 'recorded')
                                    <span class="badge bg-success">Recorded</span>
                                @else
                                    <span class="badge bg-secondary">Voided</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">
                                No payment records yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

    </x-admin.panel>

    {{-- RECORD PAYMENT MODAL --}}
    <x-admin.dialog id="payment-dialog" title="Record Rental Payment">

        <form method="POST"
              action="{{ route('admin.collections.store') }}"
              class="ts-form-stack"
              onsubmit="sessionStorage.setItem('active_admin_page', '#collections')">

            @csrf

            <x-admin.field
                label="Driver and Assignment"
                name="assignment_id"
                type="select">

                <option value="">Select an assignment</option>

                @forelse($paymentAssignments ?? [] as $assignment)
                    <option value="{{ $assignment->id }}">
                        {{ $assignment->driver?->user?->name ?? 'Unknown Driver' }}
                        - {{ $assignment->tricycle?->unit_number ?? 'Unknown Unit' }}
                        | Remaining: ₱{{ number_format($assignment->remaining_balance, 2) }}
                    </option>
                @empty
                    <option value="" disabled>
                        No completed assignments with outstanding balances
                    </option>
                @endforelse

            </x-admin.field>

            

            <x-admin.field
    label="Amount Received (₱)"
    name="amount"
    type="number"
    min="0.01"
    max="99999999.99"
    step="0.01"
    placeholder="Enter payment amount"
/>

@error('amount')
    <div class="alert alert-danger py-2 mt-1">
        <i class="bi bi-exclamation-circle"></i>
        {{ $message }}
    </div>
@enderror

@error('assignment_id')
    <div class="alert alert-danger py-2 mt-1">
        <i class="bi bi-exclamation-circle"></i>
        {{ $message }}
    </div>
@enderror

            <x-admin.field
                label="Payment Date"
                name="payment_date"
                type="date"
            />

            <x-admin.field
                label="Receipt Reference (Optional)"
                name="receipt_reference"
                :required="false"
                maxlength="80"
                placeholder="Enter receipt reference"
            />

            <div class="d-flex justify-content-end gap-2 mt-3">

                <button type="button"
                        class="btn btn-soft"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="submit" class="btn btn-primary">
                    Save Payment
                </button>

            </div>

        </form>

    </x-admin.dialog>

    @if($errors->has('amount') || $errors->has('assignment_id'))
    <span id="payment-validation-failed" hidden></span>
@endif

</section>
