<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed clean default credentials and starter agents on first install.
     */
    public function run(): void
    {
        $email = (string) env('FOUNDER_EMAIL', 'admin@zefocrew.zefo');
        $password = (string) env('FOUNDER_PASSWORD', 'admin123');

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        if (Agent::count() === 0) {
            $router = Agent::create([
                'name' => 'Coordinator',
                'slug' => 'coordinator',
                'role_title' => 'Primary Task Router & Summarizer',
                'division' => 'router',
                'sort_order' => 1,
                'is_active' => true,
            ]);

            Agent::create([
                'name' => 'Researcher',
                'slug' => 'researcher',
                'role_title' => 'Web Research & Content Writer',
                'division' => 'research',
                'parent_id' => $router->id,
                'sort_order' => 2,
                'is_active' => true,
            ]);

            Agent::create([
                'name' => 'Ops Executor',
                'slug' => 'ops-executor',
                'role_title' => 'Operations & Automation Specialist',
                'division' => 'ops',
                'parent_id' => $router->id,
                'sort_order' => 3,
                'is_active' => true,
            ]);
        }
    }
}
