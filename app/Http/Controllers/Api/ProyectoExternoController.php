<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProyectoExterno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProyectoExternoController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', ProyectoExterno::class);

        return response()->json([
            'proyectos_externos' => ProyectoExterno::query()
                ->orderBy('fecha_cierre')
                ->get()
                ->map(fn (ProyectoExterno $proyecto) => ApiResources::proyectoExterno($proyecto)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', ProyectoExterno::class);
        $data = $this->validated($request);
        $proyecto = ProyectoExterno::create($data);

        return response()->json(['proyecto_externo' => ApiResources::proyectoExterno($proyecto)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $proyecto = ProyectoExterno::findOrFail($id);
        Gate::authorize('update', $proyecto);
        $proyecto->update($this->validated($request));

        return response()->json(['proyecto_externo' => ApiResources::proyectoExterno($proyecto->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $proyecto = ProyectoExterno::findOrFail($id);
        Gate::authorize('delete', $proyecto);
        $proyecto->delete();

        return response()->json(['message' => 'Proyecto externo eliminado correctamente.']);
    }

    public function sincronizar(Request $request): JsonResponse
    {
        Gate::authorize('create', ProyectoExterno::class);
        Artisan::call('app:sincronizar-fondos-gob');

        return response()->json(['message' => 'La sincronización de fondos fue ejecutada.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'institucion' => ['nullable', 'string', 'max:255'],
            'url_fuente' => ['required', 'url', 'max:255', Rule::unique('proyectos_externos', 'url_fuente')->ignore($request->route('id'))],
            'fecha_cierre' => ['nullable', 'date'],
            'estado_vigencia' => ['sometimes', 'string', 'in:abierto,cerrado,por_abrir'],
        ]);
    }
}
