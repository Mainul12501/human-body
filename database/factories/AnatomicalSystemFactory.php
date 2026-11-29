<?php

namespace Database\Factories;

use App\Models\AnatomicalSystem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnatomicalSystem>
 */
class AnatomicalSystemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => str($name)->slug()->toString(),
            'name' => str($name)->title()->toString(),
            'description' => fake()->sentence(),
            'color' => fake()->hexColor(),
            'display_order' => fake()->numberBetween(1, 20),
            'is_published' => true,
        ];
    }
}
