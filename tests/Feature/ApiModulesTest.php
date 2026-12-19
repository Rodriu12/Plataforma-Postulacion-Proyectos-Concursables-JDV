<?php

use App\Models\Emergencia;
use App\Models\AuditEvent;
use App\Models\InventarioItem;
use App\Models\Organizacion;
use App\Models\Proyecto;
use App\Models\Reunion;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function apiOrganization(string $name): Organizacion
{
    return Organizacion::create(['nombre' => $name]);
}

function apiUser(Organizacion $organizacion, string $role = 'presidente'): User
{
    return User::factory()->create([
        'organizacion_id' => $organizacion->id,
        'role' => $role,
        'is_active' => true,
    ]);
}

it('scopes project listing and CRUD to the authenticated directorate organization', function () {
    $organization = apiOrganization('Comunidad Norte');
    $otherOrganization = apiOrganization('Comunidad Sur');
    $user = apiUser($organization);
    $ownProject = Proyecto::create([
        'organizacion_id' => $organization->id,
        'titulo' => 'Proyecto propio',
        'monto_solicitado' => 150000,
        'estado' => 'borrador',
    ]);
    $otherProject = Proyecto::create([
        'organizacion_id' => $otherOrganization->id,
        'titulo' => 'Proyecto ajeno',
        'monto_solicitado' => 50000,
        'estado' => 'borrador',
    ]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/proyectos')
        ->assertOk()
        ->assertJsonCount(1, 'proyectos')
        ->assertJsonPath('proyectos.0.id', $ownProject->id);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/proyectos', [
            'organizacion_id' => $otherOrganization->id,
            'titulo' => 'Proyecto nuevo',
            'monto_solicitado' => 70000,
        ])
        ->assertCreated()
        ->assertJsonPath('proyecto.organizacion_id', $organization->id);

    $this->actingAs($user, 'sanctum')
        ->patchJson("/api/proyectos/{$otherProject->id}", ['titulo' => 'Intento ajeno'])
        ->assertNotFound();

    $this->actingAs($user, 'sanctum')
        ->patchJson("/api/proyectos/{$ownProject->id}", ['estado' => 'en_postulacion'])
        ->assertOk()
        ->assertJsonPath('proyecto.estado', 'en_postulacion');
});

it('allows neighbors to view only their organization projects without write access', function () {
    $organization = apiOrganization('Proyectos del Barrio');
    $otherOrganization = apiOrganization('Proyectos de otro barrio');
    $neighbor = apiUser($organization, 'vecino');
    $ownProject = Proyecto::create([
        'organizacion_id' => $organization->id,
        'titulo' => 'Proyecto comunitario',
        'monto_solicitado' => 100000,
        'estado' => 'en_ejecucion',
    ]);
    Proyecto::create([
        'organizacion_id' => $otherOrganization->id,
        'titulo' => 'Proyecto ajeno',
        'monto_solicitado' => 200000,
        'estado' => 'en_ejecucion',
    ]);

    $this->actingAs($neighbor, 'sanctum')
        ->getJson('/api/proyectos')
        ->assertOk()
        ->assertJsonCount(1, 'proyectos')
        ->assertJsonPath('proyectos.0.id', $ownProject->id);

    $this->actingAs($neighbor, 'sanctum')
        ->postJson('/api/proyectos', ['titulo' => 'No autorizado'])
        ->assertForbidden();

    $this->actingAs($neighbor, 'sanctum')
        ->patchJson("/api/proyectos/{$ownProject->id}", ['titulo' => 'Cambio no autorizado'])
        ->assertForbidden();
});

