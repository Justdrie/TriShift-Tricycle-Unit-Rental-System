@extends('layouts.user')
@php($activePage = 'dashboard')
@section('document-title', 'Dashboard')
{{-- The reference uses Payments as the header on the dashboard screen. --}}
@section('page-title', 'Payments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>Welcome, Driver!</h2>
        <p>Your assignments and payments at a glance.</p>
    </div>

    <div class="ts-user-dashboard-grid">
        <section class="ts-user-card ts-user-today-card" aria-labelledby="today-heading">
            <div class="ts-user-card-heading">
                <h3 id="today-heading">Today’s assignment</h3>
                <span class="ts-user-badge ts-user-badge-soft">Scheduled</span>
            </div>
            <div class="ts-user-today-details">
                <img src="{{ asset('images/user/motor1') }}" alt="Assigned green tricycle" width="200" height="139">
                <dl>
                    <div><dt>Unit</dt><dd>TR - 003</dd></div>
                    <div><dt>Driver</dt><dd>You</dd></div>
                    <div><dt>Operating period</dt><dd>6:00 AM – 6:00 PM</dd></div>
                    <div><dt>Rental fee</dt><dd>₱ 200 / day</dd></div>
                </dl>
            </div>
            <a class="ts-user-outline-button" href="{{ route('user.assignments') }}">View assignment</a>
        </section>

        <section class="ts-user-card ts-user-summary-card" aria-labelledby="rental-summary-heading">
            <h3 id="rental-summary-heading">Rental Summary</h3>
            <dl>
                <div><dt>Expected rental</dt><dd>₱ 200.00</dd></div>
                <div><dt>Recorded payment</dt><dd>₱ 200.00</dd></div>
                <div class="ts-user-summary-balance"><dt>Remaining balance</dt><dd>₱ 0.00</dd></div>
            </dl>
            <p class="ts-user-summary-note">You’re all settled for today.</p>
            <p class="ts-user-muted-note">This shows the admin’s recorded payments.</p>
        </section>
    </div>

    <section class="ts-user-card ts-user-recent-payments" aria-labelledby="recent-payments-heading">
        <div class="ts-user-card-heading">
            <h3 id="recent-payments-heading">Recent payments</h3>
            <div class="ts-user-table-actions">
                <label class="ts-user-search">
                    <x-user.icon name="search" />
                    <input type="search" placeholder="Search" aria-label="Search recent payments" data-payment-search>
                </label>
                <a class="ts-user-text-link" href="{{ route('user.payments') }}">View all <span aria-hidden="true">→</span></a>
            </div>
        </div>
        <x-user.payment-table :compact="true" />
    </section>
@endsection
