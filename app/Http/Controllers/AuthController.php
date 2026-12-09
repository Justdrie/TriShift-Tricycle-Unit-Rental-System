<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    
public function login(Request $request)
{
    $credentials = $request->validate([
        'username' => ['required', 'string'],
        'password' => ['required', 'string'],
    ]);

    $credentials['is_active'] = true;

    // Verify the credentials first.
    if (!Auth::validate($credentials)) {
        throw ValidationException::withMessages([
            'username' => 'Invalid username or password, or your account is inactive.',
        ]);
    }

    $user = User::where('username', $credentials['username'])
        ->where('is_active', true)
        ->firstOrFail();

    // Lock the user record to prevent simultaneous logins.
    $loginAllowed = DB::transaction(function () use ($user) {
        $lockedUser = User::whereKey($user->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedUser->active_session_id !== null) {
            $sessionIsActive = DB::table('sessions')
                ->where('id', $lockedUser->active_session_id)
                ->where(
                    'last_activity',
                    '>=',
                    now()->subMinutes(config('session.lifetime'))->timestamp
                )
                ->exists();

            if ($sessionIsActive) {
                return false;
            }

            // Previous session expired or no longer exists.
            $lockedUser->update([
                'active_session_id' => null,
            ]);
        }

        // IMPORTANT:
        // Auth::login() regenerates the session ID.
        // Save the ID only AFTER calling it.
        Auth::login($lockedUser);

        $lockedUser->update([
            'active_session_id' => request()->session()->getId(),
        ]);

        return true;
    });

    if (!$loginAllowed) {
        throw ValidationException::withMessages([
            'username' => 'This account is already logged in on another browser. Please sign out from that session first.',
        ]);
    }

    if ($user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($user->role === 'driver') {
        return redirect()->route('user.dashboard');
    }

    // Invalid role cleanup.
    Auth::logout();

    DB::transaction(function () use ($user, $request) {
        $lockedUser = User::whereKey($user->id)
            ->lockForUpdate()
            ->first();

        if (
            $lockedUser &&
            $lockedUser->active_session_id === $request->session()->getId()
        ) {
            $lockedUser->update([
                'active_session_id' => null,
            ]);
        }
    });

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()
        ->route('user.sign-in')
        ->withErrors([
            'username' => 'Your account has an invalid role. Please contact the administrator.',
        ]);
}


    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            DB::transaction(function () use ($user, $request) {
                $lockedUser = User::whereKey($user->id)
                    ->lockForUpdate()
                    ->first();

                // Only clear the session belonging to this browser.
                if (
                    $lockedUser &&
                    $lockedUser->active_session_id === $request->session()->getId()
                ) {
                    $lockedUser->update([
                        'active_session_id' => null,
                    ]);
                }
            });
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('user.sign-in');
    }
}