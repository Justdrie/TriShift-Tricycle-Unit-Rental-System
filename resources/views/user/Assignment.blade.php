@extends('layouts.user')
@php($activePage = 'assignments')
@section('document-title', 'Assignments')
@section('page-title', 'Assignments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Assignments</h2>
        <p>View your assigned tricycle and operating period.</p>
    </div>

    <x-user.period-filter label="Assignment date" target="assignments" />

    <section class="ts-user-card ts-user-assignment-card" aria-labelledby="assigned-tricycle-heading" data-assignment-card data-record-date="2026-07-19">
        <div class="ts-user-card-heading">
            <h3 id="assigned-tricycle-heading">Assigned tricycle</h3>
            <span class="ts-user-badge ts-user-badge-soft">Scheduled</span>
        </div>

        <div class="ts-user-assignment-details">
            <div class="ts-user-assignment-image">
                <img src="{{ asset('images/user/motor1') }}" alt="Your assigned green tricycle, unit TR-003" width="200" height="139">
            </div>
            <dl class="ts-user-assignment-facts">
                <div><dt>Unit</dt><dd>TR - 003</dd></div>
                <div><dt>Date</dt><dd>19 July 2026</dd></div>
                <div><dt>Operating Period</dt><dd>6:00 AM – 6:00 PM</dd></div>
                <div><dt>Agreed Rental</dt><dd>₱ 200.00</dd></div>
            </dl>
        </div>
    </section>

    <p class="ts-user-empty-state" data-assignment-empty hidden>No assignment for this period.</p>
@endsection
