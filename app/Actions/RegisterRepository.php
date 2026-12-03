<?php

namespace App\Actions;

use App\Domain\RepoScanning\Services\GithubClient;
use App\Models\GithubCredential;
use App\Models\Repository;
use InvalidArgumentException;

/**
 * Adds a GitHub repository: owner/name from a name or a URL, metadata from GitHub.
 */
class RegisterRepository
{
    public function __construct(private readonly GithubClient $github) {}

    /**
     * @param  list<string>  $targetIds
     */
    public function handle(string $fullName, GithubCredential $credential, ?string $branch = null, array $targetIds = [], ?string $userId = null): Repository
    {
        [$owner, $name] = static::parse($fullName);

        if (Repository::query()->where('full_name', $owner.'/'.$name)->exists()) {
            throw new InvalidArgumentException("{$owner}/{$name} is already registered.");
        }

        $remote = $this->github->fetchRepository($credential, $owner, $name);

        $repository = Repository::query()->create([
            'github_credential_id' => $credential->getKey(),
            'owner' => $owner,
            'name' => $name,
            'full_name' => $owner.'/'.$name,
            'default_branch' => filled($branch) ? $branch : (string) ($remote['default_branch'] ?? 'main'),
            'is_private' => (bool) ($remote['private'] ?? true),
            'html_url' => (string) ($remote['html_url'] ?? "https://github.com/{$owner}/{$name}"),
            'status' => 'active',
            'created_by' => $userId,
            'meta' => [
                'description' => $remote['description'] ?? null,
                'language' => $remote['language'] ?? null,
                'topics' => $remote['topics'] ?? [],
            ],
        ]);

        if ($targetIds !== []) {
            $repository->assets()->sync($targetIds);
        }

        return $repository;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function parse(string $value): array
    {
        $fullName = trim($value);
        $fullName = (string) preg_replace('#^(https?://)?(www\.)?github\.com/#i', '', $fullName);
        $fullName = (string) preg_replace('#^git@github\.com:#i', '', $fullName);
        $fullName = trim($fullName, '/');

        if (str_ends_with(strtolower($fullName), '.git')) {
            $fullName = substr($fullName, 0, -4);
        }

        if (! preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $fullName)) {
            throw new InvalidArgumentException('Repository must look like owner/name (or a github.com URL).');
        }

        /** @var array{0: string, 1: string} */
        return explode('/', $fullName, 2);
    }
}
