<?php

it('allows access to dashboard for user with dashboard.view permission', function () {
    ['user' => $user] = makeUserInCompany('admin', ['dashboard.view']);

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/dashboard')
        ->assertOk();
});

it('rejects access to dashboard for user without dashboard.view permission', function () {
    ['user' => $user] = makeUserInCompany('viewer', []);

    $token = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/dashboard')
        ->assertStatus(403);
});

it('rejects unauthenticated request to dashboard', function () {
    $this->getJson('/api/dashboard')->assertStatus(401);
});
