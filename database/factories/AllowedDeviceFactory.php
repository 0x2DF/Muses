<?php

namespace Database\Factories;

use App\Models\AllowedDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllowedDevice>
 */
class AllowedDeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'address' => fake()->unique()->localIpv4(),
        ];
    }
}
