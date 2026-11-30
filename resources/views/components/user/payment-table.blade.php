@props(['compact' => false])

{{-- Illustrative records from the supplied UI reference; no database data. --}}
@php
    $payments = [
        ['2026-07-19', '19 July 2026', 'TR - 003', '₱ 200.00'],
        ['2026-07-18', '18 July 2026', 'TR - 003', '₱ 200.00'],
        ['2026-07-17', '17 July 2026', 'TR - 003', '₱ 200.00'],
        ['2026-07-16', '16 July 2026', 'TR - 003', '₱ 200.00'],
    ];
    $visiblePayments = $compact ? array_slice($payments, 0, 3) : $payments;
@endphp

<div class="ts-user-table-scroll">
    <table class="ts-user-table" data-payment-table>
        <caption class="ts-user-sr-only">Sample rental payment history</caption>
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Unit</th>
                <th scope="col">{{ $compact ? 'Paid' : 'Amount' }}</th>
                <th scope="col">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($visiblePayments as [$date, $label, $unit, $amount])
                <tr data-payment-row data-date="{{ $date }}">
                    <td>{{ $label }}</td>
                    <td>{{ $unit }}</td>
                    <td>{{ $amount }}</td>
                    <td><span class="ts-user-badge ts-user-badge-paid">Received</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="ts-user-table-empty" data-payment-empty hidden>No payments for this period.</p>
</div>
