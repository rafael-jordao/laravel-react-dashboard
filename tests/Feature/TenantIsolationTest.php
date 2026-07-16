<?php

use App\Models\Company;
use App\Models\User;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\PermissionRegistrar;

it('switches company for a user that belongs to it', function () {
    ['user' => $user, 'company' => $companyA] = makeUserInCompany('admin', ['dashboard.view']);
    $companyB = makeCompany('admin', ['dashboard.view']);
    $user->companies()->attach($companyB->id);
    app(PermissionRegistrar::class)->setPermissionsTeamId($companyB->id);
    $user->assignRole('admin');

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'company_id' => $companyA->id,
    ])->json('access_token');

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/auth/switch-company/{$companyB->id}")
        ->assertOk()
        ->assertJsonPath('current_company.id', $companyB->id);

    $newPayload = JWTAuth::setToken($response->json('access_token'))->getPayload();
    expect($newPayload->get('company_id'))->toBe($companyB->id);
});

it('rejects switch-company for a company the user does not belong to', function () {
    ['user' => $user] = makeUserInCompany();
    $otherCompany = Company::factory()->create();

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/auth/switch-company/{$otherCompany->id}")
        ->assertStatus(403);
});

it('dashboard reflects company from the token, not another company', function () {
    ['user' => $user, 'company' => $companyA] = makeUserInCompany('admin', ['dashboard.view']);
    User::factory()->count(3)->create()->each(function ($u) use ($companyA) {
        $u->companies()->attach($companyA->id);
    });

    $companyB = makeCompany('admin', ['dashboard.view']);
    $user->companies()->attach($companyB->id);
    app(PermissionRegistrar::class)->setPermissionsTeamId($companyB->id);
    $user->assignRole('admin');

    $tokenA = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'company_id' => $companyA->id,
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$tokenA}")
        ->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('company.id', $companyA->id)
        ->assertJsonPath('stats.members_count', 4);

    $tokenB = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'company_id' => $companyB->id,
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$tokenB}")
        ->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('company.id', $companyB->id)
        ->assertJsonPath('stats.members_count', 1);
});
