<?php

namespace App\Services;

use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\YearlyReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YearEndClosingService
{
    /**
     * Close and archive a completed financial year.
     */
    public function closeYear(int $year): YearlyReport
    {
        if ($year >= now()->year || $year < 2000) {
            throw ValidationException::withMessages([
                'year' => 'Only completed financial years can be archived.',
            ]);
        }

        return DB::transaction(function () use ($year) {

            // Create an open yearly record if one does not exist.
            // insertOrIgnore handles concurrent attempts safely.
            DB::table('yearly_reports')->insertOrIgnore([
                'year' => $year,
                'total_collections' => 0,
                'total_maintenance_cost' => 0,
                'payment_count' => 0,
                'maintenance_count' => 0,
                'is_closed' => false,
                'archived_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Lock the yearly record before closing it.
            $yearlyReport = YearlyReport::where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            if ($yearlyReport->is_closed) {
                throw ValidationException::withMessages([
                    'year' => "The financial year {$year} has already been archived.",
                ]);
            }

            // Calculate recorded rental collections.
            $payments = Payment::query()
                ->where('status', 'recorded')
                ->whereYear('payment_date', $year);

            $totalCollections = (clone $payments)->sum('amount');
            $paymentCount = (clone $payments)->count();

            // Calculate maintenance costs.
            $maintenance = Maintenance::query()
                ->whereYear('service_date', $year);

            $totalMaintenanceCost = (clone $maintenance)->sum('service_cost');
            $maintenanceCount = (clone $maintenance)->count();

            // Save final totals and permanently close the year.
            $yearlyReport->update([
                'total_collections' => $totalCollections,
                'total_maintenance_cost' => $totalMaintenanceCost,
                'payment_count' => $paymentCount,
                'maintenance_count' => $maintenanceCount,
                'is_closed' => true,
                'archived_at' => now(),
            ]);

            return $yearlyReport->fresh();
        });
    }
}