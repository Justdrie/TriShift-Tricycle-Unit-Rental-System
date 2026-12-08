
<section
    data-admin-page="assignments"
    data-title="Daily Assignments"
    data-description="Manage tricycles, drivers and operating times."
    data-assignment-date-url="{{ route('admin.assignments.by-date') }}"
    hidden
>

    <div class="ts-toolbar justify-content-end">
    <button class="btn btn-primary"
            type="button"
            data-bs-toggle="modal"
            data-bs-target="#assignment-dialog">
        + New Assignment
    </button>

    <button class="btn btn-soft"
            type="button"
            data-bs-toggle="modal"
            data-bs-target="#swap-dialog">
        Record Driver Swap
    </button>
</div>
<x-admin.panel title="Assignment Board">

   <div class="ts-inline-filter">
    <label for="assignment-date">Search assignments for a date</label>

    <input
        class="form-control"
        id="assignment-date"
        type="date"
    >

    <button
        type="button"
        class="btn btn-soft"
        id="clear-assignment-date"
    >
        Clear Date
    </button>
</div>

<p id="assignment-date-result" class="ts-muted mt-2" aria-live="polite">
    Select a date to see which drivers were assigned to each tricycle.
</p>

    @if($assignments->isEmpty())

        <p class="ts-empty">
            No assignments have been recorded yet.
        </p>

    @else

        <div
    class="table-responsive assignment-board-scroll"
    tabindex="0"
    role="region"
    aria-label="Scrollable daily assignment records"
>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Tricycle</th>
                        <th>Start Date</th>
                        <th>Expected Return</th>
                        <th>Daily Rate</th>
                        <th>Status</th>
                        <th>Action</th>
                        <th>Swap History</th>
                    </tr>
                </thead>

                <tbody id="assignment-rows">
                    @foreach($assignments as $assignment)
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
                                <span class="badge bg-{{ $assignment->status === 'active' ? 'success' : ($assignment->status === 'completed' ? 'primary' : 'secondary') }}">
                                    {{ ucfirst($assignment->status) }}
                                </span>
                            </td>
                            <td>
                                @if($assignment->status === 'active')
                                    <form action="{{ route('admin.assignments.complete', $assignment) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success">Complete</button>
                                    </form>
                                @endif
                            </td>

                                                    <td>
                            @forelse($assignment->driverSwaps as $swap)
                                <div class="mb-2">
                                    <strong>
                                        {{ $swap->previousDriver?->user?->name ?? 'Unknown Driver' }}
                                    </strong>

                                    <span> → </span>

                                    <strong>
                                        {{ $swap->replacementDriver?->user?->name ?? 'Unknown Driver' }}
                                    </strong>

                                    <div class="ts-muted">
                                        {{ $swap->swap_date?->format('M d, Y') }}
                                    </div>

                                    @if($swap->reason)
                                        <small>{{ $swap->reason }}</small>
                                    @endif
                                </div>
                            @empty
                                <span class="ts-muted">No swaps</span>
                            @endforelse
                        </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @endif

    <p class="ts-muted mt-4 mb-0">
        Previous assignment records are retained for history.
    </p>

</x-admin.panel>


<x-admin.dialog id="assignment-dialog" title="Create New Assignment">

   <form id="assignment-form"
      method="POST"
      action="{{ route('admin.assignments.store') }}"
      class="ts-form-grid"
      onsubmit="sessionStorage.setItem('active_admin_page', '#assignments')">

        @csrf

        <x-admin.field label="Select Tricycle" name="tricycle_id" type="select">
            <option value="">Choose an available unit</option>
            @foreach($availableTricycles as $tricycle)
                <option value="{{ $tricycle->id }}">
                    {{ $tricycle->unit_number }} - {{ $tricycle->plate_number }}
                    (₱{{ number_format((float) $tricycle->daily_rate, 2) }}/day)
                </option>
            @endforeach
        </x-admin.field>

        <x-admin.field label="Select Driver" name="driver_id" type="select">
            <option value="">Choose an active driver</option>
            @foreach($activeDrivers as $driver)
                <option value="{{ $driver->id }}">
                    {{ $driver->user->name }}
                    ({{ ucfirst($driver->driver_type) }})
                </option>
            @endforeach
        </x-admin.field>

        <x-admin.field label="Start Date" name="start_date" type="date" />

        <x-admin.field label="Expected Return Date"
                       name="expected_return_date" type="date" />

        <x-admin.field label="Notes" name="notes"
                       type="textarea" :required="false" />

        <div class="ts-full d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-soft"
                    data-bs-dismiss="modal">
                Cancel
            </button>

            <button type="submit" class="btn btn-primary">
                Save Assignment
            </button>
        </div>

    </form>

</x-admin.dialog>

<x-admin.dialog id="swap-dialog" title="Record Driver Swap">

    <form method="POST"
          action="{{ route('admin.assignments.swap') }}"
          class="ts-form-stack">

        @csrf

        <x-admin.field label="Current Assignment"
                       name="assignment_id" type="select">

            <option value="">Select an active assignment</option>

            @foreach($assignments->where('status', 'active') as $assignment)
                <option value="{{ $assignment->id }}">
                    {{ $assignment->tricycle->unit_number ?? 'Unknown Unit' }}
                    - {{ $assignment->driver->user->name ?? 'Unknown Driver' }}
                </option>
            @endforeach

        </x-admin.field>

        <x-admin.field label="Replacement Driver"
                       name="replacement_driver_id" type="select">

            <option value="">Choose replacement driver</option>

            @foreach($activeDrivers as $driver)
                <option value="{{ $driver->id }}">
                    {{ $driver->user->name }}
                    ({{ ucfirst($driver->driver_type) }})
                </option>
            @endforeach

        </x-admin.field>

        <x-admin.field label="Swap Date" name="swap_date" type="date" />

        <x-admin.field label="Reason for Swap"
                       name="reason" type="textarea" :required="false" />

        <div class="d-flex justify-content-end gap-2 mt-3">

            <button type="button" class="btn btn-soft"
                    data-bs-dismiss="modal">
                Cancel
            </button>

            <button type="submit" class="btn btn-primary">
                Save Driver Swap
            </button>

        </div>

    </form>

</x-admin.dialog>

</section>
