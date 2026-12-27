<?php

namespace Core\Database\Factories;

use App\Modules\Core\Application\Services\PasswordInput;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<\Core\Models\User> */
class UserFactory extends Factory
{
    protected $model = \Core\Models\User::class;

    protected static ?string $password;

    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();

        return [
            'name' => fake()->name(),
            'email' => $email,
            'email_verified_at' => now(),
            'is_active' => true,
            'password' => PasswordInput::combine($email, static::$password ??= 'password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
