<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    /**
     * Record an administrative activity.
     *
     * Returns true when saved, false when logging fails.
     * A logging failure is reported but does not crash the main action.
     */
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = []
    ): bool {
        try {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject
                    ? get_class($subject)
                    : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
            ]);

            return true;

        } catch (Throwable $exception) {
            Log::error('Activity log could not be saved.', [
                'action' => $action,
                'description' => $description,
                'subject_type' => $subject
                    ? get_class($subject)
                    : null,
                'subject_id' => $subject?->getKey(),
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