it('limits neighbor access to the signed-in user and denies user administration to non-managers', function () {
    $organization = apiOrganization('Barrio Central');
    $neighbor = apiUser($organization, 'vecino');
    $otherNeighbor = apiUser($organization, 'vecino');

    $this->actingAs($neighbor, 'sanctum')
        ->getJson('/api/vecinos')
        ->assertOk()
        ->assertJsonCount(1, 'vecinos')
        ->assertJsonPath('vecinos.0.user_id', $neighbor->id)
        ->assertJsonMissingPath('vecinos.0.comprobante_hash')
        ->assertJsonMissingPath('vecinos.0.comprobante_ocr_text');

    $this->actingAs($neighbor, 'sanctum')
        ->getJson('/api/usuarios')
        ->assertForbidden();

    $this->actingAs($neighbor, 'sanctum')
        ->putJson('/api/vecinos/mi-perfil', [
            'nombre' => 'Nombre actualizado',
            'telefono' => '+56 9 1234 5678',
            'direccion' => 'Calle Nueva 12',
            'sector' => 'Villa Norte',
            'estado' => 'aprobado',
            'organizacion_id' => apiOrganization('Organización hostil')->id,
        ])
        ->assertOk()
        ->assertJsonPath('vecino.nombre', 'Nombre actualizado')
        ->assertJsonPath('vecino.estado', 'pendiente');
});

it('keeps inventory items isolated and updates stock through movement endpoints', function () {
    $organization = apiOrganization('Inventario Norte');
    $otherOrganization = apiOrganization('Inventario Sur');
    $user = apiUser($organization, 'secretario');
    $item = InventarioItem::create([
        'organizacion_id' => $organization->id,
        'nombre' => 'Sillas',
        'categoria' => 'mobiliario',
        'unidad' => 'unidades',
        'cantidad_total' => 4,
        'estado' => 'disponible',
    ]);
    InventarioItem::create([
        'organizacion_id' => $otherOrganization->id,
        'nombre' => 'Mesas',
        'categoria' => 'mobiliario',
        'unidad' => 'unidades',
        'cantidad_total' => 2,
        'estado' => 'disponible',
    ]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/inventario')
        ->assertOk()
        ->assertJsonCount(1, 'items');

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/inventario/{$item->id}/movimientos", [
            'tipo' => 'entrada',
            'cantidad' => 3,
            'motivo' => 'Compra',
        ])
        ->assertCreated()
        ->assertJsonPath('item.cantidad_total', 7);

    $this->actingAs($user, 'sanctum')
        ->postJson("/api/inventario/{$item->id}/movimientos", [
            'tipo' => 'salida',
            'cantidad' => 8,
            'motivo' => 'Salida inválida',
        ])
        ->assertUnprocessable();
});

it('never returns password or token secrets in user API responses', function () {
    $organization = apiOrganization('Usuarios Norte');
    $admin = apiUser($organization, 'presidente');
    apiUser($organization, 'vecino');

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/usuarios')
        ->assertOk()
        ->assertJsonMissingPath('usuarios.0.password')
        ->assertJsonMissingPath('usuarios.0.remember_token')
        ->assertJsonMissingPath('usuarios.1.password')
        ->assertJsonMissingPath('usuarios.1.remember_token');
});

