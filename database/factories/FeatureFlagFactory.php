<?php

namespace Database\Factories;

use App\Models\FeatureFlag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeatureFlag>
 */
class FeatureFlagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'flag-'.fake()->unique()->numberBetween(1000, 999999),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'enabled' => true,
            'kill_switch' => false,
            'rollout_percentage' => 0,
        ];
    }

    public function rollout(float $percentage): static
    {
        return $this->state(['enabled' => true, 'rollout_percentage' => $percentage]);
    }
}
