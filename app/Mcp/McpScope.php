<?php

namespace App\Mcp;

use App\Models\Asset;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\Scan;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Who is calling the MCP server and what they reach. Every user of Hackly sees the whole
 * workspace, so the limits come from the endpoint and from the token: /mcp/repositories/{id} and
 * /mcp/targets/{id} are bound to one application (a repository with the targets linked to it, or
 * a target with its repositories), and an MCP token can be limited the same way. Every tool reads
 * through here, so none reads past it.
 */
final class McpScope
{
    private Repository|Asset|null $bound = null;

    private Repository|Asset|null $limit = null;

    private bool $limitResolved = false;

    /**
     * Bind this request to a repository or a target. Null unbinds it again.
     */
    public function bind(Repository|Asset|null $subject): void
    {
        $this->bound = $subject;
        $this->limit = null;
        $this->limitResolved = false;
    }

    /**
     * What the endpoint is bound to.
     */
    public function bound(): Repository|Asset|null
    {
        return $this->bound;
    }

    /**
     * What this request works on: the subject of the endpoint, or the one the token is limited
     * to, or nothing in particular (the workspace).
     */
    public function subject(): Repository|Asset|null
    {
        return $this->bound ?? $this->tokenLimit();
    }

    public function user(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            throw new AuthenticationException('Authentication required: send a personal access token of Hackly as a Bearer token.');
        }

