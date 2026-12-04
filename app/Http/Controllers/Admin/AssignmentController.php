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

        DB::transaction(function () use ($validated) {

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
                throw ValidationException::withMessages([
                    'tricycle_id' => 'This tricycle is not available.',
                ]);
            }

            // Create the assignment.
            Assignment::create([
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
        });

        return redirect()
            ->back()
            ->with('success', 'Driver and tricycle assigned successfully!');
    }


public function complete(Assignment $assignment)
{
    DB::transaction(function () use ($assignment) {

        $assignment = Assignment::whereKey($assignment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($assignment->status !== 'active') {
            throw ValidationException::withMessages([
                'assignment' => 'This assignment is already completed or cancelled.',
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
    });

    return redirect()
        ->back()
        ->with('success', 'Assignment completed successfully. Tricycle is now available.');
}


public function swap(Request $request)
{
    $validated = $request->validate([
        'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
        'replacement_driver_id' => ['required', 'integer', 'exists:drivers,id'],
        'swap_date' => ['required', 'date'],
        'reason' => ['nullable', 'string', 'max:1000'],
    ]);

    DB::transaction(function () use ($validated) {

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

        // Save the previous and replacement driver details.
        DriverSwap::create([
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
    });

    return redirect()
    ->back()
    ->with('success', 'Driver and tricycle assigned successfully!')
    ->with('active_admin_page', 'assignments');
}

}
