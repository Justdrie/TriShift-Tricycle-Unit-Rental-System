<x-admin.dialog id="swap-dialog" title="Record Driver Swap"><form data-preview-form="swap" class="ts-form-stack">
    <x-admin.field label="Current Assignment" name="swap-assignment" type="select"><option value="">Select assignment</option></x-admin.field>
    <x-admin.field label="Replacement Driver" name="swap-driver" type="select"><option value="">Choose driver</option>@foreach([] as $driver)<option>Driver {{ $driver }}</option>@endforeach</x-admin.field>
    <x-admin.field label="Swap Date and Time" name="swap-time" type="datetime-local"  />
    <x-admin.field label="Reason" name="swap-reason" maxlength="250" />
    <p class="ts-muted">The earlier operating segment is retained. The replacement covers the remaining assignment period.</p><button type="submit" class="btn btn-primary">Record Swap</button><p class="ts-form-message" role="status" hidden></p>
</form></x-admin.dialog>
<x-admin.dialog id="correction-dialog" title="Void and Replace Payment"><p id="correction-record"></p><p class="ts-muted">Original amount: ₱350. The original payment stays in history as voided; a replacement would be linked to it.</p><form data-preview-form="correction" class="ts-form-stack">
    <x-admin.field label="Replacement Amount (₱)" name="correction-amount" type="number" min="0.01" max="999999.99" step="0.01" />
    <x-admin.field label="Reason for Correction" name="correction-reason" maxlength="250" />
    <label class="form-check"><input type="checkbox" class="form-check-input" required><span class="form-check-label">I understand that the original payment must be retained.</span></label><button type="submit" class="btn btn-primary">Confirm Correction</button><p class="ts-form-message" role="status" hidden></p>
</form></x-admin.dialog>


<x-admin.dialog id="driver-dialog" title="Add New Driver">
    <form method="POST"
          action="{{ route('admin.drivers.store') }}"
          class="ts-form-stack">

        @csrf

        <x-admin.field label="Driver Name" name="name" maxlength="100" />
        @error('name')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <x-admin.field label="Contact Number" name="contact_number"
            type="tel" maxlength="20" />
        @error('contact_number')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <x-admin.field label="Driver Type" name="driver_type" type="select">
            <option value="regular">Regular</option>
            <option value="substitute">Substitute</option>
        </x-admin.field>
        @error('driver_type')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <hr>

        <h4>Driver Login Account</h4>

        <x-admin.field label="Username" name="username" maxlength="50" />
        @error('username')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <x-admin.field label="Email Address" name="email" type="email" maxlength="255" />
        @error('email')
            <small class="text-danger">{{ $message }}</small>
        @enderror

        <div class="mb-3">
    <label for="driver-password" class="form-label">Password</label>

    <div class="input-group">
        <input
            type="password"
            name="password"
            id="driver-password"
            class="form-control"
            required
            data-password-input
        >

        <button
            class="btn btn-outline-secondary"
            type="button"
            data-password-toggle
        >
            Show
        </button>
    </div>
</div>

        <div class="mb-3">
    <label for="driver-password-confirmation" class="form-label">
        Confirm Password
    </label>

    <div class="input-group">
        <input
            type="password"
            name="password_confirmation"
            id="driver-password-confirmation"
            class="form-control"
            required
            data-password-input
        >

        <button
            class="btn btn-outline-secondary"
            type="button"
            data-password-toggle
        >
            Show
        </button>
    </div>
</div>

        <button type="submit" class="btn btn-primary">
            Add Driver
        </button>
    </form>
    @if($errors->any() && session('form_type') === 'add_driver')
    <span id="driver-validation-failed" hidden></span>
@endif
</x-admin.dialog>


<x-admin.dialog id="profile-dialog" title="Driver Profile"><h3 id="profile-name"></h3><dl class="ts-summary"><div><dt>Type</dt><dd>Regular</dd></div><div><dt>Status</dt><dd>Active</dd></div><div><dt>Contact</dt><dd>Not supplied in sample</dd></div></dl><h3>Assignment history</h3><p id="profile-history" class="ts-muted"></p><button type="button" class="btn btn-outline-danger" data-archive-kind="driver">Archive Driver</button></x-admin.dialog>

