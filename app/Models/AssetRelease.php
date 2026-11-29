<?php

namespace App\Models;

use Database\Factories\AssetReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetRelease extends Model
{
    /** @use HasFactory<AssetReleaseFactory> */
    use HasFactory;

    protected $fillable = [
        'version', 'status', 'source_name', 'source_url', 'source_version',
        'license_identifier', 'attribution', 'manifest_path', 'manifest_sha256', 'published_at',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(ModelAsset::class);
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }
}
