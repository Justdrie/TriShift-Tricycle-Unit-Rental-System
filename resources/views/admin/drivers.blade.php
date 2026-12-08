
<section data-admin-page="drivers" data-title="Drivers"
    data-description="Keep regular and substitute driver information organized." hidden>
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary" type="button"
            data-bs-toggle="modal" data-bs-target="#driver-dialog">
            + Add New Driver
        </button>
    </div>

    <div class="ts-metrics">
        <x-admin.metric
            label="Regular Drivers"
            :value="$regularDrivers"
            note="Registered regular drivers"
            tone="primary"
        />

        <x-admin.metric
            label="Substitute Drivers"
            :value="$substituteDrivers"
            note="Registered substitute drivers"
        />

        <x-admin.metric
            label="Active Profiles"
            :value="$activeProfiles"
            note="Drivers with active accounts"
        />
    </div>

    <x-admin.panel title="Driver Directory">

        <p class="ts-muted">
    Search drivers by name, email, username, or contact number.
</p>

        <div class="ts-directory-filter">
            <label class="visually-hidden" for="driver-search">
                Search driver name or contact number
            </label>

            <input class="form-control"
                id="driver-search"
                type="search"
                placeholder="Search driver name, email, or contact…">

            <div class="ts-filter-buttons" role="group" aria-label="Driver type">
                @foreach(['All', 'Regular', 'Substitute'] as $type)
                    <button
                        class="btn {{ $loop->first ? 'btn-soft' : 'btn-white' }}"
                        type="button"
                        data-driver-type="{{ $type }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $type }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="table-responsive driver-table-scroll"
     tabindex="0"
     role="region"
     aria-label="Driver records">

            
<table class="table ts-table">
    <caption class="visually-hidden">
        Driver directory
    </caption>

    <thead>
        <tr>
            <th scope="col">Driver Name</th>
            <th scope="col">Email Address</th>
            <th scope="col">Contact Number</th>
            <th scope="col">Driver Type</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
        </tr>
    </thead>

    <tbody>
        @forelse($drivers as $driver)
            <tr data-driver-row
                data-type="{{ strtolower($driver->driver_type) }}"
                data-search="{{ strtolower(($driver->user->name ?? '') . ' ' . ($driver->user->email ?? '') . ' ' . ($driver->user->username ?? '') . ' ' . ($driver->contact_number ?? '')) }}">

                <td>
                    <strong>{{ $driver->user->name ?? 'No name' }}</strong>
                </td>

                <td>{{ $driver->user->email ?? 'No email' }}</td>

                <td>{{ $driver->contact_number ?? 'No contact number' }}</td>

                <td>{{ ucfirst($driver->driver_type) }}</td>

                <td>
                    @if($driver->user && $driver->user->is_active)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-danger">Inactive</span>
                    @endif
                </td>

                <td>
                    <div class="d-flex flex-wrap gap-2">

                        {{-- View Driver --}}
                        <a href="{{ route('admin.drivers.show', $driver->id) }}"
                           class="btn btn-sm btn-soft">
                            View
                        </a>

                        {{-- Edit Driver --}}
                        <button type="button"
                            class="btn btn-sm btn-white"
                            data-bs-toggle="modal"
                            data-bs-target="#edit-driver-{{ $driver->id }}">
                            Edit
                        </button>

                        {{-- Activate / Deactivate --}}
                            @if($driver->user)
                                <form method="POST"
                                    action="{{ route('admin.drivers.status', $driver->id) }}"
                                    onsubmit="return confirm('Are you sure you want to change this driver’s status?');">

                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="btn btn-sm {{ $driver->user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ $driver->user->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif

                            <form method="POST"
                                action="{{ route('admin.drivers.archive', $driver->id) }}"
                                onsubmit="return confirm('Are you sure you want to archive this driver?');">

                                @csrf
                                @method('PATCH')

                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Archive
                                </button>
                            </form>

                    </div>
                </td>
            </tr>

        @empty
            <tr>
                <td colspan="6" class="text-center">
                    No drivers registered yet.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
    </x-admin.panel>

