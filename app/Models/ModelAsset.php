<?php

namespace App\Models;

use Database\Factories\ModelAssetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModelAsset extends Model
{
    /** @use HasFactory<ModelAssetFactory> */
    use HasFactory;

    protected $fillable = [
        'asset_release_id', 'system_slug', 'path', 'format', 'bytes', 'sha256', 'is_published',
    ];

    public function release(): BelongsTo
    {
        return $this->belongsTo(AssetRelease::class, 'asset_release_id');
    }

    protected function casts(): array
    {
        return ['bytes' => 'integer', 'is_published' => 'boolean'];
    }
}
