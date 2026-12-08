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
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'unit_number' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('tricycles', 'unit_number')->whereNull('deleted_at'),
                ],

                'plate_number' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('tricycles', 'plate_number')->whereNull('deleted_at'),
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
            ]
        );

        $baseUrl = strtok(url()->previous(), '#');

        if ($validator->fails()) {
            return redirect()
                ->to($baseUrl . '#tricycles')
                ->withErrors($validator)
                ->withInput()
                ->with('form_type', 'add_tricycle')
                ->with('active_admin_page', 'tricycles');
        }

        $validated = $validator->validated();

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

        return redirect()
            ->to($baseUrl . '#tricycles')
            ->with('success', 'Tricycle unit added successfully!')
            ->with('active_admin_page', 'tricycles');
    }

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
                        ->ignore($tricycle->id)
                        ->whereNull('deleted_at'),
                ],

                'plate_number' => [
                    'required',
                    'string',
                    'max:30',
                    Rule::unique('tricycles', 'plate_number')
                        ->ignore($tricycle->id)
                        ->whereNull('deleted_at'),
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

        $baseUrl = strtok(url()->previous(), '#');

        if ($validator->fails()) {
            return redirect()
                ->to($baseUrl . '#tricycles')
                ->withErrors($validator)
                ->withInput()
                ->with('form_type', 'edit_tricycle')
                ->with('edit_tricycle_id', $tricycle->id)
                ->with('active_admin_page', 'tricycles');
        }

        $validated = $validator->validated();

        $oldValues = [
            'unit_number' => $tricycle->unit_number,
            'plate_number' => $tricycle->plate_number,
            'model' => $tricycle->model,
            'daily_rate' => $tricycle->daily_rate,
        ];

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

        return redirect()
            ->to($baseUrl . '#tricycles')
            ->with('success', 'Tricycle details updated successfully!')
            ->with('active_admin_page', 'tricycles');
    }

    /**
     * Archive a tricycle.
     */
    public function archive(Tricycle $tricycle)
    {
        $baseUrl = strtok(url()->previous(), '#');

        if ($tricycle->status === 'assigned') {
            return redirect()
                ->to($baseUrl . '#tricycles')
                ->with('error', 'This tricycle is currently assigned and cannot be archived.')
                ->with('active_admin_page', 'tricycles');
        }

        $unitDetails = [
            'unit_number' => $tricycle->unit_number,
            'plate_number' => $tricycle->plate_number,
            'model' => $tricycle->model,
            'daily_rate' => $tricycle->daily_rate,
            'status' => $tricycle->status,
        ];

        $tricycle->delete();

        app(ActivityLogger::class)->log(
            'Archived',
            'Archived tricycle unit ' . $unitDetails['unit_number'] . '.',
            $tricycle,
            $unitDetails
        );

        return redirect()
            ->to($baseUrl . '#tricycles')
            ->with('success', 'Tricycle unit archived successfully!')
            ->with('active_admin_page', 'tricycles');
    }
}