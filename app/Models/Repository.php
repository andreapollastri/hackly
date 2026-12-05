<?php

namespace App\Models;

use App\Audit\Audited;
use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Repository extends Model
{
    use Audited;
    use HasUuids;

    protected $fillable = [
        'github_credential_id',
        'owner',
        'name',
        'full_name',
        'default_branch',
        'is_private',
        'status',
        'html_url',
        'last_scanned_at',
        'last_commit_sha',
        'meta',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_private' => 'boolean',
            'last_scanned_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function credential(): BelongsTo
    {
        return $this->belongsTo(GithubCredential::class, 'github_credential_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class)
            ->withTimestamps()
            ->using(AssetRepository::class);
    }

    public function scans(): HasMany
    {
        return $this->hasMany(RepoScan::class);
    }

    public function latestScan(): HasOne
    {
        return $this->hasOne(RepoScan::class)->latestOfMany('created_at');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canonicalAsset(): ?Asset
    {
        return $this->assets()
            ->where('status', AssetStatus::Active->value)
            ->orderBy('value')
            ->first()
            ?? $this->assets()->orderBy('value')->first();
    }

    public function description(): ?string
    {
        return $this->meta['description'] ?? null;
    }

    public function language(): ?string
    {
        return $this->meta['language'] ?? null;
    }

    public function githubCloneUrl(): string
    {
        return 'https://github.com/'.$this->full_name.'.git';
    }
}
