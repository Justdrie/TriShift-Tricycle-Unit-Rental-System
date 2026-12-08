<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tricycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\Services\ActivityLogger;

class TricycleController extends Controller
{
    /**
     * Add a new tricycle.
     */
    
/**
 * Add a new tricycle.
 */
public function store(Request $request)
{
    $validated = $request->validate([
        'unit_number' => [
            'required',
            'string',
            'max:30',
            'unique:tricycles,unit_number',
        ],

        'plate_number' => [
            'required',
            'string',
            'max:30',
            'unique:tricycles,plate_number',
        ],

        'model' => [
            'required',
            'string',
            'max:80',
        ],

        'daily_rate' => [
            'required',
            'numeric',
            'min:0.01',
            'max:999999.99',
        ],

        'status' => [
            'required',
            Rule::in(['available', 'maintenance']),
        ],
    ]);

    $tricycle = Tricycle::create($validated);

    app(ActivityLogger::class)->log(
        'Created',
        'Added tricycle unit ' . $tricycle->unit_number . '.',
        $tricycle,
        [
            'unit_number' => $tricycle->unit_number,
            'plate_number' => $tricycle->plate_number,
            'model' => $tricycle->model,
            'daily_rate' => $tricycle->daily_rate,
            'status' => $tricycle->status,
        ]
    );

    return redirect()->back()->with(
        'success',
        'Tricycle unit added successfully!'
    );
}


    /**
     * Edit tricycle details.
     * Status cannot be changed manually.
     */
    
/**
 * Edit tricycle details.
 * Status cannot be changed manually.
 */
public function update(Request $request, Tricycle $tricycle)
{
    $validator = Validator::make(
        $request->all(),
        [
            'unit_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tricycles', 'unit_number')
                    ->ignore($tricycle->id),
            ],

            'plate_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tricycles', 'plate_number')
                    ->ignore($tricycle->id),
            ],

            'model' => [
                'required',
                'string',
                'max:80',
            ],

            'daily_rate' => [
                'required',
                'numeric',
                'min:0.01',
                'max:999999.99',
            ],
        ]
    );

    if ($validator->fails()) {
        return back()
            ->withErrors($validator)
            ->withInput()
            ->with('form_type', 'edit_tricycle')
            ->with('edit_tricycle_id', $tricycle->id);
    }

    $validated = $validator->validated();

    // Capture the previous details before updating.
    $oldValues = [
        'unit_number' => $tricycle->unit_number,
        'plate_number' => $tricycle->plate_number,
        'model' => $tricycle->model,
        'daily_rate' => $tricycle->daily_rate,
    ];

    // Update editable details only.
    // The existing tricycle status remains unchanged.
    $tricycle->update($validated);

    app(ActivityLogger::class)->log(
        'Updated',
        'Updated tricycle unit ' . $tricycle->unit_number . '.',
        $tricycle,
        [
            'before' => $oldValues,
            'after' => [
                'unit_number' => $tricycle->unit_number,
                'plate_number' => $tricycle->plate_number,
                'model' => $tricycle->model,
                'daily_rate' => $tricycle->daily_rate,
            ],
        ]
    );

    return redirect()->back()->with(
        'success',
        'Tricycle details updated successfully!'
    );
}


    
/**
 * Archive a tricycle.
 */
public function archive(Tricycle $tricycle)
{
    if ($tricycle->status === 'assigned') {
        return redirect()->back()->with(
            'error',
            'This tricycle is currently assigned and cannot be archived.'
        );
    }

    // Capture unit details before archiving.
    $unitDetails = [
        'unit_number' => $tricycle->unit_number,
        'plate_number' => $tricycle->plate_number,
        'model' => $tricycle->model,
        'daily_rate' => $tricycle->daily_rate,
        'status' => $tricycle->status,
    ];

    // Preserve the existing soft-delete behavior.
    $tricycle->delete();

    app(ActivityLogger::class)->log(
        'Archived',
        'Archived tricycle unit ' . $unitDetails['unit_number'] . '.',
        $tricycle,
        $unitDetails
    );

    return redirect()->back()->with(
        'success',
        'Tricycle unit archived successfully!'
    );
}

}