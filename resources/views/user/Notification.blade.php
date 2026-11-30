@extends('layouts.user')
@php($activePage = 'notifications')
@section('document-title', 'Notifications')
@section('page-title', 'Notification')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Notifications</h2>
        <p>Stay updated on your assignments and rental payments.</p>
    </div>

    <section class="ts-user-card ts-user-notification-card" aria-label="Sample driver notifications">
        <div class="ts-user-notification-toolbar">
            <div class="ts-user-notification-tabs" role="group" aria-label="Filter notifications">
                <button class="is-active" type="button" data-notification-filter="all" aria-pressed="true">All</button>
                <button type="button" data-notification-filter="unread" aria-pressed="false">Unread</button>
            </div>
            <button class="ts-user-mark-read" type="button" data-mark-all-read>
                <x-user.icon name="check" />
                <span>Mark all as read</span>
            </button>
        </div>

        <h3 class="ts-user-notification-day">Today</h3>

        <button class="ts-user-notification-row is-unread" type="button" data-notification data-notification-title="Tricycle assigned" data-notification-message="You have been assigned to unit TR-003 from 6:00 AM to 6:00 PM on 19 July 2026.">
            <span class="ts-user-notification-symbol"><x-user.icon name="assignments" /></span>
            <span class="ts-user-notification-copy">
                <strong>Tricycle assigned</strong>
                <span>You have been assigned to unit TR - 003.</span>
            </span>
            <span class="ts-user-notification-time">Just now <span class="ts-user-unread-dot" aria-label="Unread"></span></span>
            <x-user.icon name="chevron" />
        </button>

        <button class="ts-user-notification-row is-unread" type="button" data-notification data-notification-title="Payment recorded" data-notification-message="A rental payment of ₱200.00 has been recorded for unit TR-003 on 19 July 2026.">
            <span class="ts-user-notification-symbol"><x-user.icon name="wallet" /></span>
            <span class="ts-user-notification-copy">
                <strong>Payment recorded</strong>
                <span>Your rental payment was recorded. Thank you.</span>
            </span>
            <span class="ts-user-notification-time">A while ago <span class="ts-user-unread-dot" aria-label="Unread"></span></span>
            <x-user.icon name="chevron" />
        </button>

        <p class="ts-user-table-empty" data-notifications-empty hidden>You have no unread notifications.</p>
    </section>
@endsection

@section('dialogs')
    <dialog class="ts-user-dialog" id="notification-details" aria-labelledby="notification-details-title">
        <div class="ts-user-dialog-heading">
            <h2 id="notification-details-title" data-notification-dialog-title>Notification</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close notification"><x-user.icon name="close" /></button>
        </div>
        <p data-notification-dialog-message></p>
        <button class="ts-user-button" type="button" data-close-dialog>Close</button>
    </dialog>
@endsection
