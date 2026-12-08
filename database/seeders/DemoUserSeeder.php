<?php

namespace Database\Seeders;

use App\Enums\UserRole;

class DemoUserSeeder extends LocalDemoSeeder
{
    protected function seedDemo(): void
    {
        $this->demoAccount('user@example.com', 'Alex Morgan', UserRole::USER);
        $this->demoAccount('user2@example.com', 'Sam Lee', UserRole::USER);
    }
}
