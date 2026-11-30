@extends('layouts.user')
@php($activePage = 'profile')
@section('document-title', 'Profile')
@section('page-title', 'Profile')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Profile</h2>
        <p>Your driver account and personal information.</p>
    </div>

    <section class="ts-user-card ts-user-profile-summary" aria-label="Sample driver profile">
        <span class="ts-user-profile-avatar"><x-user.icon name="profile" /></span>
        <div class="ts-user-profile-name">
            <h3 data-driver-name>Richard Oliver</h3>
            <p>Regular Driver</p>
        </div>
        <button class="ts-user-button ts-user-button-soft" type="button" data-open-dialog="profile-editor">Edit My Information</button>
    </section>

    <section class="ts-user-card ts-user-profile-information" aria-labelledby="driver-information-heading">
        <div class="ts-user-profile-column">
            <h3 id="driver-information-heading">Driver Information</h3>
            <dl class="ts-user-profile-facts">
                <div><dt>Driver ID</dt><dd>DR - 001</dd></div>
                <div><dt>Full Name</dt><dd data-driver-full-name>Richard Oliver Torres</dd></div>
                <div><dt>Contact Number</dt><dd data-driver-contact>09123456789</dd></div>
                <div><dt>Driver Type</dt><dd>Regular Driver</dd></div>
            </dl>
        </div>

        <div class="ts-user-profile-column">
            <h3>Account Information</h3>
            <dl class="ts-user-profile-facts">
                <div><dt>Username</dt><dd>richard</dd></div>
                <div><dt>Password</dt><dd aria-label="Password hidden">••••••••</dd></div>
                <div><dt>Account Status</dt><dd><span class="ts-user-badge ts-user-badge-paid">Active</span></dd></div>
            </dl>
            <button class="ts-user-change-password" type="button" data-open-dialog="password-help">Change Password</button>
        </div>

        <p class="ts-user-card-footnote">Your account details are managed by the administrator.</p>
    </section>

    <p class="ts-user-profile-feedback" role="status" data-profile-feedback hidden></p>
@endsection

@section('dialogs')
    <dialog class="ts-user-dialog" id="profile-editor" aria-labelledby="profile-editor-title">
        <div class="ts-user-dialog-heading">
            <h2 id="profile-editor-title">Edit My Information</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close profile editor"><x-user.icon name="close" /></button>
        </div>
        <form class="ts-user-profile-form" data-profile-form>
            <label for="profile-full-name">Full Name</label>
            <input id="profile-full-name" name="fullName" value="Richard Oliver Torres" autocomplete="name" maxlength="100" required>
            <label for="profile-contact">Contact Number</label>
            <input id="profile-contact" name="contact" value="09123456789" type="tel" autocomplete="tel" pattern="[+0-9\s\-]{7,20}" required>
            <p class="ts-user-dialog-note">This preview updates the page only. Your information will not be saved.</p>
            <button class="ts-user-button" type="submit">Preview Changes</button>
        </form>
    </dialog>

    <dialog class="ts-user-dialog" id="password-help" aria-labelledby="password-help-title">
        <div class="ts-user-dialog-heading">
            <h2 id="password-help-title">Change Password</h2>
            <button type="button" class="ts-user-icon-button" data-close-dialog aria-label="Close password help"><x-user.icon name="close" /></button>
        </div>
        <p>Please contact your administrator for help changing your password.</p>
        <button class="ts-user-button" type="button" data-close-dialog>Close</button>
    </dialog>
@endsection
