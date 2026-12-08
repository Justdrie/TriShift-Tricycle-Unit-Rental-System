<section data-admin-page="tricycles"
    data-title="Tricycles"
    data-description="See the status of each unit and manage rental rates."
    hidden>

    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary" type="button"
            data-bs-toggle="modal" data-bs-target="#unit-dialog">
            + Add Tricycle
        </button>
    </div>

    {{-- Fleet Statistics --}}
    <div class="ts-metrics">
        <x-admin.metric
            label="Total Units"
            :value="$totalUnits"
            note="Registered tricycle units"
            tone="primary"
        />

        <x-admin.metric
            label="Available Units"
            :value="$availableUnits"
            note="Ready for assignment"
        />

        <x-admin.metric
            label="Under Maintenance"
            :value="$maintenanceUnits"
            note="Currently unavailable"
            tone="warning"
        />
    </div>

    {{-- Fleet Directory --}}
    <x-admin.panel title="Fleet Overview">

        @if ($errors->any() && in_array(session('form_type'), ['add_tricycle', 'edit_tricycle'], true))
            <div class="alert alert-danger">
                <strong>Please check the following:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="ts-directory-filter">

            <div>
                <label for="unit-search">Search unit or plate</label>
                <input
                    class="form-control"
                    id="unit-search"
                    type="search"
                    placeholder="Search fleet..."
                >
            </div>

            <div>
                <label for="unit-status">Status</label>
                <select class="form-select" id="unit-status">
                    <option value="">All statuses</option>
                    <option value="available">Available</option>
                    <option value="assigned">Assigned</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

        </div>

        <div class="ts-unit-grid">

            @forelse($tricycles as $unit)

                <article
                    class="ts-unit ts-fleet-card {{ $unit->status === 'maintenance' ? 'ts-unit-warning' : '' }}"
                    data-unit-card
                    data-status="{{ $unit->status }}"
                    data-search="{{ strtolower($unit->unit_number . ' ' . $unit->plate_number . ' ' . $unit->model) }}"
                >

                    <div class="ts-vehicle-placeholder">
                        TRICYCLE
                    </div>

                    <div class="ts-unit-heading">

                        <h3>{{ strtoupper($unit->unit_number) }}</h3>

                        <span class="ts-status {{ $unit->status === 'maintenance' ? 'ts-status-warning' : '' }}">
                            {{ ucfirst($unit->status) }}
                        </span>

                    </div>

                    <hr>

                    <p>Plate Number</p>
                    <strong>{{ $unit->plate_number }}</strong>

                    <p class="mt-2">Model</p>
                    <strong>{{ $unit->model }}</strong>

                    <p class="mt-2">Daily Rental Rate</p>
                    <strong class="ts-rate">
                        ₱{{ number_format((float) $unit->daily_rate, 2) }}
                    </strong>

                    <button
                        class="btn btn-soft w-100 mt-3"
                        type="button"
                        data-unit-detail
                        data-unit-name="{{ $unit->unit_number }}"
                        data-unit-plate="{{ $unit->plate_number }}"
                        data-unit-model="{{ $unit->model }}"
                        data-unit-rate="{{ number_format((float) $unit->daily_rate, 2, '.', '') }}"
                        data-unit-status="{{ ucfirst($unit->status) }}"
                        data-bs-toggle="modal"
                        data-bs-target="#unit-details-dialog"
                    >
                        View Unit Details
                    </button>

                    <button
                        class="btn btn-outline-secondary w-100 mt-2"
                        type="button"
                        data-edit-unit
                        data-unit-id="{{ $unit->id }}"
                        data-unit-number="{{ $unit->unit_number }}"
                        data-unit-plate="{{ $unit->plate_number }}"
                        data-unit-model="{{ $unit->model }}"
                        data-unit-rate="{{ $unit->daily_rate }}"
                        data-unit-status="{{ $unit->status }}"
                        data-update-url="{{ route('admin.units.update', $unit->id) }}"
                        data-bs-toggle="modal"
                        data-bs-target="#edit-unit-dialog"
                    >
                        Edit Unit
                    </button>

                    <form method="POST"
                        action="{{ route('admin.units.archive', $unit->id) }}"
                        onsubmit="return confirm('Are you sure you want to archive this tricycle?');"
                        class="mt-2">
                        @csrf
                        @method('PATCH')

                        <button type="submit" class="btn btn-outline-danger w-100">
                            Archive Unit
                        </button>
                    </form>

                </article>

            @empty

                <p class="ts-empty">
                    No tricycle units have been registered yet.
                </p>

            @endforelse

        </div>

        <p class="ts-empty" id="unit-empty" hidden>
            No units match these filters.
        </p>

    </x-admin.panel>

    <div class="ts-note">
        <h3>Before assigning a unit</h3>
        <p>
            Tricycles marked Maintenance should not receive new assignments.
        </p>
    </div>

</section>