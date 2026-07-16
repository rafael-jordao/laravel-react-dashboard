<?php

use App\Models\Company;
use App\Models\User;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

it('logs in with valid credentials and returns token + claims', function () {
    ['user' => $user, 'company' => $company] = makeUserInCompany('admin', ['dashboard.view', 'users.view']);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user', 'current_company', 'companies', 'roles', 'permissions'])
        ->assertJsonPath('current_company.id', $company->id)
        ->assertJsonPath('roles.0', 'admin')
        ->assertJsonPath('permissions.0', 'dashboard.view');

    $payload = JWTAuth::setToken($response->json('access_token'))->getPayload();
    expect($payload->get('company_id'))->toBe($company->id)
        ->and($payload->get('roles'))->toContain('admin')
        ->and($payload->get('permissions'))->toContain('dashboard.view');
});

it('rejects login with wrong password', function () {
    $user = User::factory()->create();

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'nope',
    ])->assertStatus(401)
        ->assertJson(['message' => 'Invalid credentials']);
});

it('rejects login when user has no company', function () {
    $user = User::factory()->create();

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertStatus(403)
        ->assertJson(['message' => 'User does not belong to any company']);
});

it('rejects login when requested company_id does not belong to user', function () {
    ['user' => $user] = makeUserInCompany();
    $otherCompany = Company::factory()->create();

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'company_id' => $otherCompany->id,
    ])->assertStatus(403);
});

it('returns current user data from me endpoint', function () {
    ['user' => $user, 'company' => $company] = makeUserInCompany();

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('current_company.id', $company->id);
});

it('refreshes an access token', function () {
    ['user' => $user] = makeUserInCompany();

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/auth/refresh')
        ->assertOk()
        ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);

    expect($response->json('access_token'))->not->toBe($token);
});

it('logs out and invalidates the token', function () {
    ['user' => $user] = makeUserInCompany();

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/auth/logout')
        ->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/auth/me')
        ->assertStatus(401);
});
