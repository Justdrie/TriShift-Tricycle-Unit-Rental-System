<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $driverId = $user->driver->id ?? $user->id;

        // Fetch driver's assignments and build "Tricycle assigned" items
        $assignmentItems = Assignment::with('tricycle')
            ->where('driver_id', $driverId)
            ->latest('created_at')
            ->get()
            ->map(function ($assignment) {
                $unit = $assignment->tricycle->unit_number
                    ?? $assignment->tricycle->plate_number
                    ?? 'N/A';
                $dateLabel = Carbon::parse($assignment->start_date)->format('j F Y');
                $timestamp = $assignment->created_at ?? Carbon::parse($assignment->start_date);

                return [
                    'type' => 'assignments',
                    'title' => 'Tricycle assigned',
                    'summary' => "You have been assigned to unit {$unit}.",
                    'message' => "You have been assigned to unit {$unit} from 6:00 AM to 6:00 PM on {$dateLabel}.",
                    'timestamp' => $timestamp,
                    'is_unread' => $timestamp->greaterThanOrEqualTo(now()->subDay()),
                ];
            });

        // Fetch driver's recorded payments and build "Payment recorded" items
        $paymentItems = Payment::with('assignment.tricycle')
            ->where('status', 'recorded')
            ->whereHas('assignment', fn ($q) => $q->where('driver_id', $driverId))
            ->latest('created_at')
            ->get()
            ->map(function ($payment) {
                $unit = $payment->assignment?->tricycle?->unit_number
                    ?? $payment->assignment?->tricycle?->plate_number
                    ?? 'N/A';
                $amount = number_format((float) $payment->amount, 2);
                $dateLabel = Carbon::parse($payment->payment_date)->format('j F Y');
                $timestamp = $payment->created_at ?? Carbon::parse($payment->payment_date);

                return [
                    'type' => 'wallet',
                    'title' => 'Payment recorded',
                    'summary' => 'Your rental payment was recorded. Thank you.',
                    'message' => "A rental payment of ₱{$amount} has been recorded for unit {$unit} on {$dateLabel}.",
                    'timestamp' => $timestamp,
                    'is_unread' => $timestamp->greaterThanOrEqualTo(now()->subDay()),
                ];
            });

        // Merge, sort newest first, and group by day ("Today", "Yesterday", or full date)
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
}