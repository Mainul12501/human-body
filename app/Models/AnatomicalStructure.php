<?php

namespace App\Models;

use Database\Factories\AnatomicalStructureFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnatomicalStructure extends Model
{
    /** @use HasFactory<AnatomicalStructureFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'anatomical_system_id',
        'parent_id',
        'slug',
        'name',
        'latin_name',
        'body_region',
        'structure_type',
        'laterality',
        'mesh_key',
        'color',
        'overview',
        'function',
        'is_placeholder',
        'review_status',
        'published_at',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<AnatomicalSystem, $this>
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(AnatomicalSystem::class, 'anatomical_system_id');
    }

    /**
     * @return BelongsTo<AnatomicalStructure, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<AnatomicalStructure, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query
            ->where('review_status', 'approved')
            ->whereNotNull('published_at')
            ->whereHas('system', fn (Builder $systemQuery): Builder => $systemQuery->where('is_published', true));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_placeholder' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
