<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->userName(),
            'phone_number' => $this->faker->unique()->phoneNumber(),
            'password' => Hash::make('password'),
        ];
    }
}
