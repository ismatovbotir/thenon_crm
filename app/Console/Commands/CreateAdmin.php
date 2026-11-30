<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('crm:create-admin')]
#[Description('Create the main administrator (user id 1) from CRM_ADMIN_* in .env, or update its password if it already exists')]
class CreateAdmin extends Command
{
    private const int ADMIN_ID = 1;

    public function handle(): int
    {
        $password = (string) config('crm.admin.password');
        $admin = User::query()->find(self::ADMIN_ID);

        if ($admin) {
            return $this->updatePassword($admin, $password);
        }

        $name = (string) config('crm.admin.name');
        $email = (string) config('crm.admin.email');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:10'],
            ],
            [],
            ['name' => 'CRM_ADMIN_NAME', 'email' => 'CRM_ADMIN_EMAIL', 'password' => 'CRM_ADMIN_PASSWORD'],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        (new User)->forceFill([
            'id' => self::ADMIN_ID,
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
        ])->save();

        $this->info("Admin {$email} created with id ".self::ADMIN_ID.'.');

        return self::SUCCESS;
    }

    private function updatePassword(User $admin, string $password): int
    {
        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'min:10']],
            [],
            ['password' => 'CRM_ADMIN_PASSWORD'],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin->update(['password' => $password]);

        $this->info("User id {$admin->id} ({$admin->email}) already exists, password updated.");

        return self::SUCCESS;
    }
}
