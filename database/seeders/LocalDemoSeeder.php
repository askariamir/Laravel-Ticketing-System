<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

abstract class LocalDemoSeeder extends Seeder
{
    final public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Demo seeding requires a local or testing environment.');
        }

        $this->seedDemo();
    }

    abstract protected function seedDemo(): void;

    protected function demoAccount(string $email, string $name, UserRole $role): User
    {
        $user = User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'role' => $role,
        ]);

        if ($user->role !== $role) {
            throw new LogicException("Existing account {$email} has an unexpected role.");
        }

        return $user;
    }
}
