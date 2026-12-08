@extends('layouts.user')
@php
    $activePage = 'assignments';
    $today = \Carbon\Carbon::today();
    $selectedPeriod = request('period', 'today');
    $hasVisibleAssignment = false;
@endphp
@section('document-title', 'Assignments')
@section('page-title', 'Assignments')

@section('content')
    <div class="ts-user-page-intro">
        <h2>My Assignments</h2>
        <p>View your assigned tricycle and operating period.</p>
    </div>

    <x-user.period-filter label="Assignment date" target="assignments" :selected="$selectedPeriod" />

    @if (($assignments ?? collect())->isNotEmpty())
        @foreach ($assignments as $assignment)
            @php
                $tricycle = $assignment->tricycle;
                $unitLabel = $tricycle->unit_number ?? $tricycle->plate_number ?? 'N/A';
                $startDate = \Carbon\Carbon::parse($assignment->start_date)->startOfDay();
                $endDate = $assignment->expected_return_date
                    ? \Carbon\Carbon::parse($assignment->expected_return_date)->startOfDay()
                    : $startDate->copy();

                // Effective date used by the period filter so active/upcoming assignments
                // spanning today or within the current 7-day window remain visible.
                $isActiveToday = ($assignment->status === 'active') && $today->betweenIncluded($startDate, $endDate);
                $isUpcomingWithinWeek = $startDate->greaterThanOrEqualTo($today) && $startDate->lessThanOrEqualTo($today->copy()->addDays(7));
                $filterDate = ($isActiveToday || $isUpcomingWithinWeek) ? $today : $startDate;

                $daysAgo = $filterDate->diffInDays($today, false);
                $matchesInitialPeriod = match ($selectedPeriod) {
                    'all' => true,
                    'today' => $daysAgo === 0,
                    'week' => $daysAgo >= 0 && $daysAgo < 7,
                    default => $filterDate->isSameMonth($today),
                };

                if ($matchesInitialPeriod) {
                    $hasVisibleAssignment = true;
                }
            @endphp

            <section
                class="ts-user-card ts-user-assignment-card"
                aria-labelledby="assigned-tricycle-heading-{{ $assignment->id }}"
                data-assignment-card
                data-record-date="{{ $filterDate->toDateString() }}"
                data-start-date="{{ $startDate->toDateString() }}"
                data-end-date="{{ $endDate->toDateString() }}"
                data-status="{{ $assignment->status ?? 'active' }}"
                @unless($matchesInitialPeriod) hidden @endunless
            >
                <div class="ts-user-card-heading">
                    <h3 id="assigned-tricycle-heading-{{ $assignment->id }}">Assigned tricycle</h3>
                    <span class="ts-user-badge ts-user-badge-soft">
                        {{ ucfirst($assignment->status ?? 'Active') }}
                    </span>
                </div>

                <div class="ts-user-assignment-details">
                    <div class="ts-user-assignment-image">
                        <img src="{{ asset('images/user/motor1') }}" alt="Your assigned green tricycle, unit {{ $unitLabel }}" width="200" height="139">
                    </div>
                    <dl class="ts-user-assignment-facts">
                        <div>
                            <dt>Unit</dt>
                            <dd>{{ $unitLabel }}</dd>
                        </div>
                        <div>
                            <dt>Date</dt>
                            <dd>{{ $startDate->format('j F Y') }}</dd>
                        </div>
                        <div>
                            <dt>Operating Period</dt>
                            <dd>
                                @if ($endDate && !$endDate->isSameDay($startDate))
                                    {{ $startDate->format('j M Y') }} – {{ $endDate->format('j M Y') }}
                                @else
                                    6:00 AM – 6:00 PM
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Agreed Rental</dt>
                            <dd>₱ {{ number_format((float) $assignment->daily_rate, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        @endforeach

        <p class="ts-user-table-empty" data-assignment-empty @if($hasVisibleAssignment) hidden @endif>No assignment for this period.</p>
    @else
        <p class="ts-user-table-empty" data-assignment-empty>No assignment for this period.</p>
    @endif
@endsection