<x-admin.dialog id="unit-dialog" title="Add Tricycle">
    @if ($errors->any() && session('form_type') === 'add_tricycle')
        <div id="add-tricycle-validation-failed" hidden></div>

        <div class="alert alert-danger">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('admin.units.store') }}"
          class="ts-form-stack">

        @csrf

        <x-admin.field
            label="Unit Number"
            name="unit_number"
            maxlength="30"
            placeholder="Unit 04"
            :value="old('unit_number')"
        />

        <x-admin.field
            label="Plate Number"
            name="plate_number"
            maxlength="30"
            :value="old('plate_number')"
        />

        <x-admin.field
            label="Model"
            name="model"
            maxlength="80"
            :value="old('model')"
        />

        <x-admin.field
            label="Daily Rental Rate (₱)"
            name="daily_rate"
            type="number"
            min="0.01"
            max="999999.99"
            step="0.01"
            :value="old('daily_rate')"
        />

        <x-admin.field
            label="Status"
            name="status"
            type="select"
        >
            <option value="available" @selected(old('status', 'available') === 'available')>Available</option>
            <option value="maintenance" @selected(old('status') === 'maintenance')>Maintenance</option>
        </x-admin.field>

        <button type="submit" class="btn btn-primary">
            Add Tricycle
        </button>
    </form>
</x-admin.dialog>

<x-admin.dialog id="unit-details-dialog" title="Unit Details">

    <h3 id="unit-detail-name"></h3>

    <dl class="ts-summary">

        <div>
            <dt>Plate Number</dt>
            <dd id="unit-detail-plate">-</dd>
        </div>

        <div>
            <dt>Model</dt>
            <dd id="unit-detail-model">-</dd>
        </div>

        <div>
            <dt>Daily Rental Rate</dt>
            <dd id="unit-detail-rate">-</dd>
        </div>

        <div>
            <dt>Status</dt>
            <dd id="unit-detail-status">-</dd>
        </div>

    </dl>

</x-admin.dialog>


<x-admin.dialog id="edit-unit-dialog" title="Edit Tricycle">

    @if ($errors->any() && session('form_type') === 'edit_tricycle')
        <div id="tricycle-validation-failed"
             data-unit-id="{{ session('edit_tricycle_id') }}"
             hidden></div>

        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST"
          id="edit-unit-form"
          action=""
          class="ts-form-stack"
          data-edit-unit-form>

        @csrf
        @method('PUT')

        <x-admin.field
            label="Unit Number"
            name="unit_number"
            maxlength="30"
        />

        <x-admin.field
            label="Plate Number"
            name="plate_number"
            maxlength="30"
        />

        <x-admin.field
            label="Model"
            name="model"
            maxlength="80"
        />

        <x-admin.field
            label="Daily Rental Rate (₱)"
            name="daily_rate"
            type="number"
            min="0.01"
            max="999999.99"
            step="0.01"
        />

        <div class="mb-3">
            <label for="edit-tricycle-status" class="form-label">
                Status
            </label>

            <input
                type="text"
                class="form-control"
                id="edit-tricycle-status"
                readonly
            >

            <small class="text-muted">
                Status is automatically managed by the system.
            </small>
        </div>

        <button type="submit" class="btn btn-primary">
            Save Changes
        </button>

    </form>

</x-admin.dialog>

<x-admin.dialog id="archive-dialog" title="Archive Record"><p id="archive-record"></p><p class="ts-muted">Referenced records are archived, never erased. Past assignments, payments and service records remain available.</p><form data-preview-form="archive" class="ts-form-stack"><x-admin.field label="Reason" name="archive-reason" maxlength="250" /><label class="form-check"><input type="checkbox" class="form-check-input" required><span class="form-check-label">Confirm archiving this record.</span></label><button type="submit" class="btn btn-outline-danger">Archive Record</button><p class="ts-form-message" role="status" hidden></p></form></x-admin.dialog>
<x-admin.dialog id="activity-dialog" title="Activity Details"><h3 id="activity-record"></h3><p class="ts-muted">Administrator: Manager · 23 November 2026</p><p id="activity-change"></p><p class="ts-muted">Read-only sample change history.</p></x-admin.dialog>

{{-- Tricycle Error Popup --}}
<div class="toast-container position-fixed top-0 end-0 p-3"
     style="z-index: 99999;">

    <div id="tricycle-error-toast"
         class="toast text-bg-danger border-0"
         role="alert"
         aria-live="assertive"
         aria-atomic="true">

        <div class="d-flex">
            <div class="toast-body" id="tricycle-error-message">
                This tricycle is currently assigned.
            </div>

            <button type="button"
                    class="btn-close btn-close-white me-2 m-auto"
                    data-bs-dismiss="toast"
                    aria-label="Close">
            </button>
        </div>
    </div>
</div>