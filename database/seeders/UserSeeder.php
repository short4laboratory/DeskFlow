<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;

class UserSeeder extends Seeder
{
    private const EXTRA_MEMBERS = 13;

    /**
     * The two demo accounts (password: "password") plus 13 other members: 15 users in total.
     */
    public function run(): void
    {
        $this->demoUser(UserRole::Admin, 'Alex Morgan');
        $this->demoUser(UserRole::Member, 'Jordan Lee');

        $missing = self::EXTRA_MEMBERS - (User::count() - 2);

        if ($missing > 0) {
            User::factory()->count($missing)->create();
        }
    }

    private function demoUser(UserRole $role, string $name): void
    {
        $email = Config::string("deskflow.demo_users.{$role->value}");

        if (User::where('email', $email)->doesntExist()) {
            User::factory()->create(['name' => $name, 'email' => $email, 'role' => $role]);
        }
    }
}
