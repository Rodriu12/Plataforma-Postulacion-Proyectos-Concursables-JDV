<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reunion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReunionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Reunion::class);
        $query = $this->scopedQuery($request);
        $data = $request->validate(['estado' => ['sometimes', 'in:programada,realizada,cancelada']]);
        if (isset($data['estado'])) {
            $query->where('estado', $data['estado']);
        }

        return response()->json([
            'reuniones' => $query->orderByDesc('fecha_hora')->get()->map(fn (Reunion $reunion) => ApiResources::reunion($reunion)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Reunion::class);
        $actor = $request->user();
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'fecha_hora' => ['required', 'date'],
            'lugar' => ['required', 'string', 'max:255'],
            'estado' => ['sometimes', 'in:programada,realizada,cancelada'],
            'organizacion_id' => ['nullable', 'integer', 'exists:organizaciones,id'],
        ]);
        $organizationId = $actor->esAdminCentral()
            ? ($data['organizacion_id'] ?? null)
            : $actor->organizacion_id;
        abort_unless($organizationId, 422, 'Se requiere una organización para crear la reunión.');
        unset($data['organizacion_id']);
        $reunion = Reunion::create($data + [
            'organizacion_id' => $organizationId,
            'user_id' => $actor->id,
        ]);

        return response()->json(['reunion' => ApiResources::reunion($reunion)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $reunion = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('update', $reunion);
        $data = $request->validate([
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'fecha_hora' => ['sometimes', 'required', 'date'],
            'lugar' => ['sometimes', 'required', 'string', 'max:255'],
            'estado' => ['sometimes', 'required', 'in:programada,realizada,cancelada'],
        ]);
        $reunion->update($data);

        return response()->json(['reunion' => ApiResources::reunion($reunion->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $reunion = $this->scopedQuery($request)->findOrFail($id);
        Gate::authorize('delete', $reunion);
        $reunion->delete();

        return response()->json(['message' => 'Reunión eliminada correctamente.']);
    }

    private function scopedQuery(Request $request)
    {
        $user = $request->user();

        return Reunion::query()
            ->with(['organizacion', 'convocadaPor'])
            ->when(! $user->esAdminCentral(), fn ($query) => $query->where('organizacion_id', $user->organizacion_id));
    }
}