        return $user;
    }

    /**
     * True when the endpoint and the token agree: a token limited to one application does not
     * open the endpoint of another.
     */
    public function allows(Repository|Asset $subject): bool
    {
        $limit = $this->tokenLimit();

        if ($limit === null) {
            return ! $this->tokenIsLimited();
        }

        return $limit->is($subject);
    }

    /**
     * A token whose limit no longer exists reaches nothing.
     */
    public function tokenIsLimited(): bool
    {
        return ApiTokenAbilities::subject($this->abilities()) !== null;
    }

    /**
     * Triage (changing the status of a finding): every token but a read-only one.
     */
    public function canTriage(): bool
    {
        return $this->can(ApiTokenAbilities::WRITE) || $this->can(ApiTokenAbilities::MCP);
    }

    /**
     * Starting scans: tokens that can write to the REST API, when scans from MCP are on.
     */
    public function canScan(): bool
    {
        return (bool) config('hackly.mcp.scans', true) && $this->can(ApiTokenAbilities::WRITE);
    }

    public function authorizeTriage(): void
    {
        if (! $this->canTriage()) {
            throw new AuthorizationException('This token is read only: it cannot change the status of a finding.');
        }
    }

    /**
     * @return Builder<Repository>
     */
    public function repositories(): Builder
    {
        $query = Repository::query();
        $ids = $this->repositoryIds();

        return $ids === null ? $query : $query->whereIn('repositories.id', $ids);
    }

    /**
     * @return Builder<Asset>
     */
    public function targets(): Builder
    {
        $query = Asset::query();
        $ids = $this->targetIds();

        return $ids === null ? $query : $query->whereIn('assets.id', $ids);
    }

    /**
     * The findings within reach, passed checks and scan bookkeeping left out. `$only` narrows
     * them to one target or repository (already resolved through this scope).
     *
     * @return Builder<Finding>
     */
    public function findings(Repository|Asset|null $only = null): Builder
    {
        $query = Finding::query()->issues();

        if ($only !== null) {
            return $query->where($only instanceof Repository ? 'repository_id' : 'asset_id', $only->id);
        }

        $targets = $this->targetIds();
        $repositories = $this->repositoryIds();

        if ($targets === null && $repositories === null) {
            return $query;
        }

        return $query->where(fn (Builder $inner) => $inner
            ->whereIn('asset_id', $targets ?? [])
            ->orWhereIn('repository_id', $repositories ?? []));
    }

    /**
     * The scans of the targets within reach.
     *
     * @return Builder<Scan>
     */
    public function scans(Repository|Asset|null $only = null): Builder
    {
        $ids = match (true) {
            $only instanceof Asset => [$only->id],
            $only instanceof Repository => [],
            default => $this->targetIds(),
        };

        return $ids === null ? Scan::query() : Scan::query()->whereIn('asset_id', $ids);
    }

    /**
     * The scans of the repositories within reach.
     *
     * @return Builder<RepoScan>
     */
    public function repoScans(Repository|Asset|null $only = null): Builder
    {
        $ids = match (true) {
            $only instanceof Repository => [$only->id],
            $only instanceof Asset => [],
            default => $this->repositoryIds(),
        };

        return $ids === null ? RepoScan::query() : RepoScan::query()->whereIn('repository_id', $ids);
    }

    /**
     * The target or repository a tool was asked to narrow to, or null for everything within reach.
     */
    public function narrow(mixed $reference): Repository|Asset|null
    {
        return is_string($reference) && trim($reference) !== '' ? $this->resolve($reference) : null;
    }

    /**
     * What a result is about, for its heading.
     *
     * @return array{kind: string, id?: string, name: string}
     */
    public function describe(Repository|Asset|null $only = null): array
    {
        $subject = $only ?? $this->subject();

        return match (true) {
            $subject instanceof Repository => ['kind' => 'repository', 'id' => $subject->id, 'name' => $subject->full_name]
                + ($only === null ? ['with_linked_targets' => $subject->assets()->orderBy('value')->pluck('value')->all()] : []),
            $subject instanceof Asset => ['kind' => 'target', 'id' => $subject->id, 'name' => $subject->value]
                + ($only === null ? ['with_linked_repositories' => $subject->repositories()->orderBy('full_name')->pluck('full_name')->all()] : []),
            default => ['kind' => 'workspace', 'name' => 'the whole workspace'],
        };
    }

    /**
     * A finding within reach, by id.
     */
    public function finding(mixed $reference): Finding
    {
        $reference = is_string($reference) ? trim($reference) : '';
        $finding = Str::isUuid($reference)
            ? $this->findings()->whereKey($reference)->with(['asset:id,value', 'repository:id,full_name,default_branch'])->first()
            : null;

        if (! $finding) {
            throw ValidationException::withMessages([
                'finding' => $reference === ''
                    ? 'Say which finding: pass `finding` with an id from list-findings.'
                    : "No finding \"{$reference}\" within reach of this token. Take the id from list-findings.",
            ]);
        }

        return $finding;
    }

    /**
     * A repository or a target within reach: by id, by `owner/name`, or by domain. Without a
     * reference, the subject of the connection.
     */
    public function resolve(mixed $reference, bool $required = true): Repository|Asset|null
    {
        $reference = is_string($reference) ? trim($reference) : '';

        if ($reference === '') {
            $subject = $this->subject();

            if ($subject === null && $required) {
                throw ValidationException::withMessages([
                    'subject' => 'Say which one: pass `subject` with the id, the domain or the owner/name of a target or repository from list-subjects.',
                ]);
            }

            return $subject;
        }

        $found = Str::isUuid($reference)
            ? ($this->repositories()->whereKey($reference)->first() ?? $this->targets()->whereKey($reference)->first())
            : ($this->repositories()->whereRaw('LOWER(full_name) = ?', [mb_strtolower($reference)])->first()
                ?? $this->targets()->whereRaw('LOWER(value) = ?', [mb_strtolower($reference)])->first());

        if (! $found) {
            throw ValidationException::withMessages([
                'subject' => "No target or repository \"{$reference}\" within reach of this token. Call list-subjects and pass one of its ids.",
            ]);
        }

        return $found;
    }

    /**
     * @return list<string>|null null when every repository is within reach
     */
    private function repositoryIds(): ?array
    {
        $subject = $this->subject();

        return match (true) {
            $subject instanceof Repository => [$subject->id],
            $subject instanceof Asset => $subject->repositories()->pluck('repositories.id')->all(),
            default => $this->tokenIsLimited() ? [] : null,
        };
    }

    /**
     * @return list<string>|null null when every target is within reach
     */
    private function targetIds(): ?array
    {
        $subject = $this->subject();

        return match (true) {
            $subject instanceof Asset => [$subject->id],
            $subject instanceof Repository => $subject->assets()->pluck('assets.id')->all(),
            default => $this->tokenIsLimited() ? [] : null,
        };
    }

    private function tokenLimit(): Repository|Asset|null
    {
        if (! $this->limitResolved) {
            $limit = ApiTokenAbilities::subject($this->abilities());

            $this->limit = match ($limit['kind'] ?? null) {
                ApiTokenAbilities::REPOSITORY => Repository::query()->find($limit['id']),
                ApiTokenAbilities::TARGET => Asset::query()->find($limit['id']),
                default => null,
            };
            $this->limitResolved = true;
        }

        return $this->limit;
    }

    /**
     * @return list<string>|null
     */
    private function abilities(): ?array
    {
        $token = auth()->user()?->currentAccessToken();

        return $token instanceof PersonalAccessToken ? ($token->abilities ?? []) : null;
    }

    private function can(string $ability): bool
    {
        $token = auth()->user()?->currentAccessToken();

        // Signed in without a token (the tests, the inspector): a person, who can do what people do.
        return $token === null || $token->can($ability);
    }
}
