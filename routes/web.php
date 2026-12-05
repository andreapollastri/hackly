<?php

use App\Http\Controllers\Auth\ChallengeController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyChallengeController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\ComplianceReportController;
use App\Http\Controllers\FindingShareController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\ComplianceController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\FindingController;
use App\Http\Controllers\Web\GithubCredentialController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PenetrationTestController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\RepositoryController;
use App\Http\Controllers\Web\ScanController;
use App\Http\Controllers\Web\ScannerHealthController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\SsoProviderController;
use App\Http\Controllers\Web\TargetController;
use App\Http\Controllers\Web\TwoFactorController;
use App\Http\Controllers\Web\UpdatesController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/f/{hash}', FindingShareController::class)
    ->where('hash', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('findings.public');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    Route::get('/login/challenge', [ChallengeController::class, 'create'])->name('login.challenge');
    Route::post('/login/challenge', [ChallengeController::class, 'store'])->middleware('throttle:20,1')->name('login.challenge.store');
    Route::post('/login/challenge/email', [ChallengeController::class, 'email'])->middleware('throttle:6,1')->name('login.challenge.email');

    // The second step with a passkey or a security key of the same account.
    Route::middleware('throttle:two-factor')->group(function (): void {
        Route::get('/login/challenge/passkey/options', [PasskeyChallengeController::class, 'options'])->name('login.challenge.passkey.options');
        Route::post('/login/challenge/passkey', [PasskeyChallengeController::class, 'store'])->name('login.challenge.passkey');
    });
});

// Single sign-on through an OpenID Connect provider (also used by someone signed in, to confirm it is still them).
Route::middleware('throttle:30,1')->group(function (): void {
    Route::get('/auth/sso/{provider}', [SsoController::class, 'redirect'])->name('sso.redirect');
    Route::get('/auth/sso/{provider}/callback', [SsoController::class, 'callback'])->name('sso.callback');
});

