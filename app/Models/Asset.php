<?php

namespace App\Models;

use App\Audit\Audited;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asset extends Model
{
    use Audited;
    use HasUuids;

    protected $fillable = [
        'type',
        'value',
        'status',
        'authorization_note',
        'verified_at',
        'verification_token',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Asset $asset): void {
            $asset->type = AssetType::Domain;
        });

        static::updating(function (Asset $asset): void {
            $asset->type = AssetType::Domain;

            if (! $asset->isDirty('value')) {
                return;
            }

            $asset->verified_at = null;
            $asset->verification_token = null;
        });
    }

    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'status' => AssetStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }

    public function penetrationTests(): HasMany
    {
        return $this->hasMany(PenetrationTest::class);
    }

    public function latestScan(): HasOne
    {
        return $this->hasOne(Scan::class)->latestOfMany('created_at');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }

    public function repositories(): BelongsToMany
    {
        return $this->belongsToMany(Repository::class)
            ->withTimestamps()
            ->using(AssetRepository::class);
    }

    public function targetKey(): string
    {
        return strtolower($this->value);
    }

    public function isDomain(): bool
    {
        return $this->type === AssetType::Domain;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isActive(): bool
    {
        return $this->status === AssetStatus::Active;
    }

    /**
     * DNS host where the ownership TXT record must be published.
     */
    public function verificationHost(): string
    {
        return $this->value;
    }

    public function httpBaseUrl(): string
    {
        return 'https://'.$this->value;
    }
}
