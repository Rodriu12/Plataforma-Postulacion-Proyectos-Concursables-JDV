<?php

namespace App\Services;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class AuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'remember_token',
        'api_token',
        'access_token',
        'refresh_token',
        'reset_token',
        'secret',
        'comprobante_ocr_text',
        'comprobante_hash',
    ];

    private const MODULES = [
        'User' => 'usuarios',
        'Vecino' => 'vecinos',
        'Emergencia' => 'emergencias',
        'Voluntario' => 'voluntarios',
        'Reunion' => 'reuniones',
        'Proyecto' => 'proyectos',
        'ProyectoExterno' => 'proyectos_externos',
        'Organizacion' => 'organizaciones',
        'InventarioItem' => 'inventario',
        'InventarioMovimiento' => 'inventario',
        'InventarioPrestamo' => 'inventario',
    ];

    public function record(
        string $action,
        string $module,
        ?Model $subject = null,
        ?string $description = null,
        array $oldValues = [],
        array $newValues = [],
        string $status = 'success',
        ?string $reason = null,
        ?string $origin = null,
        ?Model $actor = null,
    ): AuditEvent {
        if (! in_array($status, ['success', 'error'], true)) {
            throw new InvalidArgumentException('El estado de auditoría debe ser success o error.');
        }

        $origin ??= $this->resolveOrigin();
        if (! in_array($origin, ['web', 'android', 'system'], true)) {
            throw new InvalidArgumentException('El origen de auditoría debe ser web, android o system.');
        }

        $actor ??= $this->resolveActor();
        $organizationId = $this->resolveOrganizationId($subject, $actor);
        $request = app()->bound('request') ? request() : null;

        return AuditEvent::query()->create([
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actor?->getAttribute('name'),
            'actor_role' => $actor?->getAttribute('role'),
            'organization_id' => $organizationId,
            'module' => $module,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey() !== null ? (string) $subject->getKey() : null,
            'description' => $description ?: "{$action} en {$module}",
            'reason' => $reason,
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'status' => $status,
            'origin' => $origin,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $request?->header('X-Request-ID')
                ?? $request?->header('X-Correlation-ID'),
        ]);
    }

    public static function moduleFor(Model $model): string
    {
        return self::MODULES[class_basename($model)] ?? 'otros';
    }

    public function sanitizeValues(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->sanitizeValues($value)
                : $value;
        }

        return $sanitized;
    }

    private function resolveActor(): ?Model
    {
        if (app()->bound('request')) {
            $requestUser = request()->user();

            if ($requestUser instanceof Model) {
                return $requestUser;
            }
        }

        $user = Auth::guard()->user();

        return $user instanceof Model ? $user : null;
    }

    private function resolveOrigin(): string
    {
        if (! app()->bound('request')) {
            return 'system';
        }

        $origin = request()->header('X-App-Origin')
            ?? request()->header('X-Platform');

        if ($origin === null && request()->is('api/*')) {
            return 'android';
        }

        return in_array($origin, ['web', 'android', 'system'], true)
            ? $origin
            : 'web';
    }

    private function resolveOrganizationId(?Model $subject, ?Model $actor): ?int
    {
        $organizationId = $subject?->getAttribute('organizacion_id')
            ?? $actor?->getAttribute('organizacion_id');

        if ($organizationId !== null) {
            return (int) $organizationId;
        }

        if ($subject instanceof \App\Models\Organizacion) {
            return $subject->getKey() !== null ? (int) $subject->getKey() : null;
        }

        if ($subject instanceof \App\Models\Vecino) {
            return $subject->user?->organizacion_id !== null
                ? (int) $subject->user->organizacion_id
                : null;
        }

        if ($subject instanceof \App\Models\InventarioMovimiento
            || $subject instanceof \App\Models\InventarioPrestamo) {
            return $subject->item?->organizacion_id !== null
                ? (int) $subject->item->organizacion_id
                : null;
        }

        return null;
    }
}
