<?php

namespace App\Auth;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use SensitiveParameter;

/**
 * Authenticator-app (TOTP) codes and their one-time recovery codes.
 *
 * Secrets and hashed recovery codes live on the user (encrypted at rest), in the same
 * columns and format Hackly 1.x used: an app set up before 2.0 keeps working.
 */
class AppAuthentication
{
    public const ISSUER = 'Hackly';

    public const RECOVERY_CODES = 8;

    /** Codes are accepted one period before and after the current one. */
    public const WINDOW = 1;

    public function __construct(private readonly Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function otpauthUrl(User $user, #[SensitiveParameter] string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(self::ISSUER, (string) $user->email, $secret);
    }

    public function qrCodeSvg(#[SensitiveParameter] string $url): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(192, 0), new SvgImageBackEnd));

        return trim(preg_replace('/^<\?xml.*?\?>/', '', $writer->writeString($url)) ?? '');
    }

    public function currentCode(#[SensitiveParameter] string $secret): string
    {
        return $this->google2fa->getCurrentOtp($secret);
    }

    /**
     * A code is accepted once: RFC 6238 asks that a successful verification also rejects
     * every earlier code, so the last accepted timestep is remembered per secret.
     */
    public function verify(#[SensitiveParameter] string $secret, #[SensitiveParameter] string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = 'hackly.totp.'.md5($secret);

        $check = function () use ($key, $secret, $code): bool {
            $timestamp = $this->google2fa->verifyKeyNewer($secret, $code, Cache::get($key), self::WINDOW);

            if ($timestamp === false) {
                return false;
            }

            if ($timestamp === true) {
                $timestamp = $this->google2fa->getTimestamp();
            }

            Cache::put($key, $timestamp, (self::WINDOW + 1) * 60);

            return true;
        };

        if (! (Cache::getStore() instanceof LockProvider)) {
            return $check();
        }

        return Cache::lock($key.'.lock', 10)->block(10, $check);
    }

    /**
     * @return list<string> the plain codes, shown once
     */
    public function generateRecoveryCodes(User $user): array
    {
        $codes = Collection::times(self::RECOVERY_CODES, fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)))->all();

        $user->forceFill([
            'app_authentication_recovery_codes' => array_map(fn (string $code): string => Hash::make($code), $codes),
        ])->save();

        return $codes;
    }

    /**
     * A recovery code works once: it is removed when it is used.
     */
    public function useRecoveryCode(User $user, #[SensitiveParameter] string $code): bool
    {
        $code = trim($code);

        if ($code === '') {
            return false;
        }

        return Cache::lock('hackly.recovery.'.$user->getKey(), 10)->block(10, fn (): bool => DB::transaction(function () use ($user, $code): bool {
            /** @var User|null $locked */
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                return false;
            }

            $remaining = [];
            $valid = false;

            foreach ($locked->app_authentication_recovery_codes ?? [] as $hash) {
                if (! $valid && Hash::check($code, $hash)) {
                    $valid = true;

                    continue;
                }

                $remaining[] = $hash;
            }

            if ($valid) {
                $locked->forceFill(['app_authentication_recovery_codes' => $remaining])->save();
                $user->setRawAttributes($locked->getAttributes(), true);
            }

            return $valid;
        }));
    }

    public function enable(User $user, #[SensitiveParameter] string $secret): void
    {
        $user->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
        ])->save();
    }
}
