<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user()->load('driver');

        return view('user.Profile', compact('user'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'fullName' => ['required', 'string', 'max:100'],
            'contact' => ['required', 'string', 'regex:/^[+0-9\s\-]{7,20}$/'],
        ]);

        $user = Auth::user();
        $user->update([
            'name' => $validated['fullName'],
        ]);

        if ($user->driver) {
            $user->driver->update([
                'contact_number' => $validated['contact'],
            ]);
        } else {
            $user->driver()->create([
                'contact_number' => $validated['contact'],
                'driver_type' => 'regular',
            ]);
        }

        return redirect()
            ->route('user.profile')
            ->with('status', 'Your profile information has been updated.');
    }
}