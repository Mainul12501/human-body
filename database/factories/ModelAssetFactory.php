<?php

namespace Database\Factories;

use App\Models\AssetRelease;
use App\Models\ModelAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModelAsset>
 */
class ModelAssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_release_id' => AssetRelease::factory(),
            'system_slug' => 'skeletal',
            'path' => 'models/anatomy/test/skeletal.glb',
            'format' => 'glb',
            'bytes' => 1024,
            'sha256' => fake()->sha256(),
            'is_published' => true,
        ];
    }
}
