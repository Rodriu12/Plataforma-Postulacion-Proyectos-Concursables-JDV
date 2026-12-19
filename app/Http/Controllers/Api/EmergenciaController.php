<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Emergencia;
use App\Models\User;
use App\Models\Voluntario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EmergenciaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Emergencia::class);
        $user = $request->user();
        $query = Emergencia::query()->with(['vecino', 'organizacion', 'voluntario']);
        if (in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            if (! $user->esAdminCentral()) {
                $query->where('organizacion_id', $user->organizacion_id);
            }
        } else {
            $query->where(function ($scoped) use ($user) {
                $scoped->whereHas('vecino', fn ($neighbors) => $neighbors->where('user_id', $user->id))
                    ->orWhereHas('voluntario', fn ($volunteers) => $volunteers->where('user_id', $user->id));
            });
        }

        $data = $request->validate([
            'estado' => ['sometimes', 'string', 'in:pendiente,en_atencion,resuelta'],
            'tipo' => ['sometimes', 'string', 'max:255'],
        ]);
        $query->when(isset($data['estado']), fn ($q) => $q->where('estado', $data['estado']))
            ->when(isset($data['tipo']), fn ($q) => $q->where('tipo', $data['tipo']));

        return response()->json([
            'emergencias' => $query->latest()->get()->map(fn (Emergencia $emergencia) => ApiResources::emergencia($emergencia)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Emergencia::class);
        $data = $request->validate([
            'tipo' => ['required', 'string', 'in:incendio,accidente,emergencia_medica,corte_servicio,delincuencia,inundacion,otro'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string', 'max:10000'],
            'organizacion_id' => ['nullable', 'integer', 'exists:organizaciones,id'],
            'evidencia' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $user = $request->user();
        $vecino = $user->vecino;
        $organizationId = $user->esAdminCentral()
            ? ($data['organizacion_id'] ?? $vecino?->user?->organizacion_id)
            : ($user->organizacion_id ?? $vecino?->user?->organizacion_id);
        abort_unless($organizationId, 422, 'Se requiere una organización para registrar la emergencia.');

        $attributes = [
            'vecino_id' => $vecino?->id,
            'organizacion_id' => $organizationId,
            'tipo' => $data['tipo'],
            'ubicacion' => $data['ubicacion'],
            'descripcion' => $data['descripcion'],
            'estado' => 'pendiente',
        ];
        if ($request->hasFile('evidencia')) {
            $attributes['evidencia'] = $request->file('evidencia')->store('emergencias', 'uploads');
        }
        $emergencia = Emergencia::create($attributes);

        return response()->json(['emergencia' => ApiResources::emergencia($emergencia)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $emergencia = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('update', $emergencia);
        $actor = $request->user();
        if ($actor->role === 'voluntario') {
            $data = $request->validate([
                'estado' => ['required', 'in:pendiente,en_atencion,resuelta'],
                'tipo' => ['prohibited'],
                'ubicacion' => ['prohibited'],
                'descripcion' => ['prohibited'],
                'voluntario_id' => ['prohibited'],
            ]);
        } elseif (in_array($actor->role, User::ROLES_DIRECTIVA, true)) {
            $data = $request->validate([
                'tipo' => ['sometimes', 'required', 'string', 'in:incendio,accidente,emergencia_medica,corte_servicio,delincuencia,inundacion,otro'],
                'ubicacion' => ['sometimes', 'required', 'string', 'max:255'],
                'descripcion' => ['sometimes', 'required', 'string', 'max:10000'],
                'estado' => ['sometimes', 'required', 'in:pendiente,en_atencion,resuelta'],
                'voluntario_id' => ['sometimes', 'nullable', 'integer', 'exists:voluntarios,id'],
            ]);
            if (array_key_exists('voluntario_id', $data) && $data['voluntario_id'] !== null) {
                $voluntario = Voluntario::findOrFail($data['voluntario_id']);
                abort_unless($voluntario->organizacion_id === $emergencia->organizacion_id, 422, 'El voluntario debe pertenecer a la misma organización.');
            }
        } else {
            $data = $request->validate([
                'tipo' => ['sometimes', 'required', 'string', 'in:incendio,accidente,emergencia_medica,corte_servicio,delincuencia,inundacion,otro'],
                'ubicacion' => ['sometimes', 'required', 'string', 'max:255'],
                'descripcion' => ['sometimes', 'required', 'string', 'max:10000'],
                'estado' => ['prohibited'],
                'voluntario_id' => ['prohibited'],
            ]);
        }
        $emergencia->update($data);

        return response()->json(['emergencia' => ApiResources::emergencia($emergencia->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $emergencia = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('delete', $emergencia);
        if ($emergencia->evidencia) {
            Storage::disk('uploads')->delete($emergencia->evidencia);
        }
        $emergencia->delete();

        return response()->json(['message' => 'Emergencia eliminada correctamente.']);
    }

    private function scopedQuery(Request $request)
    {
        $user = $request->user();
        $query = Emergencia::query()->with(['vecino', 'organizacion', 'voluntario']);
        if (in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            if (! $user->esAdminCentral()) {
                $query->where('organizacion_id', $user->organizacion_id);
            }
        } else {
            $query->where(function ($scoped) use ($user) {
                $scoped->whereHas('vecino', fn ($neighbors) => $neighbors->where('user_id', $user->id))
                    ->orWhereHas('voluntario', fn ($volunteers) => $volunteers->where('user_id', $user->id));
            });
        }

        return $query;
    }
}
