<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProyectoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAnyApi', Proyecto::class);
        $query = $this->scopedQuery($request);
        $data = $request->validate([
            'estado' => ['sometimes', 'in:borrador,en_postulacion,adjudicado,rechazado,en_ejecucion,rendido'],
        ]);
        if (isset($data['estado'])) {
            $query->where('estado', $data['estado']);
        }

        return response()->json([
            'proyectos' => $query->orderByDesc('created_at')->get()->map(fn (Proyecto $proyecto) => ApiResources::proyecto($proyecto)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Proyecto::class);
        $actor = $request->user();
        $data = $this->validated($request, true);
        $organizationId = $actor->esAdminCentral() ? $data['organizacion_id'] : $actor->organizacion_id;
        abort_unless($organizationId, 422, 'Se requiere una organización para crear el proyecto.');
        unset($data['organizacion_id']);
        $proyecto = Proyecto::create($data + ['organizacion_id' => $organizationId]);

        return response()->json(['proyecto' => ApiResources::proyecto($proyecto)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $proyecto = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('update', $proyecto);
        $data = $this->validated($request, false);
        unset($data['organizacion_id']);
        $proyecto->update($data);

        return response()->json(['proyecto' => ApiResources::proyecto($proyecto->fresh())]);
    }

    public function subirImagen(Request $request, int $id): JsonResponse
    {
        $proyecto = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('update', $proyecto);
        $data = $request->validate(['imagen_terreno' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);

        if ($proyecto->imagen_terreno) {
            Storage::disk('uploads')->delete($proyecto->imagen_terreno);
        }
        $proyecto->imagen_terreno = $data['imagen_terreno']->store('proyectos', 'uploads');
        $proyecto->save();

        return response()->json(['proyecto' => ApiResources::proyecto($proyecto)]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $proyecto = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('delete', $proyecto);
        if ($proyecto->imagen_terreno) {
            Storage::disk('uploads')->delete($proyecto->imagen_terreno);
        }
        $proyecto->delete();

        return response()->json(['message' => 'Proyecto eliminado correctamente.']);
    }

    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'titulo' => [$creating ? 'required' : 'sometimes|required', 'string', 'max:255'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'fuente_financiamiento' => ['sometimes', 'nullable', 'string', 'max:255'],
            'monto_solicitado' => [$creating ? 'sometimes' : 'sometimes', 'integer', 'min:0'],
            'monto_adjudicado' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'estado' => ['sometimes', 'in:borrador,en_postulacion,adjudicado,rechazado,en_ejecucion,rendido'],
            'fecha_postulacion' => ['sometimes', 'nullable', 'date'],
            'fecha_adjudicacion' => ['sometimes', 'nullable', 'date'],
            'organizacion_id' => [
                $creating && $request->user()->esAdminCentral() ? 'required' : 'sometimes',
                'integer',
                'exists:organizaciones,id',
            ],
        ];
        $data = $request->validate($rules);

        if ($creating && ! array_key_exists('monto_solicitado', $data)) {
            $data['monto_solicitado'] = 0;
        }

        return $data;
    }

    private function scopedQuery(Request $request)
    {
        $user = $request->user();

        return Proyecto::query()
            ->with('organizacion')
            ->when(! $user->esAdminCentral(), fn ($query) => $query->where('organizacion_id', $user->organizacion_id));
    }
}
