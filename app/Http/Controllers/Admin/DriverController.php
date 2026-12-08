<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Payment;
use App\Models\Assignment;
use Illuminate\Support\Facades\Validator;
use App\Models\Maintenance;
use App\Models\Tricycle;
use App\Services\ActivityLogger;
use Carbon\Carbon;

class DriverController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'contact_number' => ['required', 'string', 'max:20'],
            'driver_type' => ['required', Rule::in(['regular', 'substitute'])],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $driver = DB::transaction(function () use ($validated) {

            // Create the driver's login account.
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'driver',
                'is_active' => true,
            ]);

            // Create the driver's profile.
            return Driver::create([
                'user_id' => $user->id,
                'contact_number' => $validated['contact_number'],
                'driver_type' => $validated['driver_type'],
            ]);
        });

        // Record the successful driver creation.
        app(ActivityLogger::class)->log(
            'Created',
            'Created a new driver account for ' . $validated['name'] . '.',
            $driver,
            [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'contact_number' => $validated['contact_number'],
                'driver_type' => $validated['driver_type'],
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Driver account and profile created successfully!');
    }

    public function index()
    {
        // Active drivers
        $drivers = Driver::with('user')
            ->whereNull('archived_at')
            ->latest()
            ->get();

        // Archived drivers
        $archivedDrivers = Driver::with('user')
            ->whereNotNull('archived_at')
            ->latest()
            ->get();

        // Driver statistics (active drivers only)
        $regularDrivers = Driver::whereNull('archived_at')
            ->where('driver_type', 'regular')
            ->count();

        $substituteDrivers = Driver::whereNull('archived_at')
            ->where('driver_type', 'substitute')
            ->count();

        $activeProfiles = Driver::whereNull('archived_at')
            ->whereHas('user', function ($query) {
                $query->where('is_active', true);
            })
            ->count();

        // Tricycle information
        $tricycles = \App\Models\Tricycle::latest()->get();

        $totalUnits = \App\Models\Tricycle::count();

        $availableUnits = \App\Models\Tricycle::where('status', 'available')->count();

        $maintenanceTricycles = \App\Models\Tricycle::where(
            'status',
            'maintenance'
        )->get();

        $maintenanceUnits = \App\Models\Tricycle::where('status', 'maintenance')->count();

        $assignedUnits = \App\Models\Tricycle::where('status', 'assigned')->count();

        // Drivers available for new assignments
        $activeDrivers = Driver::with('user')
            ->whereNull('archived_at')
            ->whereHas('user', function ($query) {
                $query->where('is_active', true);
            })
            ->whereDoesntHave('assignments', function ($query) {
                $query->where('status', 'active');
            })
            ->get();

        // Available tricycles
        $availableTricycles = \App\Models\Tricycle::where('status', 'available')
            ->latest()
            ->get();

        // Assignment records, including historical records
        $assignments = \App\Models\Assignment::with([
            'driver.user',
            'tricycle',
            'driverSwaps.previousDriver.user',
            'driverSwaps.replacementDriver.user',
        ])->latest()->get();

        // Active or completed assignments that still have unpaid balances.
        $paymentAssignments = Assignment::with([
            'driver.user',
            'tricycle',
        ])
            ->withSum([
                'payments as recorded_payments_total' => function ($query) {
                    $query->where('status', 'recorded');
                }
            ], 'amount')
            ->whereIn('status', ['active', 'completed'])
            ->latest()
            ->get()
            ->map(function ($assignment) {

                if (!$assignment->actual_return_date) {
                    $assignment->actual_return_date = today()->toDateString();
                }

                $totalRentalFee = $assignment->totalRentalFee();

                $totalPaid = (float) (
                    $assignment->recorded_payments_total ?? 0
                );

                $assignment->total_rental_fee = $totalRentalFee;

                $assignment->total_paid = $totalPaid;

                $assignment->remaining_balance = round(
                    $totalRentalFee - $totalPaid,
                    2
                );

                return $assignment;

            })
            ->filter(function ($assignment) {
                return $assignment->remaining_balance > 0.009;
            })
            ->values();

        $payments = Payment::with([
            'assignment.driver.user',
            'assignment.tricycle',
        ])
            ->latest('payment_date')
            ->get();

        // COLLECTIONS FOR THE CURRENT MONTH
        $collectionsMonthly = Payment::where('status', 'recorded')
            ->whereYear('payment_date', today()->year)
            ->whereMonth('payment_date', today()->month)
            ->sum('amount');

        // COLLECTIONS RECEIVED TODAY
        $collectionsToday = Payment::where('status', 'recorded')
            ->whereDate('payment_date', today())
            ->sum('amount');

        // NUMBER OF PAYMENTS THIS MONTH
        $paymentCount = Payment::where('status', 'recorded')
            ->whereYear('payment_date', today()->year)
            ->whereMonth('payment_date', today()->month)
            ->count();

        // DAILY COLLECTION SUMMARIES FOR THE CURRENT MONTH
        $dailyCollections = Payment::select(
                'payment_date',
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->where('status', 'recorded')
            ->whereYear('payment_date', today()->year)
            ->whereMonth('payment_date', today()->month)
            ->groupBy('payment_date')
            ->orderByDesc('payment_date')
            ->get();

        // MAINTENANCE HISTORY
        $maintenanceRecords = Maintenance::with('tricycle')
            ->latest('service_date')
            ->latest('id')
            ->get();

        // UPCOMING MAINTENANCE, REMINDERS, AND ONGOING SERVICES
        $upcomingMaintenance = Maintenance::with('tricycle')
            ->where(function ($query) {

                // Include scheduled maintenance.
                $query->where('status', 'scheduled')

                    // Include maintenance currently in progress.
                    ->orWhere('status', 'in_progress')

                    // Include upcoming and overdue service reminders.
                    ->orWhere(function ($reminderQuery) {
                        $reminderQuery
                            ->whereNotNull('next_service_date')
                            ->whereDate(
                                'next_service_date',
                                '<=',
                                today()->addDays(30)
                            );
                    });

            })
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
            ->orderBy('next_service_date')
            ->get();

        // SERVICE REMINDER COUNT
        $maintenanceCount = Maintenance::where(function ($query) {

            $query->where('status', 'scheduled')
                ->orWhere(function ($reminderQuery) {
                    $reminderQuery
                        ->whereNotNull('next_service_date')
                        ->whereDate(
                            'next_service_date',
                            '<=',
                            today()->addDays(30)
                        );
                });

        })->count();

        // TOTAL MAINTENANCE EXPENSES
        $maintenanceCostTotal = Maintenance::sum('service_cost');

        $maintenanceCostAsOfToday = Maintenance::whereDate(
            'service_date',
            '<=',
            today()
        )->sum('service_cost');

        // Drivers for report filters, including archived drivers.
        $reportDrivers = Driver::with('user')
            ->orderBy('id')
            ->get();

        // Tricycles for report filters.
        $reportTricycles = Tricycle::orderBy('unit_number')
            ->get();

        // ADMIN NOTIFICATIONS FEED
        $readAt = session('admin_notifications_read_at');
        $clearedAt = session('admin_notifications_cleared_at');
        $readKeys = session('admin_read_notification_keys', []);
        $clearedKeys = session('admin_cleared_notification_keys', []);

        $formatUnit = function ($tricycle) {
            $raw = $tricycle->unit_number ?? $tricycle->plate_number ?? 'N/A';
            return preg_match('/^unit\s+/i', $raw) ? $raw : "Unit {$raw}";
        };

        $rawAdminNotifications = collect();

        // 1. Unpaid assignments (actionable alert -> #collections)
        foreach ($paymentAssignments as $unpaid) {
            $unitLabel = $formatUnit($unpaid->tricycle);
            $driverName = $unpaid->driver?->user?->name ?? 'Driver';
            $balance = number_format((float) $unpaid->remaining_balance, 2);
            $timestamp = $unpaid->updated_at ?? $unpaid->created_at ?? now();

            $rawAdminNotifications->push([
                'key' => "unpaid_{$unpaid->id}",
                'category' => 'Unpaid Balance',
                'badge_class' => 'text-bg-danger',
                'title' => "Unpaid balance: ₱{$balance}",
                'message' => "{$driverName} ({$unitLabel}) has an unpaid balance of ₱{$balance}.",
                'target' => '#collections',
                'timestamp' => $timestamp,
            ]);
        }

        // 2. Overdue active assignments (actionable alert -> #assignments)
        foreach ($assignments->where('status', 'active') as $activeAssignment) {
            if ($activeAssignment->expected_return_date && Carbon::parse($activeAssignment->expected_return_date)->lt(today())) {
                $unitLabel = $formatUnit($activeAssignment->tricycle);
                $driverName = $activeAssignment->driver?->user?->name ?? 'Driver';
                $dueLabel = Carbon::parse($activeAssignment->expected_return_date)->format('j M Y');
                $timestamp = $activeAssignment->updated_at ?? $activeAssignment->created_at ?? now();

                $rawAdminNotifications->push([
                    'key' => "overdue_{$activeAssignment->id}",
                    'category' => 'Overdue Return',
                    'badge_class' => 'text-bg-warning',
                    'title' => "Overdue return: {$unitLabel}",
                    'message' => "{$driverName}'s assignment for {$unitLabel} was due on {$dueLabel}.",
                    'target' => '#assignments',
                    'timestamp' => $timestamp,
                ]);
            }
        }

        // 3. Ongoing / due maintenance (actionable alert -> #maintenance)
        foreach ($upcomingMaintenance->take(5) as $maint) {
            $unitLabel = $formatUnit($maint->tricycle);
            $statusLabel = $maint->status === 'in_progress' ? 'In progress' : 'Scheduled';
            $timestamp = $maint->updated_at ?? $maint->created_at ?? now();

            $rawAdminNotifications->push([
                'key' => "maint_{$maint->id}_{$maint->status}",
                'category' => 'Maintenance',
                'badge_class' => 'text-bg-warning',
                'title' => "{$statusLabel}: {$unitLabel}",
                'message' => ($maint->service_type ?? 'Maintenance service') . " for {$unitLabel}.",
                'target' => '#maintenance',
                'timestamp' => $timestamp,
            ]);
        }

        // 4. Recent recorded payments (last 5 -> #collections)
        foreach ($payments->where('status', 'recorded')->take(5) as $payment) {
            $unitLabel = $formatUnit($payment->assignment?->tricycle);
            $driverName = $payment->assignment?->driver?->user?->name ?? 'Driver';
            $amount = number_format((float) $payment->amount, 2);
            $timestamp = $payment->created_at ?? Carbon::parse($payment->payment_date);

            $rawAdminNotifications->push([
                'key' => "payment_{$payment->id}",
                'category' => 'Payment Recorded',
                'badge_class' => 'text-bg-success',
                'title' => "Payment received: ₱{$amount}",
                'message' => "{$driverName} paid ₱{$amount} for {$unitLabel}.",
                'target' => '#collections',
                'timestamp' => $timestamp,
            ]);
        }

        // 5. Recent assignments (last 5 -> #assignments)
        foreach ($assignments->take(5) as $recentAssignment) {
            $unitLabel = $formatUnit($recentAssignment->tricycle);
            $driverName = $recentAssignment->driver?->user?->name ?? 'Driver';
            $timestamp = $recentAssignment->created_at ?? Carbon::parse($recentAssignment->start_date);

            $rawAdminNotifications->push([
                'key' => "assignment_{$recentAssignment->id}",
                'category' => 'Assignment',
                'badge_class' => 'text-bg-primary',
                'title' => "{$unitLabel} assigned",
                'message' => "{$driverName} assigned to {$unitLabel}.",
                'target' => '#assignments',
                'timestamp' => $timestamp,
            ]);
        }

        $adminNotifications = $rawAdminNotifications
            ->reject(function ($item) use ($clearedKeys, $clearedAt) {
                if (in_array($item['key'], $clearedKeys)) {
                    return true;
                }
                return $clearedAt && Carbon::parse($item['timestamp'])->lte(Carbon::parse($clearedAt));
            })
            ->sortByDesc('timestamp')
            ->values()
            ->map(function ($item) use ($readKeys, $readAt) {
                $isRead = in_array($item['key'], $readKeys)
                    || ($readAt && Carbon::parse($item['timestamp'])->lte(Carbon::parse($readAt)));

                $item['is_unread'] = !$isRead;
                $item['time_ago'] = Carbon::parse($item['timestamp'])->diffForHumans();
                return $item;
            });

        $unreadAdminNotifications = $adminNotifications->where('is_unread', true)->count();

        return view('admin.index', compact(
            'drivers',
            'archivedDrivers',
            'regularDrivers',
            'substituteDrivers',
            'activeProfiles',
            'tricycles',
            'totalUnits',
            'availableUnits',
            'maintenanceUnits',
            'maintenanceTricycles',
            'assignedUnits',
            'activeDrivers',
            'availableTricycles',
            'paymentAssignments',
            'payments',
            'collectionsToday',
            'collectionsMonthly',
            'paymentCount',
            'dailyCollections',
            'maintenanceRecords',
            'upcomingMaintenance',
            'maintenanceCostAsOfToday',
            'maintenanceCount',
            'maintenanceCostTotal',
            'reportDrivers',
            'reportTricycles',
            'assignments',
            'adminNotifications',
            'unreadAdminNotifications'
        ));
    }

    public function show(Driver $driver)
    {
        $driver->load([
            'user',
            'assignments.tricycle'
        ]);

        return view('admin.drivers.show', compact('driver'));
    }

    public function update(Request $request, Driver $driver)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'unique:users,username,' . $driver->user_id,
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $driver->user_id,
            ],
            'contact_number' => ['required', 'string', 'max:20'],
            'driver_type' => ['required', 'in:regular,substitute'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('password') && !$request->filled('password_confirmation')) {
                $validator->errors()->add(
                    'password_confirmation',
                    'Please confirm the new password.'
                );
            }
        });

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('edit_driver_id', $driver->id);
        }

        $validated = $validator->validated();

        // Capture the old information before updating.
        $driver->load('user');

        $oldValues = [
            'name' => $driver->user->name,
            'username' => $driver->user->username,
            'email' => $driver->user->email,
            'contact_number' => $driver->contact_number,
            'driver_type' => $driver->driver_type,
        ];

        DB::transaction(function () use ($validated, $driver) {

            $driver->user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
            ]);

            if (!empty($validated['password'])) {
                $driver->user->update([
                    'password' => $validated['password'],
                ]);
            }

            $driver->update([
                'contact_number' => $validated['contact_number'],
                'driver_type' => $validated['driver_type'],
            ]);
        });

        // Record the successful update.
        app(ActivityLogger::class)->log(
            'Updated',
            'Updated the driver account for ' . $validated['name'] . '.',
            $driver,
            [
                'before' => $oldValues,
                'after' => [
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'],
                    'driver_type' => $validated['driver_type'],
                ],
                'password_changed' => !empty($validated['password']),
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Driver information updated successfully!');
    }

    public function toggleStatus(Driver $driver)
    {
        $user = $driver->user;

        if (!$user) {
            abort(404, 'Driver account not found.');
        }

        $oldStatus = $user->is_active ? 'Active' : 'Inactive';

        $user->update([
            'is_active' => !$user->is_active,
        ]);

        $newStatus = $user->is_active ? 'Active' : 'Inactive';

        // Record the status change.
        app(ActivityLogger::class)->log(
            $user->is_active ? 'Activated' : 'Deactivated',
            $newStatus . ' the driver account for ' . $user->name . '.',
            $driver,
            [
                'driver_name' => $user->name,
                'username' => $user->username,
                'previous_status' => $oldStatus,
                'new_status' => $newStatus,
            ]
        );

        return redirect()
            ->back()
            ->with(
                'success',
                $user->is_active
                    ? 'Driver account activated successfully!'
                    : 'Driver account deactivated successfully!'
            );
    }

    public function archive(Driver $driver)
    {
        if ($driver->assignments()->where('status', 'active')->exists()) {
            return redirect()->back()
                ->with('error', 'This driver cannot be archived because they have an active assignment.');
        }

        $driver->load('user');

        $driver->update([
            'archived_at' => now(),
        ]);

        app(ActivityLogger::class)->log(
            'Archived',
            'Archived driver account for ' . ($driver->user->name ?? 'Unknown Driver') . '.',
            $driver,
            [
                'driver_name' => $driver->user->name ?? 'Unknown Driver',
                'username' => $driver->user->username ?? null,
                'archived_at' => $driver->archived_at?->toDateTimeString(),
            ]
        );

        return redirect()->back()
            ->with('success', 'Driver archived successfully!');
    }

    public function restore(Driver $driver)
    {
        $driver->load('user');

        $driver->update([
            'archived_at' => null,
        ]);

        app(ActivityLogger::class)->log(
            'Restored',
            'Restored driver account for ' . ($driver->user->name ?? 'Unknown Driver') . '.',
            $driver,
            [
                'driver_name' => $driver->user->name ?? 'Unknown Driver',
                'username' => $driver->user->username ?? null,
                'restored_at' => now()->toDateTimeString(),
            ]
        );

        return redirect()->back()
            ->with('success', 'Driver restored successfully!');
    }

    public function markNotificationsRead(Request $request)
    {
        $readKeys = session('admin_read_notification_keys', []);

        if ($request->filled('key')) {
            $readKeys[] = $request->input('key');
        } else {
            $keys = $request->input('keys', []);
            $readKeys = array_merge($readKeys, is_array($keys) ? $keys : []);
            session(['admin_notifications_read_at' => now()->toDateTimeString()]);
        }

        session(['admin_read_notification_keys' => array_values(array_unique($readKeys))]);
        session()->save();

        return response()->json(['status' => 'ok']);
    }

    public function clearNotifications(Request $request)
    {
        $keys = $request->input('keys', []);
        $clearedKeys = array_merge(
            session('admin_cleared_notification_keys', []),
            is_array($keys) ? $keys : []
        );

        session([
            'admin_cleared_notification_keys' => array_values(array_unique($clearedKeys)),
            'admin_notifications_cleared_at' => now()->toDateTimeString(),
        ]);
        session()->save();

        return response()->json(['status' => 'ok']);
    }
}