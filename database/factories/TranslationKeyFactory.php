<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TranslationKey>
 */
class TranslationKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prefixes = ['app', 'auth', 'validation', 'messages', 'buttons', 'labels', 'errors', 'success'];
        $key = fake()->randomElement($prefixes).'.'.fake()->word().'.'.fake()->word();

        return [
            'key' => $key,
            'description' => fake()->optional()->sentence(),
        ];
    }
}
