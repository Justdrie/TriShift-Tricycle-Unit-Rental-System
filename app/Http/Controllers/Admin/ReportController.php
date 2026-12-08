<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\YearlyReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /**
     * Display filtered report totals and year-end warning.
     */
    public function data(Request $request)
    {
        $filters = $this->validateFilters($request);

        $payments = $this->paymentQuery($filters);
        $maintenance = $this->maintenanceQuery($filters);
        $assignments = $this->assignmentQuery($filters);

        $today = now('Asia/Manila');
        $showYearEndWarning = $today->month === 12 && $today->day >= 24;

        $yearEndWarning = null;

        if ($showYearEndWarning) {
            $nextYear = $today->year + 1;

            $closingDate = Carbon::create(
                $nextYear,
                1,
                1,
                0,
                5,
                0,
                'Asia/Manila'
            );

            $daysRemaining = (int) $today
                ->copy()
                ->startOfDay()
                ->diffInDays($closingDate->copy()->startOfDay());

            $yearEndWarning = [
                'year' => $today->year,
                'closing_date' => $closingDate->toDateString(),
                'closing_time' => '12:05 AM',
                'closing_at' => $closingDate->toIso8601String(),
                'days_remaining' => $daysRemaining,
                'message' =>
                    "The {$today->year} financial year will be archived on January 1, {$nextYear}, at 12:05 AM (Asia/Manila). Download your yearly CSV reports before closing.",
            ];
        }

        return response()->json([
            'collections' => [
                'count' => (clone $payments)->count(),
                'total' => (float) (clone $payments)->sum('amount'),
            ],

            'maintenance' => [
                'count' => (clone $maintenance)->count(),
                'total' => (float) (clone $maintenance)->sum('service_cost'),
            ],

            'assignments' => [
                'count' => $assignments->count(),
            ],

            'year_end_warning' => $yearEndWarning,
        ]);
    }

    /**
     * Retrieve archived financial years.
     */
    public function archives()
    {
        $archives = YearlyReport::query()
            ->where('is_closed', true)
            ->orderByDesc('year')
            ->get([
                'id',
                'year',
                'total_collections',
                'total_maintenance_cost',
                'payment_count',
                'maintenance_count',
                'archived_at',
            ]);

        return response()->json([
            'archives' => $archives->map(function ($archive) {
                return [
                    'id' => $archive->id,
                    'year' => $archive->year,
                    'total_collections' => (float) $archive->total_collections,
                    'total_maintenance_cost' => (float) $archive->total_maintenance_cost,
                    'payment_count' => $archive->payment_count,
                    'maintenance_count' => $archive->maintenance_count,
                    'archived_at' => $archive->archived_at?->toIso8601String(),
                ];
            })->values(),
        ]);
    }

    /**
     * Export filtered report records as CSV.
     */
    public function export(Request $request, string $type)
    {
        abort_unless(
            in_array($type, ['payments', 'services'], true),
            404
        );

        $filters = $this->validateFilters($request);

        $archiveYear = $request->input('archive_year');

        if ($type === 'payments') {
            $records = $this->paymentQuery($filters)
                ->with([
                    'assignment.driver.user',
                    'assignment.tricycle',
                ])
                ->orderBy('payment_date')
                ->get();

            $filename = $archiveYear
                ? "trishift-rental-collections-{$archiveYear}.csv"
                : 'trishift-rental-collections.csv';

            $headers = [
                'Payment Date',
                'Driver',
                'Tricycle Unit',
                'Amount (PHP)',
                'Receipt Reference',
                'Status',
            ];

            $rows = $records->map(function ($payment) {
                return [
                    optional($payment->payment_date)->format('d/m/Y')
                    ?? (string) $payment->getRawOriginal('payment_date'),
                    $payment->assignment?->driver?->user?->name ?? 'Unknown Driver',
                    $payment->assignment?->tricycle?->unit_number ?? 'Unknown Unit',
                    number_format((float) $payment->amount, 2, '.', ''),
                    $payment->receipt_reference ?? '',
                    $payment->status,
                ];
            });
        } else {
            $records = $this->maintenanceQuery($filters)
                ->with('tricycle')
                ->orderBy('service_date')
                ->get();

            $filename = $archiveYear
                ? "trishift-maintenance-costs-{$archiveYear}.csv"
                : 'trishift-maintenance-costs.csv';

            $headers = [
                'Service Date',
                'Tricycle Unit',
                'Service Type',
                'Other Reason',
                'Service Cost (PHP)',
                'Status',
                'Notes',
            ];

            $rows = $records->map(function ($record) {
                return [
                    optional($record->service_date)->format('d/m/Y')
                    ?? (string) $record->getRawOriginal('service_date'),
                    $record->tricycle?->unit_number ?? 'Unknown Unit',
                    $record->service_type,
                    $record->other_reason ?? '',
                    number_format((float) $record->service_cost, 2, '.', ''),
                    $record->status,
                    $record->notes ?? '',
                ];
            });
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM for proper Excel character display.
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, $headers);

            foreach ($rows as $row) {
                $safeRow = array_map(
                    fn ($value) => $this->safeCsvValue($value),
                    $row
                );

                fputcsv($file, $safeRow);
            }

            fclose($file);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export records belonging to a specific archived year.
     */
    public function exportArchive(
        Request $request,
        string $year,
        string $type
    ) {
        abort_unless(
            in_array($type, ['payments', 'services'], true),
            404
        );

        $year = (int) $year;

        // Only allow downloads for years that have been archived.
        YearlyReport::query()
            ->where('year', $year)
            ->where('is_closed', true)
            ->firstOrFail();

        // Apply the exact calendar-year date range.
        $request->merge([
            'start_date' => "{$year}-01-01",
            'end_date' => "{$year}-12-31",
            'driver_id' => null,
            'tricycle_id' => null,
            'archive_year' => $year,
        ]);

        return $this->export($request, $type);
    }

    /**
     * Validate the report filters.
     */
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'driver_id' => [
                'nullable',
                'integer',
                'exists:drivers,id',
            ],

            'tricycle_id' => [
                'nullable',
                'integer',
                'exists:tricycles,id',
            ],
        ]);
    }

    /**
     * Query recorded payments using the selected filters.
     */
    private function paymentQuery(array $filters)
    {
        return Payment::query()
            ->where('status', 'recorded')

            ->when($filters['start_date'] ?? null, function ($query, $date) {
                $query->whereDate('payment_date', '>=', $date);
            })

            ->when($filters['end_date'] ?? null, function ($query, $date) {
                $query->whereDate('payment_date', '<=', $date);
            })

            ->whereHas('assignment', function ($query) use ($filters) {
                $query
                    ->when($filters['driver_id'] ?? null, function ($query, $driverId) {
                        $query->where('driver_id', $driverId);
                    })

                    ->when($filters['tricycle_id'] ?? null, function ($query, $tricycleId) {
                        $query->where('tricycle_id', $tricycleId);
                    });
            });
    }

    /**
     * Query maintenance records using the selected filters.
     */
    private function maintenanceQuery(array $filters)
    {
        return Maintenance::query()

            ->when($filters['start_date'] ?? null, function ($query, $date) {
                $query->whereDate('service_date', '>=', $date);
            })

            ->when($filters['end_date'] ?? null, function ($query, $date) {
                $query->whereDate('service_date', '<=', $date);
            })

            ->when($filters['tricycle_id'] ?? null, function ($query, $tricycleId) {
                $query->where('tricycle_id', $tricycleId);
            });
    }

    /**
     * Query assignments using the selected filters.
     */
    private function assignmentQuery(array $filters)
    {
        return Assignment::query()

            ->when($filters['start_date'] ?? null, function ($query, $date) {
                $query->whereDate('start_date', '>=', $date);
            })

            ->when($filters['end_date'] ?? null, function ($query, $date) {
                $query->whereDate('start_date', '<=', $date);
            })

            ->when($filters['driver_id'] ?? null, function ($query, $driverId) {
                $query->where('driver_id', $driverId);
            })

            ->when($filters['tricycle_id'] ?? null, function ($query, $tricycleId) {
                $query->where('tricycle_id', $tricycleId);
            });
    }

    /**
     * Prevent spreadsheet formula injection in CSV text fields.
     */
    private function safeCsvValue($value): string
    {
        $value = (string) ($value ?? '');

        if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
