<?php

namespace Database\Factories;

use App\Models\AssetRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRelease>
 */
class AssetReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->slug(2),
            'status' => 'published',
            'source_name' => 'Test anatomy assets',
            'source_url' => 'https://example.test/anatomy',
            'source_version' => fake()->sha1(),
            'license_identifier' => 'CC-BY-NC-SA-4.0',
            'attribution' => 'Test attribution',
            'manifest_path' => 'models/anatomy/test/manifest.json',
            'manifest_sha256' => fake()->sha256(),
            'published_at' => now(),
        ];
    }
}
