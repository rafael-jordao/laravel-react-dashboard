<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/**
 * @param  list<string>  $names
 */
function seedPermissions(array $names = ['dashboard.view', 'users.view', 'users.manage']): void
{
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    foreach ($names as $name) {
        Permission::findOrCreate($name, 'api');
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/**
 * @param  list<string>  $permissions
 */
function makeCompanyRole(Company $company, string $roleName, array $permissions = []): Role
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);

    $role = Role::create([
        'name' => $roleName,
        'guard_name' => 'api',
        'company_id' => $company->id,
    ]);

    if ($permissions !== []) {
        $role->givePermissionTo($permissions);
    }

    return $role;
}

/**
 * @param  list<string>  $permissions
 */
function makeCompany(string $roleName = 'admin', array $permissions = ['dashboard.view']): Company
{
    seedPermissions($permissions);

    $company = Company::factory()->create();
    makeCompanyRole($company, $roleName, $permissions);

    return $company;
}

/**
 * @param  list<string>  $permissions
 * @return array{user: User, company: Company}
 */
function makeUserInCompany(string $roleName = 'admin', array $permissions = ['dashboard.view']): array
{
    $company = makeCompany($roleName, $permissions);

    $user = User::factory()->create();
    $user->companies()->attach($company->id);

    app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
    $user->assignRole($roleName);

    return ['user' => $user, 'company' => $company];
}
