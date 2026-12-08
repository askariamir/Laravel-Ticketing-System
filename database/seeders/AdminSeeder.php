<?php

namespace Database\Seeders;

use App\Enums\UserRole;

class AdminSeeder extends LocalDemoSeeder
{
    protected function seedDemo(): void
    {
        $this->demoAccount('admin1@example.com', 'Level One Admin', UserRole::ADMIN_LEVEL_1);
        $this->demoAccount('admin2@example.com', 'Level Two Admin', UserRole::ADMIN_LEVEL_2);
    }
}
