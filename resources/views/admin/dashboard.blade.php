
<section data-admin-page="dashboard"
         data-title="Good morning, Manager!"
         data-description="Here is a quick overview of today's operations.">

    {{-- QUICK ACTIONS --}}
    <div class="ts-toolbar">
        <a class="btn btn-primary" href="#assignments">+ Assign Driver</a>
        <a class="btn btn-soft" href="#collections">₱ Record Payment</a>
        <a class="btn btn-white" href="#maintenance">+ Add Maintenance</a>
    </div>

    {{-- DASHBOARD METRICS --}}
    <div class="ts-metrics ts-metrics-four">

        <x-admin.metric
            label="Tricycles in Fleet"
            :value="$totalUnits ?? 0"
            note="Total registered tricycles"
        />

        <x-admin.metric
            label="Collections Today"
            :value="'₱' . number_format((float) ($collectionsToday ?? 0), 2)"
            note="Total recorded payments for today"
            tone="primary"
        />

        <x-admin.metric
            label="Active Drivers"
            :value="$activeProfiles ?? 0"
            note="Active driver accounts"
        />

        <x-admin.metric
            label="Maintenance Alerts"
            :value="$maintenanceUnits ?? 0"
            note="Units under maintenance"
            tone="warning"
        />

    </div>

    {{-- ACTIVE ASSIGNMENTS --}}
    <x-admin.panel title="Active Tricycle Assignments"
                   class="ts-dashboard-board">

        <a class="ts-panel-link" href="#assignments">
            View all assignments
        </a>

        @php
            $dashboardAssignments = ($assignments ?? collect())
                ->where('status', 'active')
                ->take(5);
        @endphp

        @if($dashboardAssignments->isEmpty())

            <div class="ts-note">
                <h3>No active assignments</h3>
                <p>
                    Active driver and tricycle assignments will appear here
                    after you create an assignment.
                </p>
            </div>

        @else

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>Tricycle</th>
                            <th>Start Date</th>
                            <th>Expected Return</th>
                            <th>Daily Rate</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($dashboardAssignments as $assignment)
                            <tr>
                                <td>
                                    {{ $assignment->driver?->user?->name ?? 'Unknown Driver' }}
                                </td>

                                <td>
                                    {{ $assignment->tricycle?->unit_number ?? 'Unknown Unit' }}
                                </td>

                                <td>
                                    {{ $assignment->start_date?->format('M d, Y') ?? '—' }}
                                </td>

                                <td>
                                    {{ $assignment->expected_return_date?->format('M d, Y') ?? 'Not set' }}
                                </td>

                                <td>
                                    ₱{{ number_format((float) $assignment->daily_rate, 2) }}
                                </td>

                                <td>
                                    <span class="badge bg-success">
                                        Active
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @endif

    </x-admin.panel>

    {{-- QUICK SUMMARY --}}
    <div class="ts-columns ts-columns-summary">

        <x-admin.panel title="Maintenance Overview">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="mb-1">Units Under Maintenance</h3>
            <p class="ts-muted mb-0">
                Tricycles currently unavailable for rental.
            </p>
        </div>

        <span class="badge bg-warning text-dark">
            {{ $maintenanceUnits ?? 0 }} Units
        </span>
    </div>

    @if(($maintenanceUnits ?? 0) > 0)

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Unit Number</th>
                        <th>Plate Number</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($maintenanceTricycles ?? [] as $tricycle)
                        <tr>
                            <td>{{ $tricycle->unit_number }}</td>
                            <td>{{ $tricycle->plate_number }}</td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    Under Maintenance
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @else

        <div class="ts-note">
            <h3>All units operational</h3>
            <p>
                No tricycles are currently marked as under maintenance.
            </p>
        </div>

    @endif

    <div class="mt-3">
        <a href="#maintenance" class="btn btn-soft">
            View Maintenance Records
        </a>
    </div>

</x-admin.panel>

        <x-admin.panel title="Fleet Summary">

            <dl class="ts-summary">

                <div>
                    <dt>Total Tricycles</dt>
                    <dd>{{ $totalUnits ?? 0 }}</dd>
                </div>

                <div>
                    <dt>Assigned Tricycles</dt>
                    <dd>{{ $assignedUnits ?? 0 }}</dd>
                </div>

                <div>
                    <dt>Available Tricycles</dt>
                    <dd>{{ $availableUnits ?? 0 }}</dd>
                </div>

                <div>
                    <dt>Active Drivers</dt>
                    <dd>{{ $activeProfiles ?? 0 }}</dd>
                </div>

            </dl>

        </x-admin.panel>

    </div>

</section>
