<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiAuditMiddleware
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $actor = $request->user();

        if (! $actor instanceof Model) {
            return $response;
        }

        $module = $this->moduleFromPath($request->path());
        $status = $response->getStatusCode() < 400 ? 'success' : 'error';

        if ($request->isMethod('GET')) {
            $this->audit->record(
                action: 'consulted',
                module: $module,
                description: "Consultó el módulo {$module}.",
                status: $status,
                origin: 'android',
                actor: $actor,
            );
        } elseif ($status === 'error') {
            $this->audit->record(
                action: 'action_failed',
                module: $module,
                description: "Falló una acción {$request->method()} en el módulo {$module}.",
                status: 'error',
                reason: "HTTP {$response->getStatusCode()}",
                origin: 'android',
                actor: $actor,
            );
        }

        return $response;
    }

    private function moduleFromPath(string $path): string
    {
        $path = preg_replace('#^api/#', '', $path) ?? $path;

        return match (true) {
            str_starts_with($path, 'auth/') => 'seguridad',
            str_starts_with($path, 'vecinos') => 'vecinos',
            str_starts_with($path, 'emergencias') => 'emergencias',
            str_starts_with($path, 'voluntarios') => 'voluntarios',
            str_starts_with($path, 'reuniones') => 'reuniones',
            str_starts_with($path, 'proyectos-externos') => 'proyectos_externos',
            str_starts_with($path, 'proyectos') => 'proyectos',
            str_starts_with($path, 'inventario') => 'inventario',
            str_starts_with($path, 'organizaciones') => 'organizaciones',
            str_starts_with($path, 'notificaciones') => 'notificaciones',
            str_starts_with($path, 'usuarios') => 'usuarios',
            default => 'otros',
        };
    }
}
