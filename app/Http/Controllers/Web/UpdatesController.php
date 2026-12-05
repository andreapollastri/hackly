<?php

namespace App\Http\Controllers\Web;

use App\Audit\Audit;
use App\Http\Controllers\Controller;
use App\Updates\UpdateFailed;
use App\Updates\Updater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Updates: the installed release, the channel, the nightly update, and an
 * update now. The scheduler runs what is asked here (app:update pending).
 * Hackly has no roles: every user who can sign in is an administrator.
 */
class UpdatesController extends Controller
{
    public function index(Updater $updater): Response
    {
        return Inertia::render('settings/updates', $this->payload($updater));
    }

    /**
     * Polled while an update runs. During maintenance the request gets a 503, which the page expects.
     */
    public function status(Updater $updater): JsonResponse
    {
        return response()->json([
            'busy' => $this->busy($updater),
            'running' => $updater->running(),
            'message' => $updater->state()['message'] ?? null,
            'version' => $updater->version(),
        ]);
    }

    public function check(Updater $updater): RedirectResponse
    {
        abort_unless($updater->managed(), 404);

        try {
            $updater->check();
        } catch (UpdateFailed $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Check failed', 'body' => $e->getMessage()]);

            return back();
        }

        $available = $updater->available();
        Inertia::flash('toast', ['type' => 'success', 'title' => $available ? "{$available} is available." : 'Hackly is on the newest build of its channel.']);

        return back();
    }

    public function apply(Request $request, Updater $updater): RedirectResponse
    {
        abort_unless($updater->managed(), 404);

        if ($this->busy($updater)) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'An update is already under way.']);

            return back();
        }

        $updater->request($request->boolean('force'), $request->user()?->email);
        Audit::action('updates.requested', null, ['force' => $request->boolean('force')]);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'The update starts within a minute.']);

        return back();
    }

    public function channel(Request $request, Updater $updater): RedirectResponse
    {
        abort_unless($updater->managed(), 404);
        $data = $request->validate(['channel' => ['required', Rule::in(['stable', 'beta'])]]);

        $updater->setChannel($data['channel']);
        Audit::action('updates.channel-changed', null, ['channel' => $updater->channel()]);
        Inertia::flash('toast', ['type' => 'success', 'title' => $data['channel'] === 'beta' ? 'Hackly now follows the main branch.' : 'Hackly now follows the release tags.']);

        return back();
    }

    public function automatic(Request $request, Updater $updater): RedirectResponse
    {
        abort_unless($updater->managed(), 404);
        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        $updater->setAutomatic((bool) $data['enabled']);
        Audit::action('updates.automatic-changed', null, ['automatic' => $updater->automatic()]);
        Inertia::flash('toast', ['type' => 'success', 'title' => $updater->automatic() ? 'Automatic updates are on.' : 'Automatic updates are off.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Updater $updater): array
    {
        $state = $updater->state();
        $channel = $updater->channel();
        $installed = $state['current'] ?? $updater->installed();
        $newest = $channel === 'beta' ? ($state['main'] ?? null) : ($state['latest'] ?? null);

        return [
            'enabled' => (bool) config('updates.enabled'),
            'managed' => $updater->managed(),
            'schedulerRunning' => $updater->schedulerRunning(),
            'busy' => $this->busy($updater),
            'running' => $updater->running(),
            'version' => $updater->version(),
            'installed' => $installed,
            'installedUrl' => $updater->releaseUrl($installed),
            'newest' => $newest,
            'newestUrl' => $newest ? $updater->releaseUrl($newest) : null,
            'available' => $updater->available(),
            'waiting' => $updater->waiting(),
            'channel' => $channel,
            'automatic' => $updater->automatic(),
            'time' => (string) config('updates.time'),
            'checkedAt' => $state['checked_at'] ?? null,
            'last' => isset($state['status']) && $state['status'] !== 'running' ? [
                'status' => $state['status'],
                'message' => $state['message'] ?? null,
                'finishedAt' => $state['finished_at'] ?? null,
                'automatic' => (bool) ($state['triggered_automatically'] ?? false),
                'log' => array_values((array) ($state['log'] ?? [])),
            ] : null,
            'message' => $state['message'] ?? null,
        ];
    }

    private function busy(Updater $updater): bool
    {
        return $updater->running() || $updater->requested();
    }
}
