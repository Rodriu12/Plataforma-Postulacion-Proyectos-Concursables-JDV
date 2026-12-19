<?php

use App\Models\User;
use App\Models\AuditEvent;

it('permite iniciar sesión desde Android y devuelve un token', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'role' => 'vecino',
        'is_active' => true,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Android de prueba',
    ])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.role', 'vecino')
        ->assertJsonStructure([
            'token',
            'user' => [
                'id',
                'name',
                'email',
                'role',
                'organizacion_id',
                'is_active',
            ],
        ]);

    expect(AuditEvent::query()
        ->where('action', 'login')
        ->where('actor_id', $user->id)
        ->where('origin', 'android')
        ->exists())->toBeTrue();
});

it('rechaza credenciales inválidas', function () {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'incorrecta',
        'device_name' => 'Android',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(AuditEvent::query()
        ->where('action', 'login_failed')
        ->where('module', 'seguridad')
        ->where('origin', 'android')
        ->exists())->toBeTrue();
});

it('rechaza cuentas inactivas', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => false,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Android',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('devuelve el usuario autenticado y permite cerrar sesión', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'role' => 'voluntario',
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Android',
    ])
        ->assertOk();

    $token = $login->json('token');

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.role', 'voluntario');

    expect(AuditEvent::query()
        ->where('action', 'consulted')
        ->where('module', 'seguridad')
        ->where('actor_id', $user->id)
        ->where('origin', 'android')
        ->exists())->toBeTrue();

    $this->withToken($token)
        ->postJson('/api/auth/logout')
        ->assertOk();

    expect(AuditEvent::query()
        ->where('action', 'logout')
        ->where('actor_id', $user->id)
        ->where('origin', 'android')
        ->exists())->toBeTrue();

    app('auth')->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/auth/me')
        ->assertUnauthorized();
});
