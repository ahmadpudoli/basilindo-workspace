<?php

namespace Database\Seeders;

use Core\Models\Company;
use Core\Models\User;
use Illuminate\Database\Seeder;
use App\Modules\Core\Application\Services\PasswordInput;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CompanySeeder::class);

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'email_verified_at' => now(),
                'password' => PasswordInput::combine('test@example.com', env('LOCAL_TEST_PASSWORD', '12345678')),
            ],
        );

        // Create/update the local administrator account used to access Workspace.
        $this->call(RoleSeeder::class);

        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'email_verified_at' => now(),
                'password' => PasswordInput::combine('admin@example.com', env('LOCAL_ADMIN_PASSWORD', '12345678')),
                'is_system_account' => true,
            ],
        );

        $admin->forceFill(['is_system_account' => true])->save();
        $admin->assignRole('super_admin');

        foreach (['QUINSIS', 'LEGOSPAY'] as $companyCode) {
            $company = Company::query()->where('code', $companyCode)->first();

            if ($company) {
                $admin->companies()->syncWithoutDetaching([
                    $company->getKey() => ['scope_role' => 'member'],
                ]);
            }
        }
    }
}
