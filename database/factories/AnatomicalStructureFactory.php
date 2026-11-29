<?php

namespace Database\Factories;

use App\Models\AnatomicalStructure;
use App\Models\AnatomicalSystem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnatomicalStructure>
 */
class AnatomicalStructureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);
        $slug = str($name)->slug()->toString();

        return [
            'anatomical_system_id' => AnatomicalSystem::factory(),
            'slug' => $slug,
            'name' => str($name)->title()->toString(),
            'latin_name' => null,
            'body_region' => fake()->randomElement(['head', 'thorax', 'abdomen', 'upper-limb', 'lower-limb']),
            'structure_type' => fake()->randomElement(['bone', 'organ', 'vessel']),
            'laterality' => null,
            'mesh_key' => $slug,
            'color' => fake()->hexColor(),
            'overview' => fake()->paragraph(),
            'function' => fake()->sentence(),
            'is_placeholder' => true,
            'review_status' => 'approved',
            'published_at' => now(),
        ];
    }
}
