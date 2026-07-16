<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PERMISSIONS = [
        'dashboard.view',
        'users.view',
        'users.manage',
        'companies.view',
        'companies.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seedPermissions();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $companies = Company::factory()->count(5)->create();

        $companies->each(function (Company $company) {
            $this->seedRolesForCompany($company);
        });

        $admin = $this->createKnownUser('admin@example.com', 'Admin User');
        $member = $this->createKnownUser('member@example.com', 'Member User');

        $admin->companies()->attach([$companies[0]->id, $companies[1]->id]);
        $member->companies()->attach($companies[0]->id);

        $this->assignRole($admin, $companies[0], 'admin');
        $this->assignRole($admin, $companies[1], 'admin');
        $this->assignRole($member, $companies[0], 'member');

        User::factory()->count(8)->create()->each(function (User $user) use ($companies): void {
            $company = $companies->random();
            $user->companies()->attach($company->id);
            $this->assignRole($user, $company, fake()->randomElement(['admin', 'member']));
        });
    }

    private function seedPermissions(): void
    {
        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'api');
        }
    }

    private function seedRolesForCompany(Company $company): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);

        $admin = Role::create(['name' => 'admin', 'guard_name' => 'api', 'company_id' => $company->id]);
        $admin->givePermissionTo(self::PERMISSIONS);

        $member = Role::create(['name' => 'member', 'guard_name' => 'api', 'company_id' => $company->id]);
        $member->givePermissionTo(['dashboard.view']);
    }

    private function createKnownUser(string $email, string $name): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    private function assignRole(User $user, Company $company, string $roleName): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole($roleName);
    }
}
