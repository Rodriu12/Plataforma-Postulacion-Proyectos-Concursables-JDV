<?php

use App\Models\AuditEvent;
use App\Models\User;
use App\Services\AuditService;

it('registra cambios de modelos con valores anteriores y nuevos', function () {
    $user = User::factory()->create(['name' => 'Nombre anterior']);

    $user->update(['name' => 'Nombre nuevo']);

    $event = AuditEvent::query()
        ->where('subject_type', User::class)
        ->where('subject_id', $user->id)
        ->where('action', 'updated')
        ->latest('id')
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->old_values['name'])->toBe('Nombre anterior')
        ->and($event->new_values['name'])->toBe('Nombre nuevo')
        ->and($event->module)->toBe('usuarios');
});

it('protege datos sensibles al registrar auditoría', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    app(AuditService::class)->record(
        action: 'updated',
        module: 'vecinos',
        subject: $user->vecino,
        newValues: [
            'password' => 'secreto',
            'comprobante_ocr_text' => 'texto sensible',
            'nombre' => 'Nombre visible',
        ],
    );

    $event = AuditEvent::query()->latest('id')->firstOrFail();

    expect($event->new_values)
        ->toMatchArray([
            'password' => '[REDACTED]',
            'comprobante_ocr_text' => '[REDACTED]',
            'nombre' => 'Nombre visible',
        ]);
});

it('registra el cierre de sesión y evita modificar eventos existentes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/salir')
        ->assertRedirect('/');

    $event = AuditEvent::query()
        ->where('action', 'logout')
        ->where('actor_id', $user->id)
        ->latest('id')
        ->first();

    expect($event)->not->toBeNull();

    expect(fn () => $event->update(['description' => 'Modificado']))
        ->toThrow(LogicException::class);
});

it('permite al administrador central abrir la página de auditorías', function () {
    $admin = User::factory()->create([
        'role' => 'admin_central',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get('/admin/auditorias')
        ->assertOk();
});

it('permite al administrador central ver el detalle de un evento', function () {
    $admin = User::factory()->create([
        'role' => 'admin_central',
        'is_active' => true,
    ]);

    $this->actingAs($admin);

    $event = app(AuditService::class)->record(
        action: 'updated',
        module: 'usuarios',
        description: 'Evento de prueba.',
    );

    $this->get("/admin/auditorias/{$event->id}")
        ->assertOk();
});
