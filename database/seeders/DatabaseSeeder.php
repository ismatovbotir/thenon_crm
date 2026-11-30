<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedAdminFromEnv();

        // Never create well-known demo accounts on a production server: use `php artisan crm:create-user`.
        if (app()->isProduction()) {
            return;
        }

        foreach (config('crm.demo_users') as $account) {
            if ($account['email'] === config('crm.admin.email')) {
                continue;
            }

            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => config('crm.seed_password'),
                    'role' => UserRole::from($account['role']),
                    'is_active' => true,
                ],
            );
        }

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }

    /**
     * Create the main administrator (user id 1) from CRM_ADMIN_* before anything else takes that id.
     * Skipped when the credentials are not set in .env.
     */
    private function seedAdminFromEnv(): void
    {
        if (! config('crm.admin.email') || ! config('crm.admin.password')) {
            $this->command?->warn('CRM_ADMIN_EMAIL / CRM_ADMIN_PASSWORD are not set: the main administrator was not created.');

            return;
        }

        $failed = Artisan::call('crm:create-admin') !== 0;
        $message = trim(Artisan::output());

        $failed ? $this->command?->error($message) : $this->command?->info($message);
    }
}
