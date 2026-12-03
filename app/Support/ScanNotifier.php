<?php

namespace App\Support;

use App\Enums\ScanStatus;
use App\Models\RepoScan;
use App\Models\Scan;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sends an in-app (database) notification to whoever started a scan once it finishes.
 */
class ScanNotifier
{
    public static function finished(Scan|RepoScan $scan): void
    {
        try {
            $user = $scan->requester()->first();

            if (! $user || ! Schema::hasTable('notifications')) {
                return;
            }

            $summary = $scan->findingsSeveritySummary();
            $subject = $scan->subjectName();
            $url = $scan instanceof RepoScan
                ? route('repo-scans.show', $scan)
                : route('scans.show', $scan);

            if ($scan->status === ScanStatus::Completed) {
                $notification = new AppNotification(
                    title: "Scan of {$subject} completed",
                    body: sprintf('%d high · %d medium · %d low', $summary['high'], $summary['medium'], $summary['low']),
                    tone: $summary['high'] > 0 ? 'danger' : 'success',
                    url: $url,
                    action: 'View results',
                );
            } else {
                $notification = new AppNotification(
                    title: "Scan of {$subject} failed",
                    body: $scan->error_message ?: 'All tasks failed. Open the scan to see each task error.',
                    tone: 'danger',
                    url: $url,
                    action: 'View scan',
                );
            }

            $user->notify($notification);
        } catch (Throwable $e) {
            Log::warning('hackly.scan.notify_failed', ['scan_id' => $scan->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
