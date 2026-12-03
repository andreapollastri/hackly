<?php

namespace App\Http\Middleware;

use App\Enums\FindingSeverity;
use App\Enums\ScanStatus;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Scan;
use App\Support\ScannerHealth;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => 'Hackly',
                'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: 'dev',
                'repository' => 'https://github.com/andreapollastri/hackly',
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'two_factor' => $user->hasTwoFactor(),
                ] : null,
            ],
            'nav' => fn (): ?array => $user ? [
                'unverified_targets' => Asset::query()->whereNull('verified_at')->count(),
                'running_scans' => Scan::query()->whereIn('status', ScanStatus::active())->count()
                    + RepoScan::query()->whereIn('status', ScanStatus::active())->count(),
                'open_high' => Finding::query()->issues()->open()->where('severity', FindingSeverity::High)->count(),
                'missing_scanners' => ScannerHealth::missingCount(),
                'unread_notifications' => $user->unreadNotifications()->count(),
            ] : null,
        ];
    }
}
