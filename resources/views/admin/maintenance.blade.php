
<section data-admin-page="maintenance"
         data-title="Maintenance"
         data-description="Keep track of oil changes, repairs and next service dates."
         hidden>

    {{-- TOP ACTION --}}
    <div class="ts-toolbar justify-content-end">
        <button class="btn btn-primary"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#maintenance-dialog">
            + Record Maintenance
        </button>
    </div>

    {{-- METRICS --}}
    <div class="ts-metrics">

        <x-admin.metric
            label="Service Reminders"
            :value="$maintenanceCount ?? 0"
            note="Upcoming or overdue services"
            tone="primary"
        />

        <x-admin.metric
    label="Total Cost as of Today"
    :value="'₱' . number_format((float) ($maintenanceCostAsOfToday ?? 0), 2)"
    note="Maintenance expenses recorded up to today"
    tone="success"
/>

        <x-admin.metric
            label="Total Service Cost"
            :value="'₱' . number_format((float) ($maintenanceCostTotal ?? 0), 2)"
            note="Total recorded maintenance expenses"
        />

    </div>

    
{{-- UPCOMING MAINTENANCE --}}
<x-admin.panel title="Upcoming Maintenance">

    <p class="ts-muted">
        Monitor upcoming services and manage ongoing maintenance.
    </p>

    <div class="table-responsive ts-maintenance-scroll">

        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Tricycle</th>
                    <th>Service Type</th>
                    <th>Next Service Date</th>
                    <th>Reminder</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                @forelse($upcomingMaintenance ?? [] as $record)

                    <tr>
                        <td>
                            {{ $record->tricycle?->unit_number ?? 'Unknown Unit' }}
                        </td>

                        <td>
                            @if($record->service_type === 'other')
                                Other: {{ $record->other_reason }}
                            @else
                                {{ ucwords(str_replace('_', ' ', $record->service_type)) }}
                            @endif
                        </td>

                        <td>
                            {{ $record->next_service_date?->format('M d, Y') ?? 'Not scheduled' }}
                        </td>

                        <td>
                            @if(!$record->next_service_date)
                                <span class="badge bg-secondary">No date</span>
                            @elseif($record->next_service_date->isBefore(today()))
                                <span class="badge bg-danger">Overdue</span>
                            @elseif($record->next_service_date->isToday())
                                <span class="badge bg-warning text-dark">Due Today</span>
                            @else
                                <span class="badge bg-info text-dark">Upcoming</span>
                            @endif
                        </td>

                        <td>
                            @if($record->status === 'scheduled')
                                <span class="badge bg-info text-dark">Scheduled</span>
                            @elseif($record->status === 'in_progress')
                                <span class="badge bg-warning text-dark">In Progress</span>
                            @else
                                <span class="badge bg-success">Completed</span>
                            @endif
                        </td>

                        <td>
                            @if($record->status === 'scheduled')

                                <form method="POST"
                                      action="{{ route('admin.maintenance.start', $record->id) }}"
                                      onsubmit="sessionStorage.setItem('active_admin_page', '#maintenance')">

                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="btn btn-sm btn-warning text-dark">
                                        Start Maintenance
                                    </button>

                                </form>

                            @elseif($record->status === 'in_progress')

                                <form method="POST"
                                      action="{{ route('admin.maintenance.complete', $record->id) }}"
                                      onsubmit="sessionStorage.setItem('active_admin_page', '#maintenance')">

                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                            class="btn btn-sm btn-success">
                                        Mark as Completed
                                    </button>

                                </form>

                            @else
                                <span class="text-muted">Completed</span>
                            @endif
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="6" class="text-center">
                            No upcoming maintenance reminders.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</x-admin.panel>


    
{{-- MAINTENANCE HISTORY --}}
<x-admin.panel title="Maintenance History">

    <p class="ts-muted">
        Review completed tricycle services and their expenses.
    </p>

    <div class="table-responsive ts-maintenance-scroll">

        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Tricycle</th>
                    <th>Service Type</th>
                    <th>Service Date</th>
                    <th>Cost</th>
                    <th>Next Service</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>

            <tbody>

                @forelse($maintenanceRecords->where('status', 'completed') as $record)

                    <tr>
                        <td>
                            {{ $record->tricycle?->unit_number ?? 'Unknown Unit' }}
                        </td>

                        <td>
                            @if($record->service_type === 'other')
                                Other: {{ $record->other_reason }}
                            @else
                                {{ ucwords(str_replace('_', ' ', $record->service_type)) }}
                            @endif
                        </td>

                        <td>
                            {{ $record->service_date?->format('M d, Y') }}
                        </td>

                        <td>
                            ₱{{ number_format((float) $record->service_cost, 2) }}
                        </td>

                        <td>
                            {{ $record->next_service_date?->format('M d, Y') ?? 'Not scheduled' }}
                        </td>

                        <td>
                            <span class="badge bg-success">Completed</span>
                        </td>

                        <td>
                            {{ $record->notes ?: '—' }}
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="text-center">
                            No completed maintenance records yet.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</x-admin.panel>


    {{-- RECORD MAINTENANCE MODAL --}}
    <x-admin.dialog id="maintenance-dialog" title="Record Service Details">

        <form method="POST"
              action="{{ route('admin.maintenance.store') }}"
              class="ts-form-stack"
              onsubmit="sessionStorage.setItem('active_admin_page', '#maintenance')">

            @csrf

            <x-admin.field
                label="Tricycle Unit"
                name="tricycle_id"
                type="select">

                <option value="">Choose unit</option>

                @foreach($tricycles as $unit)
                    <option value="{{ $unit->id }}"
                        {{ old('tricycle_id') == $unit->id ? 'selected' : '' }}>
                        {{ $unit->unit_number }}
                        ({{ ucfirst($unit->status) }})
                    </option>
                @endforeach

            </x-admin.field>

            @error('tricycle_id')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            {{-- SERVICE TYPE --}}
            <x-admin.field
                label="Service Type"
                name="service_type"
                type="select">

                <option value="">Choose service type</option>

                <option value="oil_change"
                    {{ old('service_type') === 'oil_change' ? 'selected' : '' }}>
                    Oil Change
                </option>

                <option value="repair"
                    {{ old('service_type') === 'repair' ? 'selected' : '' }}>
                    Repair
                </option>

                <option value="inspection"
                    {{ old('service_type') === 'inspection' ? 'selected' : '' }}>
                    Inspection
                </option>

                <option value="other"
                    {{ old('service_type') === 'other' ? 'selected' : '' }}>
                    Other
                </option>

            </x-admin.field>

            @error('service_type')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            {{-- OTHER REASON --}}
            <div id="maintenance-other-reason"
                 @if(old('service_type') !== 'other') hidden @endif>

                <x-admin.field
                    label="Specify Other Reason"
                    name="other_reason"
                    maxlength="250"
                    placeholder="Enter the reason for maintenance"
                    :value="old('other_reason')"
                />

                @error('other_reason')
                    <div class="alert alert-danger py-2">{{ $message }}</div>
                @enderror

            </div>

            {{-- MAINTENANCE STATUS --}}
            <x-admin.field
                label="Maintenance Action"
                name="status"
                type="select">

                <option value="scheduled"
                    {{ old('status', 'scheduled') === 'scheduled' ? 'selected' : '' }}>
                    Schedule Maintenance
                </option>

                <option value="in_progress"
                    {{ old('status') === 'in_progress' ? 'selected' : '' }}>
                    Start Immediately
                </option>

            </x-admin.field>

            <p class="ts-muted">
                Scheduled maintenance will not change the tricycle's availability.
                Starting immediately will change its status to Maintenance.
            </p>

            @error('status')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <x-admin.field
                label="Service Date"
                name="service_date"
                type="date"
                :value="old('service_date')"
            />

            @error('service_date')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <x-admin.field
                label="Service Cost (₱)"
                name="service_cost"
                type="number"
                min="0"
                step="0.01"
                max="99999999.99"
                placeholder="Enter amount"
                :value="old('service_cost')"
            />

            @error('service_cost')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <x-admin.field
                label="Next Service Date (Optional)"
                name="next_service_date"
                type="date"
                :required="false"
                :value="old('next_service_date')"
            />

            @error('next_service_date')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <x-admin.field
                label="Notes (Optional)"
                name="notes"
                :required="false"
                maxlength="250"
                placeholder="Additional service details"
                :value="old('notes')"
            />

            @error('notes')
                <div class="alert alert-danger py-2">{{ $message }}</div>
            @enderror

            <div class="d-flex justify-content-end gap-2 mt-3">

                <button type="button"
                        class="btn btn-soft"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="submit" class="btn btn-primary">
                    Save Service Record
                </button>

            </div>

        </form>

    </x-admin.dialog>

    {{-- REOPEN MODAL AFTER VALIDATION ERROR --}}
    @if(
        $errors->has('tricycle_id') ||
        $errors->has('service_type') ||
        $errors->has('other_reason') ||
        $errors->has('service_date') ||
        $errors->has('service_cost') ||
        $errors->has('next_service_date') ||
        $errors->has('notes') ||
        $errors->has('status') ||
        $errors->has('maintenance')
    )
        <span id="maintenance-validation-failed" hidden></span>
    @endif

</section>
