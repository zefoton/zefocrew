<?php

namespace App\Console\Commands;

use App\Models\Agent;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedFounderCommand extends Command
{
    protected $signature = 'zefocrew:seed';

    protected $description = 'Seed admin account, default schedules, models, and default agents idempotently.';

    public function handle(): int
    {
        $email = (string) config('zefocrew.founder.email', 'nafiurohman@zefoton.com');
        $password = (string) config('zefocrew.founder.password');

        if ($password !== '' && ! User::where('email', $email)->exists()) {
            User::create([
                'name' => 'Nafiurohman (CEO)',
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        Schedule::firstOrCreate(
            ['name' => 'Briefing Pagi', 'type' => 'morning_briefing'],
            ['cron_expression' => '0 7 * * *', 'prompt' => 'Kirim briefing pagi status server, tugas, leads, dan approval tertunda.', 'is_active' => true]
        );
        Schedule::firstOrCreate(
            ['name' => 'Rangkuman Malam', 'type' => 'evening_summary'],
            ['cron_expression' => '0 21 * * *', 'prompt' => 'Kirim rangkuman malam tugas selesai, gagal, carry-over, dan pemakaian token.', 'is_active' => true]
        );
        Schedule::firstOrCreate(
            ['name' => 'Laporan Mingguan', 'type' => 'weekly_report'],
            ['cron_expression' => '0 8 * * 1', 'prompt' => 'Buat rangkuman mingguan progres Zefoton, leads, dan stabilitas server.', 'is_active' => true]
        );

        // Sync existing provider models into ai_models table
        foreach (AiProvider::all() as $provider) {
            foreach ($provider->available_models ?? [] as $mId) {
                AiModel::firstOrCreate(
                    ['provider_id' => $provider->id, 'model_id' => $mId],
                    ['display_name' => $mId, 'category' => 'general', 'is_active' => true]
                );
            }
        }

        if (Agent::count() === 0) {
            $manager = Agent::create([
                'name' => 'Manager / Router',
                'slug' => 'manager-router',
                'role_title' => 'Koordinator & Klasifikasi Perintah',
                'division' => 'router',
                'system_prompt' => 'Kamu adalah Manager/Router ZefoCrew untuk CEO Zefoton.',
                'sort_order' => 1,
                'is_active' => true,
            ]);
            Agent::create([
                'name' => 'Riset & Penulisan',
                'slug' => 'riset-penulisan',
                'role_title' => 'Riset Pasar, Naskah & Prompt',
                'division' => 'research',
                'parent_id' => $manager->id,
                'system_prompt' => 'Kamu adalah agen Riset & Penulisan ZefoCrew.',
                'sort_order' => 2,
                'is_active' => true,
            ]);
            Agent::create([
                'name' => 'Eksekutor & Ops',
                'slug' => 'eksekutor-ops',
                'role_title' => 'Eksekusi Bertahap & Operasional',
                'division' => 'ops',
                'parent_id' => $manager->id,
                'system_prompt' => 'Kamu adalah agen Eksekutor & Operasional ZefoCrew.',
                'sort_order' => 3,
                'is_active' => true,
            ]);
        }

        $this->info('ZefoCrew seed verified.');

        return self::SUCCESS;
    }
}
