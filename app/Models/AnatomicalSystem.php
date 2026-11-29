<?php

namespace App\Models;

use Database\Factories\AnatomicalSystemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnatomicalSystem extends Model
{
    /** @use HasFactory<AnatomicalSystemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'description',
        'color',
        'display_order',
        'is_published',
    ];

    /**
     * @return HasMany<AnatomicalStructure, $this>
     */
    public function structures(): HasMany
    {
        return $this->hasMany(AnatomicalStructure::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
