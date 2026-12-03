<?php

namespace App\Actions;

use App\Domain\RepoScanning\Services\GithubClient;
use App\Models\GithubCredential;
use SensitiveParameter;
use Throwable;

/**
 * Stores a GitHub token (encrypted with APP_KEY) and checks it against GitHub right away.
 */
class SaveGithubCredential
{
    public function __construct(private readonly GithubClient $github) {}

    public function create(string $name, #[SensitiveParameter] string $token, ?string $userId = null): GithubCredential
    {
        $credential = GithubCredential::query()->create([
            'name' => $name,
            'token' => $token,
            'token_hint' => GithubCredential::hintFromToken($token),
            'validation_status' => 'unknown',
            'created_by' => $userId,
        ]);

        $this->validate($credential);

        return $credential;
    }

    public function update(GithubCredential $credential, ?string $name, #[SensitiveParameter] ?string $token): GithubCredential
    {
        if (filled($name)) {
            $credential->name = $name;
        }

        if (filled($token)) {
            $credential->token = $token;
            $credential->token_hint = GithubCredential::hintFromToken($token);
            $credential->validation_status = 'unknown';
        }

        $credential->save();

        if (filled($token)) {
            $this->validate($credential);
        }

        return $credential;
    }

    /**
     * @return array{login: string, scopes: list<string>}|null
     */
    public function validate(GithubCredential $credential): ?array
    {
        try {
            return $this->github->validateToken($credential);
        } catch (Throwable) {
            $credential->update(['validation_status' => 'invalid', 'last_validated_at' => now()]);

            return null;
        }
    }
}
