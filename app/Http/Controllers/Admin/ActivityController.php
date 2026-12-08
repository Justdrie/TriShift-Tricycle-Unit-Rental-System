<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    /**
     * Retrieve administrative activity logs with filters.
     */
    public function index(Request $request)
    {
        try {
            $validated = $request->validate([
                'start_date' => [
                    'nullable',
                    'date',
                ],
                'end_date' => [
                    'nullable',
                    'date',
                    'after_or_equal:start_date',
                ],
                'user_id' => [
                    'nullable',
                    'integer',
                    'exists:users,id',
                ],
                'action' => [
                    'nullable',
                    'string',
                    'max:50',
                ],
                'page' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],
            ]);

            $logs = ActivityLog::with([
                'user:id,name,username',
            ])
                ->when(
                    !empty($validated['start_date']),
                    fn ($query) => $query->whereDate(
                        'created_at',
                        '>=',
                        $validated['start_date']
                    )
                )
                ->when(
                    !empty($validated['end_date']),
                    fn ($query) => $query->whereDate(
                        'created_at',
                        '<=',
                        $validated['end_date']
                    )
                )
                ->when(
                    !empty($validated['user_id']),
                    fn ($query) => $query->where(
                        'user_id',
                        $validated['user_id']
                    )
                )
                ->when(
                    !empty($validated['action']),
                    fn ($query) => $query->where(
                        'action',
                        $validated['action']
                    )
                )
                ->latest()
                ->paginate(50)
                ->withQueryString();

            // Retrieve administrator accounts for the Account filter.
            $administrators = User::where('role', 'admin')
                ->orderBy('name')
                ->get([
                    'id',
                    'name',
                    'username',
                ]);

            // Retrieve available action types for the Action filter.
            $actions = ActivityLog::query()
                ->whereNotNull('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action');

            return response()->json([
                'success' => true,
                'message' => 'Activity history retrieved successfully.',

                'data' => $logs,

                'filters' => [
                    'administrators' => $administrators,
                    'actions' => $actions,
                ],
            ]);

        } catch (ValidationException $exception) {
            throw $exception;

        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve activity history. Please try again.',
            ], 500);
        }
    }
}