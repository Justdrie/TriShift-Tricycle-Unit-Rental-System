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

    DB::transaction(function () use ($validated) {

        // Create the driver's login account
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'driver',
            'is_active' => true,
        ]);

        // Create the driver's profile
        Driver::create([
            'user_id' => $user->id,
            'contact_number' => $validated['contact_number'],
            'driver_type' => $validated['driver_type'],
        ]);
    });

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

// Completed assignments that still have unpaid balances.
$paymentAssignments = Assignment::with([
    'driver.user',
    'tricycle',
])
    ->withSum([
        'payments as recorded_payments_total' => function ($query) {
            $query->where('status', 'recorded');
        }
    ], 'amount')
    ->where('status', 'completed')
    ->whereNotNull('actual_return_date')
    ->latest()
    ->get()
    ->map(function ($assignment) {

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

$collectionsToday = Payment::where('status', 'recorded')
    ->whereDate('payment_date', today())
    ->sum('amount');

$paymentCount = Payment::where('status', 'recorded')->count();

// Daily collection summaries
$dailyCollections = Payment::select(
        'payment_date',
        DB::raw('COUNT(*) as payment_count'),
        DB::raw('SUM(amount) as total_amount')
    )
    ->where('status', 'recorded')
    ->groupBy('payment_date')
    ->orderByDesc('payment_date')
    ->get();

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
        'paymentCount',
        'dailyCollections',
        'assignments'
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

    $user->update([
        'is_active' => !$user->is_active,
    ]);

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

    $driver->update([
        'archived_at' => now(),
    ]);

    return redirect()->back()
        ->with('success', 'Driver archived successfully!');
}

public function restore(Driver $driver)
{
    $driver->update([
        'archived_at' => null,
    ]);

    return redirect()->back()
        ->with('success', 'Driver restored successfully!');
}


}