// Where password managers find how to add and manage the passkeys of Hackly.
Route::get('/.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => route('profile'),
    'manage' => route('profile'),
]))->name('well-known.passkeys');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/search', SearchController::class)->name('search');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::delete('/notifications', [NotificationController::class, 'clear'])->name('notifications.clear');

    // Targets (DAST / attack surface)
    Route::get('/targets', [TargetController::class, 'index'])->name('targets.index');
    Route::post('/targets', [TargetController::class, 'store'])->name('targets.store');
    Route::get('/targets/{target}', [TargetController::class, 'show'])->name('targets.show');
    Route::patch('/targets/{target}', [TargetController::class, 'update'])->name('targets.update');
    Route::delete('/targets/{target}', [TargetController::class, 'destroy'])->name('targets.destroy');
    Route::post('/targets/{target}/verify', [TargetController::class, 'verify'])->middleware('throttle:20,1')->name('targets.verify');
    Route::post('/targets/{target}/token', [TargetController::class, 'regenerateToken'])->name('targets.token');
    Route::post('/targets/{target}/status', [TargetController::class, 'toggleStatus'])->name('targets.status');
    Route::put('/targets/{target}/repositories', [TargetController::class, 'syncRepositories'])->name('targets.repositories');
    Route::post('/targets/{target}/scans', [TargetController::class, 'scan'])->name('targets.scan');

    // Repositories (SAST / SCA / secrets)
    Route::get('/repositories', [RepositoryController::class, 'index'])->name('repositories.index');
    Route::post('/repositories', [RepositoryController::class, 'store'])->name('repositories.store');
    Route::get('/repositories/{repository}', [RepositoryController::class, 'show'])->name('repositories.show');
    Route::patch('/repositories/{repository}', [RepositoryController::class, 'update'])->name('repositories.update');
    Route::delete('/repositories/{repository}', [RepositoryController::class, 'destroy'])->name('repositories.destroy');
    Route::put('/repositories/{repository}/targets', [RepositoryController::class, 'syncTargets'])->name('repositories.targets');
    Route::post('/repositories/{repository}/scans', [RepositoryController::class, 'scan'])->name('repositories.scan');

    // Scans
    Route::get('/scans', [ScanController::class, 'index'])->name('scans.index');
    Route::get('/scans/{scan}', [ScanController::class, 'show'])->name('scans.show');
    Route::post('/scans/{scan}/cancel', [ScanController::class, 'cancel'])->name('scans.cancel');
    Route::post('/scans/{scan}/rerun', [ScanController::class, 'rerun'])->name('scans.rerun');
    Route::delete('/scans/{scan}', [ScanController::class, 'destroy'])->name('scans.destroy');
    Route::get('/scans/{scan}/report/{format}', [ScanController::class, 'report'])->whereIn('format', ['pdf', 'markdown'])->name('scans.report');
    Route::get('/repo-scans/{repoScan}', [ScanController::class, 'showRepo'])->name('repo-scans.show');
    Route::post('/repo-scans/{repoScan}/cancel', [ScanController::class, 'cancelRepo'])->name('repo-scans.cancel');
    Route::post('/repo-scans/{repoScan}/rerun', [ScanController::class, 'rerunRepo'])->name('repo-scans.rerun');
    Route::delete('/repo-scans/{repoScan}', [ScanController::class, 'destroyRepo'])->name('repo-scans.destroy');
    Route::get('/repo-scans/{repoScan}/report/{format}', [ScanController::class, 'reportRepo'])->whereIn('format', ['pdf', 'markdown'])->name('repo-scans.report');

    // Findings
    Route::get('/findings', [FindingController::class, 'index'])->name('findings.index');
    Route::get('/findings/export', [FindingController::class, 'export'])->name('findings.export');
    Route::post('/findings/triage', [FindingController::class, 'bulkTriage'])->name('findings.bulk-triage');
    Route::get('/findings/{finding}', [FindingController::class, 'show'])->name('findings.show');
    Route::post('/findings/{finding}/triage', [FindingController::class, 'triage'])->name('findings.triage');
    Route::post('/findings/{finding}/share', [FindingController::class, 'share'])->name('findings.share');
    Route::delete('/findings/{finding}/share', [FindingController::class, 'unshare'])->name('findings.unshare');

    // Penetration tests
    Route::get('/penetration-tests', [PenetrationTestController::class, 'index'])->name('pentests.index');
    Route::get('/penetration-tests/create', [PenetrationTestController::class, 'create'])->name('pentests.create');
    Route::post('/penetration-tests', [PenetrationTestController::class, 'store'])->name('pentests.store');
    Route::get('/penetration-tests/{pentest}', [PenetrationTestController::class, 'show'])->name('pentests.show');
    Route::get('/penetration-tests/{pentest}/edit', [PenetrationTestController::class, 'edit'])->name('pentests.edit');
    Route::put('/penetration-tests/{pentest}', [PenetrationTestController::class, 'update'])->name('pentests.update');
    Route::delete('/penetration-tests/{pentest}', [PenetrationTestController::class, 'destroy'])->name('pentests.destroy');
    Route::post('/penetration-tests/{pentest}/authorization', [PenetrationTestController::class, 'issue'])->name('pentests.authorization');
    Route::post('/penetration-tests/{pentest}/authorization/check', [PenetrationTestController::class, 'check'])->middleware('throttle:20,1')->name('pentests.authorization.check');
    Route::post('/penetration-tests/{pentest}/run', [PenetrationTestController::class, 'run'])->name('pentests.run');

    // Compliance
    Route::get('/compliance', ComplianceController::class)->name('compliance');
    Route::get('/compliance-reports/posture/{format}', [ComplianceReportController::class, 'posture'])->name('compliance.posture');
    Route::get('/compliance-reports/{framework}/{format}', [ComplianceReportController::class, 'framework'])->name('compliance.report');

    // Settings
    Route::get('/github-tokens', [GithubCredentialController::class, 'index'])->name('github-tokens.index');
    Route::post('/github-tokens', [GithubCredentialController::class, 'store'])->name('github-tokens.store');
    Route::patch('/github-tokens/{credential}', [GithubCredentialController::class, 'update'])->name('github-tokens.update');
    Route::delete('/github-tokens/{credential}', [GithubCredentialController::class, 'destroy'])->name('github-tokens.destroy');
    Route::post('/github-tokens/{credential}/validate', [GithubCredentialController::class, 'validateToken'])->name('github-tokens.validate');

    Route::get('/scanner-health', [ScannerHealthController::class, 'index'])->name('scanner-health');
    Route::post('/scanner-health/recheck', [ScannerHealthController::class, 'recheck'])->name('scanner-health.recheck');

    Route::get('/updates', [UpdatesController::class, 'index'])->name('updates');
    Route::get('/updates/status', [UpdatesController::class, 'status'])->name('updates.status');
    Route::post('/updates/check', [UpdatesController::class, 'check'])->name('updates.check');
    Route::post('/updates/apply', [UpdatesController::class, 'apply'])->name('updates.apply');
    Route::put('/updates/channel', [UpdatesController::class, 'channel'])->name('updates.channel');
    Route::put('/updates/automatic', [UpdatesController::class, 'automatic'])->name('updates.automatic');

    // Single sign-on: the OpenID Connect providers people can sign in with.
    Route::get('/settings/sso', [SsoProviderController::class, 'index'])->middleware('password.confirm')->name('sso.providers.index');
    Route::put('/settings/sso/only', [SsoProviderController::class, 'only'])->middleware('password.confirm')->name('sso.providers.only');
    Route::post('/settings/sso', [SsoProviderController::class, 'store'])->middleware('password.confirm')->name('sso.providers.store');
    Route::post('/settings/sso/{slug}/test', [SsoProviderController::class, 'test'])->middleware('throttle:12,1')->name('sso.providers.test');
    Route::put('/settings/sso/{provider}', [SsoProviderController::class, 'update'])->middleware('password.confirm')->name('sso.providers.update');
    Route::delete('/settings/sso/{provider}', [SsoProviderController::class, 'destroy'])->middleware('password.confirm')->name('sso.providers.destroy');

    // Who signed in, who tried, and who changed what.
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/audit-log/export', [AuditLogController::class, 'export'])->middleware('throttle:12,1')->name('audit.export');

    // "Confirm it is you" before a sensitive change.
    Route::get('/confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.confirm.store');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Profile, two-factor authentication, API tokens
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/tokens', [ProfileController::class, 'storeToken'])->name('profile.tokens.store');
    Route::delete('/profile/tokens/{token}', [ProfileController::class, 'destroyToken'])->whereNumber('token')->name('profile.tokens.destroy');

    Route::post('/profile/two-factor/app', [TwoFactorController::class, 'startApp'])->name('two-factor.app.start');
    Route::post('/profile/two-factor/app/confirm', [TwoFactorController::class, 'confirmApp'])->middleware('throttle:20,1')->name('two-factor.app.confirm');
    Route::delete('/profile/two-factor/app/setup', [TwoFactorController::class, 'cancelApp'])->name('two-factor.app.cancel');
    Route::delete('/profile/two-factor/app', [TwoFactorController::class, 'disableApp'])->name('two-factor.app.disable');
    Route::delete('/profile/sign-ins/{identity}', [ProfileController::class, 'destroyIdentity'])->name('profile.identities.destroy');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateCodes'])->name('two-factor.recovery-codes');
    Route::post('/profile/two-factor/email/send', [TwoFactorController::class, 'sendEmailCode'])->middleware('throttle:6,1')->name('two-factor.email.send');
    Route::post('/profile/two-factor/email', [TwoFactorController::class, 'enableEmail'])->middleware('throttle:20,1')->name('two-factor.email.enable');
    Route::delete('/profile/two-factor/email', [TwoFactorController::class, 'disableEmail'])->name('two-factor.email.disable');
});
