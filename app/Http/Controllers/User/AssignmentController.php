<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Driver;
use Illuminate\Support\Facades\Auth;

class AssignmentController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $driverId = $user->driver?->id
            ?? Driver::where('user_id', $user->id)->value('id')
            ?? $user->id;

        $assignments = Assignment::with('tricycle')
            ->where('driver_id', $driverId)
            ->latest('start_date')
            ->get();

        return view('user.Assignment', compact('assignments'));
    }
}