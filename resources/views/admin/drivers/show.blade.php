
@extends('layouts.admin')

@section('content')
<section class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Driver Profile</h2>
            <p class="text-muted">Driver information and assignment history.</p>
        </div>

        <a href="{{ route('admin.dashboard') }}"
           class="btn btn-soft">
            Back to Drivers
        </a>
    </div>

    <div class="card p-4 mb-4">
        <h4>Personal Information</h4>

        <div class="row mt-3">
            <div class="col-md-6 mb-3">
                <strong>Driver Name</strong>
                <p>{{ $driver->user->name }}</p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Contact Number</strong>
                <p>{{ $driver->contact_number }}</p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Driver Type</strong>
                <p>{{ ucfirst($driver->driver_type) }}</p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Account Status</strong>
                <p>{{ $driver->user->is_active ? 'Active' : 'Inactive' }}</p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Username</strong>
                <p>{{ $driver->user->username }}</p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Email</strong>
                <p>{{ $driver->user->email }}</p>
            </div>
        </div>
    </div>

    <div class="card p-4">
        <h4>Assignment History</h4>

        <div class="table-responsive mt-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tricycle</th>
                        <th>Start Date</th>
                        <th>Return Date</th>
                        <th>Daily Rate</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($driver->assignments as $assignment)
                        <tr>
                            <td>{{ $assignment->tricycle?->unit_number ?? 'Unknown' }}</td>

                            <td>{{ $assignment->start_date?->format('M d, Y') ?? '—' }}</td>

                            <td>{{ $assignment->actual_return_date?->format('M d, Y') ?? 'Not returned' }}</td>

                            <td>₱{{ number_format((float) $assignment->daily_rate, 2) }}</td>

                            <td>{{ ucfirst($assignment->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                No assignment history available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</section>
@endsection
