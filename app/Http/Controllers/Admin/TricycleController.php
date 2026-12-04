<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tricycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TricycleController extends Controller
{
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

        Tricycle::create($validated);

        return redirect()->back()->with(
            'success',
            'Tricycle unit added successfully!'
        );
    }

    public function update(Request $request, Tricycle $tricycle)
{
    $validated = $request->validate([
        'unit_number' => [
            'required',
            'string',
            'max:30',
            Rule::unique('tricycles', 'unit_number')->ignore($tricycle->id),
        ],

        'plate_number' => [
            'required',
            'string',
            'max:30',
            Rule::unique('tricycles', 'plate_number')->ignore($tricycle->id),
        ],

        'model' => ['required', 'string', 'max:80'],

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

    // Do not allow an assigned unit to be changed manually.
    if ($tricycle->status === 'assigned' && $validated['status'] !== 'assigned') {
        return back()->withErrors([
            'status' => 'This unit is assigned. Complete or end its assignment before changing its status.',
        ]);
    }

    $tricycle->update($validated);

    return redirect()->back()->with(
        'success',
        'Tricycle unit updated successfully!'
    );

    
}


public function archive(Tricycle $tricycle)
{
    if ($tricycle->status === 'assigned') {
        return redirect()->back()->with(
            'error',
            'This tricycle is currently assigned and cannot be archived.'
        );
    }

    $tricycle->delete();

    return redirect()->back()->with(
        'success',
        'Tricycle unit archived successfully!'
    );
}
}