<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Driver;
use App\Models\Tricycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\DriverSwap;
use App\Services\ActivityLogger;

class AssignmentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'tricycle_id' => ['required', 'integer', 'exists:tricycles,id'],
            'start_date' => ['required', 'date'],
            'expected_return_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date'
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = DB::transaction(function () use ($validated) {

            // Lock the selected records while checking availability.
            $driver = Driver::whereKey($validated['driver_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $tricycle = Tricycle::whereKey($validated['tricycle_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Check whether the driver account is active.
            if (!$driver->user || !$driver->user->is_active) {
                throw ValidationException::withMessages([
                    'driver_id' => 'This driver account is inactive.',
                ]);
            }

            // Check whether the driver already has an active assignment.
            $driverBusy = Assignment::where('driver_id', $driver->id)
                ->where('status', 'active')
                ->exists();

            if ($driverBusy) {
                throw ValidationException::withMessages([
                    'driver_id' => 'This driver already has an active assignment.',
                ]);
            }

            // Check whether the tricycle is available.
            if ($tricycle->status !== 'available') {

                $message = $tricycle->status === 'maintenance'
                    ? 'This tricycle is currently undergoing maintenance and cannot be assigned.'
                    : 'This tricycle is not available.';

                throw ValidationException::withMessages([
                    'tricycle_id' => $message,
                ]);
            }

            // Create the assignment.
            $newAssignment = Assignment::create([
                'driver_id' => $driver->id,
                'tricycle_id' => $tricycle->id,
                'start_date' => $validated['start_date'],
                'expected_return_date' => $validated['expected_return_date'] ?? null,
                'daily_rate' => $tricycle->daily_rate,
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Update the tricycle status.
            $tricycle->update([
                'status' => 'assigned',
            ]);

            return $newAssignment;
        });

        // Load related records for the activity description.
        $assignment->load(['driver.user', 'tricycle']);

        app(ActivityLogger::class)->log(
            'Created',
            'Assigned tricycle ' . $assignment->tricycle->unit_number .
            ' to driver ' . $assignment->driver->user->name . '.',
            $assignment,
            [
                'driver_id' => $assignment->driver_id,
                'driver_name' => $assignment->driver->user->name,
                'tricycle_id' => $assignment->tricycle_id,
                'unit_number' => $assignment->tricycle->unit_number,
                'start_date' => $assignment->start_date?->toDateString(),
                'expected_return_date' => $assignment->expected_return_date?->toDateString(),
                'daily_rate' => $assignment->daily_rate,
                'status' => $assignment->status,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Driver and tricycle assigned successfully!');
    }

    public function complete(Assignment $assignment)
    {
        try {
            $completedAssignment = DB::transaction(function () use ($assignment) {

                $assignment = Assignment::whereKey($assignment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($assignment->status !== 'active') {
                    throw ValidationException::withMessages([
                        'assignment' => 'This assignment is already completed or cancelled.',
                    ]);
                }

                // Prevent completing an assignment before its start date.
                if ($assignment->start_date->isFuture()) {
                    throw ValidationException::withMessages([
                        'assignment' => 'You cannot complete an assignment before its start date.',
                    ]);
                }

                // Calculate total rental fee as of today's return date and block completion if unpaid.
                $assignment->actual_return_date = now()->toDateString();
                $totalRentalFee = (float) $assignment->totalRentalFee();
                $totalPaid = (float) $assignment->payments()
                    ->where('status', 'recorded')
                    ->sum('amount');
                $remainingBalance = round($totalRentalFee - $totalPaid, 2);

                if ($remainingBalance > 0.009) {
                    throw ValidationException::withMessages([
                        'assignment' => 'Cannot complete assignment. Remaining balance of ₱' .
                            number_format($remainingBalance, 2) .
                            ' must be paid first.',
                    ]);
                }

                $tricycle = Tricycle::whereKey($assignment->tricycle_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $assignment->update([
                    'status' => 'completed',
                    'actual_return_date' => now()->toDateString(),
                ]);

                $tricycle->update([
                    'status' => 'available',
                ]);

                return $assignment;
            });
        } catch (ValidationException $e) {
            $baseUrl = strtok(url()->previous(), '#');

            return redirect()
                ->to($baseUrl . '#assignments')
                ->with('error', collect($e->errors())->flatten()->first())
                ->with('active_admin_page', 'assignments');
        }

        $completedAssignment->load(['driver.user', 'tricycle']);

        app(ActivityLogger::class)->log(
            'Completed',
            'Completed the rental assignment for driver ' .
            $completedAssignment->driver->user->name .
            ' using tricycle ' .
            $completedAssignment->tricycle->unit_number . '.',
            $completedAssignment,
            [
                'driver_name' => $completedAssignment->driver->user->name,
                'unit_number' => $completedAssignment->tricycle->unit_number,
                'start_date' => $completedAssignment->start_date?->toDateString(),
                'expected_return_date' => $completedAssignment->expected_return_date?->toDateString(),
                'actual_return_date' => $completedAssignment->actual_return_date?->toDateString(),
                'daily_rate' => $completedAssignment->daily_rate,
                'status' => $completedAssignment->status,
            ]
        );

        $baseUrl = strtok(url()->previous(), '#');

        return redirect()
            ->to($baseUrl . '#assignments')
            ->with('success', 'Assignment completed successfully. Tricycle is now available.')
            ->with('active_admin_page', 'assignments');
    }

    public function swap(Request $request)
    {
        $validated = $request->validate([
            'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
            'replacement_driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'swap_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $swapDetails = DB::transaction(function () use ($validated) {

            $assignment = Assignment::whereKey($validated['assignment_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($assignment->status !== 'active') {
                throw ValidationException::withMessages([
                    'assignment_id' => 'Only active assignments can have a driver swap.',
                ]);
            }

            $currentDriverId = $assignment->driver_id;

            if ((int) $currentDriverId === (int) $validated['replacement_driver_id']) {
                throw ValidationException::withMessages([
                    'replacement_driver_id' => 'The replacement driver must be different from the current driver.',
                ]);
            }

            $replacementDriver = Driver::whereKey($validated['replacement_driver_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($replacementDriver->archived_at !== null) {
                throw ValidationException::withMessages([
                    'replacement_driver_id' => 'Archived drivers cannot be assigned.',
                ]);
            }

            if (!$replacementDriver->user || !$replacementDriver->user->is_active) {
                throw ValidationException::withMessages([
                    'replacement_driver_id' => 'The replacement driver account is inactive.',
                ]);
            }

            $alreadyAssigned = Assignment::where('driver_id', $replacementDriver->id)
                ->where('status', 'active')
                ->exists();

            if ($alreadyAssigned) {
                throw ValidationException::withMessages([
                    'replacement_driver_id' => 'This driver already has an active assignment.',
                ]);
            }

            // Get the previous driver's information.
            $previousDriver = Driver::with('user')
                ->findOrFail($currentDriverId);

            // Save the previous and replacement driver details.
            $driverSwap = DriverSwap::create([
                'assignment_id' => $assignment->id,
                'previous_driver_id' => $currentDriverId,
                'replacement_driver_id' => $replacementDriver->id,
                'swap_date' => $validated['swap_date'],
                'reason' => $validated['reason'] ?? null,
            ]);

            // Update the active assignment to the replacement driver.
            $assignment->update([
                'driver_id' => $replacementDriver->id,
            ]);

            return [
                'assignment' => $assignment,
                'swap' => $driverSwap,
                'previous_driver' => $previousDriver,
                'replacement_driver' => $replacementDriver,
            ];
        });

        // Record the successful driver swap.
        $assignment = $swapDetails['assignment'];
        $previousDriver = $swapDetails['previous_driver'];
        $replacementDriver = $swapDetails['replacement_driver'];

        $assignment->load('tricycle');

        app(ActivityLogger::class)->log(
            'Swapped',
            'Replaced driver ' . $previousDriver->user->name .
            ' with ' . $replacementDriver->user->name .
            ' for tricycle ' . $assignment->tricycle->unit_number . '.',
            $assignment,
            [
                'assignment_id' => $assignment->id,
                'unit_number' => $assignment->tricycle->unit_number,
                'previous_driver_id' => $previousDriver->id,
                'previous_driver_name' => $previousDriver->user->name,
                'replacement_driver_id' => $replacementDriver->id,
                'replacement_driver_name' => $replacementDriver->user->name,
                'swap_date' => $validated['swap_date'],
                'reason' => $validated['reason'] ?? null,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Driver swap completed successfully!')
            ->with('active_admin_page', 'assignments');
    }

    public function byDate(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $selectedDate = $validated['date'];

        // Find assignments that had not yet started or had already ended
        // outside the selected date.
        $assignments = \App\Models\Assignment::with([
            'driver.user',
            'tricycle',
            'driverSwaps.previousDriver.user',
            'driverSwaps.replacementDriver.user',
        ])
            ->whereDate('start_date', '<=', $selectedDate)
            ->where(function ($query) use ($selectedDate) {
                $query->whereNull('actual_return_date')
                    ->orWhereDate('actual_return_date', '>=', $selectedDate);
            })
            ->orderBy('start_date')
            ->get();

        $results = $assignments->map(function ($assignment) use ($selectedDate) {

            $swaps = $assignment->driverSwaps
                ->sortBy(function ($swap) {
                    return $swap->swap_date?->toDateString() ?? '';
                })
                ->values();

            // Find the latest swap that had taken effect on the selected date.
            $applicableSwap = $swaps
                ->filter(function ($swap) use ($selectedDate) {
                    return $swap->swap_date
                        && $swap->swap_date->toDateString() <= $selectedDate;
                })
                ->last();

            if ($applicableSwap) {
                $assignedDriver = $applicableSwap->replacementDriver;
            } elseif ($swaps->isNotEmpty()) {
                // Before the first swap, the original driver was assigned.
                $assignedDriver = $swaps->first()->previousDriver;
            } else {
                $assignedDriver = $assignment->driver;
            }

            return [
                'assignment_id' => $assignment->id,
                'driver_name' => $assignedDriver?->user?->name ?? 'Unknown Driver',
                'driver_type' => $assignedDriver?->driver_type ?? '—',
                'tricycle' => $assignment->tricycle?->unit_number ?? 'Unknown Unit',
                'plate_number' => $assignment->tricycle?->plate_number ?? '—',
                'start_date' => $assignment->start_date?->format('M d, Y'),
                'expected_return_date' => $assignment->expected_return_date?->format('M d, Y') ?? 'Not set',
                'status' => $assignment->status,
                'daily_rate' => number_format((float) $assignment->daily_rate, 2, '.', ''),
                'swap_history' => $swaps->map(function ($swap) {
                    return [
                        'previous_driver' => $swap->previousDriver?->user?->name ?? 'Unknown Driver',
                        'replacement_driver' => $swap->replacementDriver?->user?->name ?? 'Unknown Driver',
                        'swap_date' => $swap->swap_date?->format('M d, Y') ?? '—',
                        'reason' => $swap->reason,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'date' => $selectedDate,
            'count' => $results->count(),
            'data' => $results->values(),
        ]);
    }
}