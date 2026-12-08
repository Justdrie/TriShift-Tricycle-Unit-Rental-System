<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\Tricycle;
use App\Models\YearlyReport;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaintenanceController extends Controller
{
    /**
     * Record a new maintenance entry.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tricycle_id' => [
                'required',
                'integer',
                'exists:tricycles,id',
            ],
            'service_type' => [
                'required',
                Rule::in([
                    'oil_change',
                    'repair',
                    'inspection',
                    'other',
                ]),
            ],
            'other_reason' => [
                'nullable',
                'required_if:service_type,other',
                'string',
                'max:250',
            ],
            'service_date' => [
                'required',
                'date',
            ],
            'service_cost' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'next_service_date' => [
                'nullable',
                'date',
                'after:service_date',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:250',
            ],
            'status' => [
                'nullable',
                Rule::in([
                    'scheduled',
                    'in_progress',
                ]),
            ],
        ]);

        $serviceYear = (int) Carbon::parse(
            $validated['service_date']
        )->year;

        $status = $validated['status'] ?? 'scheduled';

        $maintenance = DB::transaction(function () use (
            $validated,
            $status,
            $serviceYear
        ) {
            // Create an open yearly record if one does not exist.
            DB::table('yearly_reports')->insertOrIgnore([
                'year' => $serviceYear,
                'total_collections' => 0,
                'total_maintenance_cost' => 0,
                'payment_count' => 0,
                'maintenance_count' => 0,
                'is_closed' => false,
                'archived_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Lock the financial year before recording maintenance.
            $yearlyReport = YearlyReport::where('year', $serviceYear)
                ->lockForUpdate()
                ->firstOrFail();

            if ($yearlyReport->is_closed) {
                throw ValidationException::withMessages([
                    'service_date' =>
                        "The financial year {$serviceYear} is archived. New maintenance records cannot be added to it.",
                ]);
            }

            $tricycle = Tricycle::whereKey($validated['tricycle_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Scheduled reminders are allowed while assigned.
            // Actual maintenance cannot start while assigned.
            if (
                $status === 'in_progress' &&
                $tricycle->status === 'assigned'
            ) {
                throw ValidationException::withMessages([
                    'tricycle_id' =>
                        'Maintenance cannot start while this tricycle is assigned to a driver. Complete its assignment first.',
                ]);
            }

            if ($status === 'in_progress') {
                $alreadyInMaintenance = Maintenance::where(
                    'tricycle_id',
                    $tricycle->id
                )
                    ->where('status', 'in_progress')
                    ->exists();

                if ($alreadyInMaintenance) {
                    throw ValidationException::withMessages([
                        'tricycle_id' =>
                            'This tricycle already has maintenance in progress.',
                    ]);
                }
            }

            $maintenance = Maintenance::create([
                'tricycle_id' => $tricycle->id,
                'service_type' => $validated['service_type'],
                'other_reason' =>
                    $validated['service_type'] === 'other'
                        ? $validated['other_reason']
                        : null,
                'service_date' => $validated['service_date'],
                'service_cost' => $validated['service_cost'],
                'next_service_date' =>
                    $validated['next_service_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => $status,
            ]);

            if ($status === 'in_progress') {
                $tricycle->update([
                    'status' => 'maintenance',
                ]);
            }

            return $maintenance;
        });

        $maintenance->load('tricycle');

        $unitNumber = $maintenance->tricycle?->unit_number
            ?? 'Unknown tricycle';

        $action = $status === 'in_progress'
            ? 'Started'
            : 'Scheduled';

        app(ActivityLogger::class)->log(
            $action,
            $status === 'in_progress'
                ? "Started maintenance for tricycle {$unitNumber}."
                : "Scheduled maintenance for tricycle {$unitNumber}.",
            $maintenance,
            [
                'maintenance_id' => $maintenance->id,
                'tricycle_id' => $maintenance->tricycle_id,
                'unit_number' => $unitNumber,
                'service_type' => $maintenance->service_type,
                'other_reason' => $maintenance->other_reason,
                'service_date' => $maintenance->service_date,
                'service_cost' => $maintenance->service_cost,
                'next_service_date' => $maintenance->next_service_date,
                'status' => $maintenance->status,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Maintenance record saved successfully!')
            ->with('active_admin_page', 'maintenance');
    }

    /**
     * Start a scheduled maintenance record.
     */
    public function start(Maintenance $maintenance)
    {
        $record = DB::transaction(function () use ($maintenance) {
            $record = Maintenance::whereKey($maintenance->id)
                ->lockForUpdate()
                ->firstOrFail();

            $serviceYear = (int) Carbon::parse(
                $record->service_date
            )->year;

            $yearlyReport = YearlyReport::where('year', $serviceYear)
                ->lockForUpdate()
                ->first();

            if ($yearlyReport?->is_closed) {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        "The financial year {$serviceYear} is archived. This maintenance record is read-only.",
                ]);
            }

            $tricycle = Tricycle::whereKey($record->tricycle_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== 'scheduled') {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        'Only scheduled maintenance can be started.',
                ]);
            }

            if ($tricycle->status === 'assigned') {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        'This tricycle is currently assigned. Complete its assignment before starting maintenance.',
                ]);
            }

            $alreadyInMaintenance = Maintenance::where(
                'tricycle_id',
                $tricycle->id
            )
                ->where('status', 'in_progress')
                ->where('id', '!=', $record->id)
                ->exists();

            if ($alreadyInMaintenance) {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        'Another maintenance record is already in progress for this tricycle.',
                ]);
            }

            $record->update([
                'status' => 'in_progress',
            ]);

            $tricycle->update([
                'status' => 'maintenance',
            ]);

            return $record;
        });

        $record->load('tricycle');

        $unitNumber = $record->tricycle?->unit_number
            ?? 'Unknown tricycle';

        app(ActivityLogger::class)->log(
            'Started',
            "Started maintenance for tricycle {$unitNumber}.",
            $record,
            [
                'maintenance_id' => $record->id,
                'tricycle_id' => $record->tricycle_id,
                'unit_number' => $unitNumber,
                'service_type' => $record->service_type,
                'service_date' => $record->service_date,
                'service_cost' => $record->service_cost,
                'status' => $record->status,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Maintenance started successfully!')
            ->with('active_admin_page', 'maintenance');
    }

    /**
     * Complete an ongoing maintenance record.
     */
    public function complete(Maintenance $maintenance)
    {
        $record = DB::transaction(function () use ($maintenance) {
            $record = Maintenance::whereKey($maintenance->id)
                ->lockForUpdate()
                ->firstOrFail();

            $serviceYear = (int) Carbon::parse(
                $record->service_date
            )->year;

            $yearlyReport = YearlyReport::where('year', $serviceYear)
                ->lockForUpdate()
                ->first();

            if ($yearlyReport?->is_closed) {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        "The financial year {$serviceYear} is archived. This maintenance record is read-only.",
                ]);
            }

            $tricycle = Tricycle::whereKey($record->tricycle_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        'Only maintenance currently in progress can be completed.',
                ]);
            }

            if ($tricycle->status === 'assigned') {
                throw ValidationException::withMessages([
                    'maintenance' =>
                        'This tricycle is assigned to a driver. Its availability cannot be changed.',
                ]);
            }

            $record->update([
                'status' => 'completed',
            ]);

            $otherOngoingMaintenance = Maintenance::where(
                'tricycle_id',
                $tricycle->id
            )
                ->where('status', 'in_progress')
                ->where('id', '!=', $record->id)
                ->exists();

            if (!$otherOngoingMaintenance) {
                $tricycle->update([
                    'status' => 'available',
                ]);
            }

            return $record;
        });

        $record->load('tricycle');

        $unitNumber = $record->tricycle?->unit_number
            ?? 'Unknown tricycle';

        app(ActivityLogger::class)->log(
            'Completed',
            "Completed maintenance for tricycle {$unitNumber}.",
            $record,
            [
                'maintenance_id' => $record->id,
                'tricycle_id' => $record->tricycle_id,
                'unit_number' => $unitNumber,
                'service_type' => $record->service_type,
                'service_date' => $record->service_date,
                'service_cost' => $record->service_cost,
                'next_service_date' => $record->next_service_date,
                'status' => $record->status,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Maintenance completed! Tricycle availability has been updated.')
            ->with('active_admin_page', 'maintenance');
    }
}