<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public static function unreadCountFor($user): int
    {
        if (!$user) {
            return 0;
        }

        $driverId = $user->driver->id ?? $user->id;
        $readAt = session('notifications_read_at');
        $readKeys = session('read_notification_keys', []);
        $cutoff = $readAt ? Carbon::parse($readAt)->max(now()->subDay()) : now()->subDay();

        $unreadAssignments = Assignment::where('driver_id', $driverId)
            ->get()
            ->filter(function ($assignment) use ($cutoff, $readKeys) {
                $timestamp = $assignment->created_at ?? Carbon::parse($assignment->start_date);
                return $timestamp->greaterThan($cutoff) && !in_array("assignment_{$assignment->id}", $readKeys);
            })
            ->count();

        $unreadPayments = Payment::where('status', 'recorded')
            ->whereHas('assignment', fn ($q) => $q->where('driver_id', $driverId))
            ->get()
            ->filter(function ($payment) use ($cutoff, $readKeys) {
                $timestamp = $payment->created_at ?? Carbon::parse($payment->payment_date);
                return $timestamp->greaterThan($cutoff) && !in_array("payment_{$payment->id}", $readKeys);
            })
            ->count();

        return $unreadAssignments + $unreadPayments;
    }

    public function index()
    {
        $user = Auth::user();
        $driverId = $user->driver->id ?? $user->id;
        $readAt = session('notifications_read_at');
        $readKeys = session('read_notification_keys', []);
        $cutoff = $readAt ? Carbon::parse($readAt)->max(now()->subDay()) : now()->subDay();

        $assignmentItems = Assignment::with('tricycle')
            ->where('driver_id', $driverId)
            ->latest('created_at')
            ->get()
            ->map(function ($assignment) use ($cutoff, $readKeys) {
                $unit = $assignment->tricycle->unit_number
                    ?? $assignment->tricycle->plate_number
                    ?? 'N/A';
                $dateLabel = Carbon::parse($assignment->start_date)->format('j F Y');
                $timestamp = $assignment->created_at ?? Carbon::parse($assignment->start_date);
                $key = "assignment_{$assignment->id}";

                return [
                    'key' => $key,
                    'type' => 'assignments',
                    'title' => 'Tricycle assigned',
                    'summary' => "You have been assigned to unit {$unit}.",
                    'message' => "You have been assigned to unit {$unit} from 6:00 AM to 6:00 PM on {$dateLabel}.",
                    'timestamp' => $timestamp,
                    'is_unread' => $timestamp->greaterThan($cutoff) && !in_array($key, $readKeys),
                ];
            });

        $paymentItems = Payment::with('assignment.tricycle')
            ->where('status', 'recorded')
            ->whereHas('assignment', fn ($q) => $q->where('driver_id', $driverId))
            ->latest('created_at')
            ->get()
            ->map(function ($payment) use ($cutoff, $readKeys) {
                $unit = $payment->assignment?->tricycle?->unit_number
                    ?? $payment->assignment?->tricycle?->plate_number
                    ?? 'N/A';
                $amount = number_format((float) $payment->amount, 2);
                $dateLabel = Carbon::parse($payment->payment_date)->format('j F Y');
                $timestamp = $payment->created_at ?? Carbon::parse($payment->payment_date);
                $key = "payment_{$payment->id}";

                return [
                    'key' => $key,
                    'type' => 'wallet',
                    'title' => 'Payment recorded',
                    'summary' => 'Your rental payment was recorded. Thank you.',
                    'message' => "A rental payment of ₱{$amount} has been recorded for unit {$unit} on {$dateLabel}.",
                    'timestamp' => $timestamp,
                    'is_unread' => $timestamp->greaterThan($cutoff) && !in_array($key, $readKeys),
                ];
            });

        $groupedNotifications = $assignmentItems
            ->concat($paymentItems)
            ->sortByDesc('timestamp')
            ->values()
            ->groupBy(function ($item) {
                $date = $item['timestamp'];
                if ($date->isToday()) {
                    return 'Today';
                }
                if ($date->isYesterday()) {
                    return 'Yesterday';
                }
                return $date->format('j F Y');
            });

        return view('user.Notification', compact('groupedNotifications'));
    }

    public function markRead(Request $request)
    {
        $user = Auth::user();
        $driverId = $user->driver->id ?? $user->id;
        $readKeys = session('read_notification_keys', []);

        if ($request->filled('key')) {
            $readKeys[] = $request->input('key');
        } else {
            $assignmentKeys = Assignment::where('driver_id', $driverId)
                ->pluck('id')
                ->map(fn ($id) => "assignment_{$id}")
                ->all();

            $paymentKeys = Payment::where('status', 'recorded')
                ->whereHas('assignment', fn ($q) => $q->where('driver_id', $driverId))
                ->pluck('id')
                ->map(fn ($id) => "payment_{$id}")
                ->all();

            $readKeys = array_merge($readKeys, $assignmentKeys, $paymentKeys);
            session(['notifications_read_at' => now()->toDateTimeString()]);
        }

        session(['read_notification_keys' => array_values(array_unique($readKeys))]);
        session()->save();

        return response()->json([
            'status' => 'ok',
            'unread_count' => self::unreadCountFor($user),
        ]);
    }
}