<x-admin.panel title="Archived Drivers">
     <p class="ts-muted">
        Drivers archived from the active directory. Restore a driver to make their profile active in the directory again.
    </p>

    <div class="table-responsive driver-table-scroll"
     tabindex="0"
     role="region"
     aria-label="Archived driver records">
        <table class="table ts-table">
            <thead>
                <tr>
                    <th>Driver Name</th>
                    <th>Email Address</th>
                    <th>Contact Number</th>
                    <th>Driver Type</th>
                    <th>Archived Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse($archivedDrivers as $driver)
                    <tr>
                        <td>{{ $driver->user->name ?? 'No name' }}</td>
                        <td>{{ $driver->user->email ?? 'No email' }}</td>
                        <td>{{ $driver->contact_number }}</td>
                        <td>{{ ucfirst($driver->driver_type) }}</td>
                        <td>
                            {{ $driver->archived_at?->format('M d, Y h:i A') }}
                        </td>
                        <td>
                            <form method="POST"
                                  action="{{ route('admin.drivers.restore', $driver->id) }}"
                                  onsubmit="return confirm('Restore this driver to the active directory?');">

                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                        class="btn btn-sm btn-outline-success">
                                    Restore
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">
                            No archived drivers found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>


        <p class="ts-empty" id="driver-empty" hidden>
            No drivers match these filters.
        </p>

        <p class="ts-muted mb-0">
            Archived driver records are kept to preserve past assignments and payments.
        </p>
</x-admin.panel>

    <div class="ts-note">
        <h3>Helpful tip</h3>
        <p>Choose a driver to view the profile and assignment history.</p>
    </div>


{{-- Edit Driver Modals --}}
@foreach($drivers as $driver)
    <div class="modal fade"
         id="edit-driver-{{ $driver->id }}"
         tabindex="-1"
         aria-labelledby="edit-driver-title-{{ $driver->id }}"
         aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title"
                        id="edit-driver-title-{{ $driver->id }}">
                        Edit Driver Information
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>
                </div>

                <form method="POST"
                      action="{{ route('admin.drivers.update', $driver->id) }}">

                    @csrf
                    @method('PUT')

                <div class="modal-body">

                    @if ($errors->any() && session('edit_driver_id') == $driver->id)
                        <div data-edit-driver-error="{{ $driver->id }}" hidden></div>

                        <div class="alert alert-danger">
                            <strong>Please check the following:</strong>
                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif


                        <h6>Personal Information</h6>

                        <div class="mb-3">
                            <label class="form-label">Driver Name</label>
                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   value="{{ $driver->user->name }}"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Contact Number</label>
                            <input type="text"
                                   name="contact_number"
                                   class="form-control"
                                   value="{{ $driver->contact_number }}"
                                   maxlength="20"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Driver Type</label>
                            <select name="driver_type"
                                    class="form-select"
                                    required>
                                <option value="regular"
                                    {{ $driver->driver_type === 'regular' ? 'selected' : '' }}>
                                    Regular
                                </option>

                                <option value="substitute"
                                    {{ $driver->driver_type === 'substitute' ? 'selected' : '' }}>
                                    Substitute
                                </option>
                            </select>
                        </div>

                        <hr>

                        <h6>Login Account</h6>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   value="{{ $driver->user->username }}"
                                   maxlength="50"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email"
                                   name="email"
                                   class="form-control"
                                   value="{{ $driver->user->email }}"
                                   maxlength="255"
                                   required>
                        </div>

                        <hr>

                        <h6>Change Password</h6>

                        <p class="text-muted">
                            Leave these fields empty if you do not want to change the password.
                        </p>

                        <div class="mb-3">
    <label class="form-label">New Password</label>

    <div class="input-group">
        <input
            type="password"
            name="password"
            class="form-control"
            placeholder="Leave blank to keep current password"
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
    <label class="form-label">Confirm New Password</label>

    <div class="input-group">
        <input
            type="password"
            name="password_confirmation"
            class="form-control"
            placeholder="Re-enter the new password"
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

                    </div>

                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-white"
                                data-bs-dismiss="modal">
                            Cancel
                        </button>

                        <button type="submit"
                                class="btn btn-primary">
                            Save Changes
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
@endforeach

@if (session('edit_driver_id'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalElement = document.getElementById(
                "edit-driver-{{ session('edit_driver_id') }}"
            );

            if (modalElement) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            }
        });
    </script>
@endif

</section>