it('updates the authenticated profile without returning password material', function () {
    $organization = apiOrganization('Perfil Norte');
    $user = apiUser($organization, 'vecino');

    $this->actingAs($user, 'sanctum')
        ->putJson('/api/auth/profile', [
            'name' => 'Nuevo nombre',
            'email' => 'nuevo@example.test',
            'phone' => '+56 9 1234 5678',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
            'current_password' => 'password',
        ])
        ->assertOk()
        ->assertJsonPath('user.name', 'Nuevo nombre')
        ->assertJsonPath('user.email', 'nuevo@example.test')
        ->assertJsonMissingPath('user.password');

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

it('allows an assigned volunteer to update only the emergency state', function () {
    $organization = apiOrganization('Emergencias Norte');
    $volunteer = apiUser($organization, 'voluntario');
    $unrelatedUser = apiUser($organization, 'vecino');
    $emergency = Emergencia::withoutEvents(fn () => Emergencia::create([
        'organizacion_id' => $organization->id,
        'voluntario_id' => $volunteer->voluntario->id,
        'tipo' => 'incendio',
        'descripcion' => 'Humo en una vivienda',
        'ubicacion' => 'Pasaje 4',
        'estado' => 'pendiente',
    ]));

    $this->actingAs($volunteer, 'sanctum')
        ->patchJson("/api/emergencias/{$emergency->id}", ['estado' => 'en_atencion'])
        ->assertOk()
        ->assertJsonPath('emergencia.estado', 'en_atencion')
        ->assertJsonPath('emergencia.tipo', 'incendio')
        ->assertJsonPath('emergencia.descripcion', 'Humo en una vivienda')
        ->assertJsonPath('emergencia.ubicacion', 'Pasaje 4');

    $this->actingAs($volunteer, 'sanctum')
        ->patchJson("/api/emergencias/{$emergency->id}", [
            'estado' => 'resuelta',
            'descripcion' => 'No autorizado',
        ])
        ->assertUnprocessable();

    $this->actingAs($unrelatedUser, 'sanctum')
        ->patchJson("/api/emergencias/{$emergency->id}", ['estado' => 'resuelta'])
        ->assertNotFound();
});

it('audits Android API access, successful writes, and failed actions with request metadata', function () {
    $organization = apiOrganization('Auditoría Norte');
    $user = apiUser($organization, 'presidente');
    $headers = [
        'X-App-Origin' => 'android',
        'X-Request-ID' => 'android-request-456',
    ];

    $this->actingAs($user, 'sanctum')
        ->withHeaders($headers)
        ->getJson('/api/reuniones')
        ->assertOk();

    $consulted = AuditEvent::query()
        ->where('actor_id', $user->id)
        ->where('module', 'reuniones')
        ->where('action', 'consulted')
        ->latest('id')
        ->firstOrFail();

    expect($consulted->origin)->toBe('android')
        ->and($consulted->request_id)->toBe('android-request-456');

    $created = $this->actingAs($user, 'sanctum')
        ->withHeaders($headers)
        ->postJson('/api/reuniones', [
            'titulo' => 'Asamblea',
            'fecha_hora' => now()->addDay()->toDateTimeString(),
            'lugar' => 'Sede vecinal',
        ])
        ->assertCreated()
        ->json('reunion.id');

    $createdEvent = AuditEvent::query()
        ->where('actor_id', $user->id)
        ->where('subject_type', Reunion::class)
        ->where('subject_id', $created)
        ->where('action', 'created')
        ->firstOrFail();

    expect($createdEvent->origin)->toBe('android')
        ->and($createdEvent->request_id)->toBe('android-request-456');

    $this->actingAs($user, 'sanctum')
        ->withHeaders($headers)
        ->patchJson("/api/reuniones/{$created}", ['titulo' => 'Asamblea actualizada'])
        ->assertOk();

    $updatedEvent = AuditEvent::query()
        ->where('actor_id', $user->id)
        ->where('subject_type', Reunion::class)
        ->where('subject_id', $created)
        ->where('action', 'updated')
        ->firstOrFail();

    expect($updatedEvent->origin)->toBe('android')
        ->and($updatedEvent->request_id)->toBe('android-request-456')
        ->and($updatedEvent->old_values['titulo'])->toBe('Asamblea')
        ->and($updatedEvent->new_values['titulo'])->toBe('Asamblea actualizada');

    $this->actingAs($user, 'sanctum')
        ->withHeaders($headers)
        ->postJson('/api/reuniones', [])
        ->assertUnprocessable();

    $failedEvent = AuditEvent::query()
        ->where('actor_id', $user->id)
        ->where('module', 'reuniones')
        ->where('action', 'action_failed')
        ->latest('id')
        ->firstOrFail();

    expect($failedEvent->origin)->toBe('android')
        ->and($failedEvent->request_id)->toBe('android-request-456')
        ->and($failedEvent->reason)->toBe('HTTP 422');
});

it('audits Android notification read actions', function () {
    $organization = apiOrganization('Avisos Norte');
    $user = apiUser($organization, 'vecino');
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'data' => ['title' => 'Aviso de prueba'],
    ]);

    $this->actingAs($user, 'sanctum')
        ->withHeaders([
            'X-App-Origin' => 'android',
            'X-Request-ID' => 'android-notifications-789',
        ])
        ->postJson('/api/notificaciones/leer-todas')
        ->assertOk()
        ->assertJsonPath('unread_count', 0);

    $event = AuditEvent::query()
        ->where('actor_id', $user->id)
        ->where('module', 'notificaciones')
        ->where('action', 'marked_all_read')
        ->latest('id')
        ->firstOrFail();

    expect($event->origin)->toBe('android')
        ->and($event->request_id)->toBe('android-notifications-789')
        ->and($event->new_values['count'])->toBe(1);
});
