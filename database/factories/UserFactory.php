<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * ファクトリーで使うハッシュ済みパスワード。
     */
    protected static ?string $password;

    /**
     * モデルの既定の状態を定義する。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'admin_status' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * メールアドレスを未認証の状態にする。
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * 管理者ユーザーにする。
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'admin_status' => true,
        ]);
    }
}
