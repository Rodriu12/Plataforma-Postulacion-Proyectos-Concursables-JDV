<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DirectoryController extends Controller
{
    public function organizaciones(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizaciones = Organizacion::query()
            ->when(! $user->esAdminCentral(), fn ($query) => $query->whereKey($user->organizacion_id))
            ->orderBy('nombre')
            ->get()
            ->map(fn (Organizacion $organizacion) => ApiResources::organizacion($organizacion));

        return response()->json(['organizaciones' => $organizaciones]);
    }

    public function usuarios(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $user = $request->user();

        $usuarios = User::query()
            ->with('organizacion')
            ->when(! $user->esAdminCentral(), fn ($query) => $query->where('organizacion_id', $user->organizacion_id))
            ->orderBy('name')
            ->get()
            ->map(fn (User $model) => ApiResources::user($model));

        return response()->json(['usuarios' => $usuarios]);
    }

    public function crearUsuario(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'rut' => ['required', 'string', 'max:12', 'unique:users,rut'],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', Rule::in(['vecino', 'voluntario', 'presidente', 'secretario', 'tesorero', 'director'])],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['sometimes', 'boolean'],
            'organizacion_id' => ['nullable', 'integer', 'exists:organizaciones,id'],
        ]);

        $data['organizacion_id'] = $user->esAdminCentral()
            ? ($data['organizacion_id'] ?? null)
            : $user->organizacion_id;
        if (! $user->esAdminCentral() && blank($data['organizacion_id'])) {
            abort(403);
        }

        $model = User::create($data);
        $model->load('organizacion');

        return response()->json(['usuario' => ApiResources::user($model)], 201);
    }

    public function actualizarUsuario(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $model = User::query()
            ->when(! $actor->esAdminCentral(), fn ($query) => $query->where('organizacion_id', $actor->organizacion_id))
            ->findOrFail($id);
        Gate::authorize('update', $model);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($model->id)],
            'rut' => ['sometimes', 'nullable', 'string', 'max:12', Rule::unique('users', 'rut')->ignore($model->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'role' => ['sometimes', 'required', Rule::in(['vecino', 'voluntario', 'presidente', 'secretario', 'tesorero', 'director'])],
            'is_active' => ['sometimes', 'boolean'],
            'organizacion_id' => ['sometimes', 'nullable', 'integer', 'exists:organizaciones,id'],
        ]);

        if (! $actor->esAdminCentral()) {
            unset($data['organizacion_id']);
        }

        $model->update($data);
        $model->load('organizacion');

        return response()->json(['usuario' => ApiResources::user($model)]);
    }
}
