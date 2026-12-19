<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voluntario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VoluntarioController extends Controller
{
    public function miPerfil(Request $request): JsonResponse
    {
        $voluntario = $request->user()->voluntario;

        return response()->json(['voluntario' => $voluntario ? ApiResources::voluntario($voluntario) : null]);
    }

    public function actualizarMiPerfil(Request $request): JsonResponse
    {
        $user = $request->user();
        $voluntario = $user->voluntario;
        abort_unless($voluntario || $user->role === 'voluntario', 403);
        $data = $request->validate([
            'area_apoyo' => ['required', 'string', 'max:255'],
            'disponibilidad' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'sector' => ['nullable', 'string', 'max:255'],
        ]);

        if ($voluntario) {
            Gate::authorize('update', $voluntario);
            $voluntario->update($data);
        } else {
            $voluntario = Voluntario::create($data + [
                'user_id' => $user->id,
                'organizacion_id' => $user->organizacion_id,
                'nombre' => $user->name,
                'estado' => 'pendiente',
            ]);
        }

        return response()->json(['voluntario' => ApiResources::voluntario($voluntario->fresh())]);
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Voluntario::class);
        $user = $request->user();
        $query = Voluntario::query()->with(['user', 'organizacion']);
        if (in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            if (! $user->esAdminCentral()) {
                $query->where('organizacion_id', $user->organizacion_id);
            }
        } else {
            $query->where('user_id', $user->id);
        }
        if ($request->filled('estado')) {
            $request->validate(['estado' => ['string', 'in:pendiente,aprobado,rechazado']]);
            $query->where('estado', $request->string('estado'));
        }

        return response()->json([
            'voluntarios' => $query->orderBy('nombre')->get()->map(fn (Voluntario $voluntario) => ApiResources::voluntario($voluntario)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Voluntario::class);
        $actor = $request->user();
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'area_apoyo' => ['required', 'string', 'max:255'],
            'disponibilidad' => ['nullable', 'string', 'max:255'],
            'estado' => ['sometimes', 'in:pendiente,aprobado,rechazado'],
        ]);
        $person = User::query()->findOrFail($data['user_id']);
        abort_unless($person->role === 'voluntario', 422, 'El usuario seleccionado no tiene el rol de voluntario.');
        $organizationId = $actor->esAdminCentral() ? $person->organizacion_id : $actor->organizacion_id;
        abort_unless($person->organizacion_id === $organizationId, 403);

        $voluntario = Voluntario::updateOrCreate(
            ['user_id' => $person->id],
            [
                'organizacion_id' => $organizationId,
                'nombre' => $person->name,
                'telefono' => $person->phone,
                'area_apoyo' => $data['area_apoyo'],
                'disponibilidad' => $data['disponibilidad'] ?? null,
                'estado' => $data['estado'] ?? 'pendiente',
            ],
        );

        return response()->json(['voluntario' => ApiResources::voluntario($voluntario)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $voluntario = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('update', $voluntario);
        $data = $request->validate([
            'area_apoyo' => ['sometimes', 'required', 'string', 'max:255'],
            'disponibilidad' => ['sometimes', 'nullable', 'string', 'max:255'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:30'],
            'sector' => ['sometimes', 'nullable', 'string', 'max:255'],
            'estado' => ['sometimes', 'required', 'in:pendiente,aprobado,rechazado'],
        ]);

        if (! in_array($request->user()->role, User::ROLES_DIRECTIVA, true)) {
            unset($data['estado']);
        }
        $voluntario->update($data);

        return response()->json(['voluntario' => ApiResources::voluntario($voluntario->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $voluntario = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('delete', $voluntario);
        $voluntario->delete();

        return response()->json(['message' => 'Voluntario eliminado correctamente.']);
    }

    private function scopedQuery(Request $request)
    {
        $user = $request->user();

        return Voluntario::query()
            ->with(['user', 'organizacion'])
            ->when(! $user->esAdminCentral() && in_array($user->role, User::ROLES_DIRECTIVA, true), fn ($query) => $query->where('organizacion_id', $user->organizacion_id))
            ->when(! in_array($user->role, User::ROLES_DIRECTIVA, true), fn ($query) => $query->where('user_id', $user->id));
    }
}
