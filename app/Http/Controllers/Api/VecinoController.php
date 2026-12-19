<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vecino;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class VecinoController extends Controller
{
    public function miPerfil(Request $request): JsonResponse
    {
        $vecino = $request->user()->vecino;
        abort_unless($vecino, 404);

        return response()->json(['vecino' => ApiResources::vecino($vecino)]);
    }

    public function actualizarMiPerfil(Request $request): JsonResponse
    {
        $vecino = $request->user()->vecino;
        abort_unless($vecino, 404);
        Gate::authorize('update', $vecino);

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'direccion' => ['required', 'string', 'max:255'],
            'sector' => ['required', 'string', 'max:255'],
        ]);
        $vecino->update($data);

        return response()->json(['vecino' => ApiResources::vecino($vecino->fresh())]);
    }

    public function subirComprobante(Request $request): JsonResponse
    {
        $vecino = $request->user()->vecino;
        abort_unless($vecino, 404);
        Gate::authorize('update', $vecino);
        $data = $request->validate([
            'comprobante' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        if ($vecino->comprobante_domicilio) {
            Storage::disk('uploads')->delete($vecino->comprobante_domicilio);
        }

        $vecino->comprobante_domicilio = $data['comprobante']->store('comprobantes-domicilio', 'uploads');
        $vecino->save();

        return response()->json(['vecino' => ApiResources::vecino($vecino)]);
    }

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Vecino::class);
        $user = $request->user();
        $query = Vecino::query()->with('user.organizacion');

        if (in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            if (! $user->esAdminCentral()) {
                $query->whereHas('user', fn ($users) => $users->where('organizacion_id', $user->organizacion_id));
            }
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('estado')) {
            $request->validate(['estado' => ['string', 'in:pendiente,aprobado,rechazado']]);
            $query->where('estado', $request->string('estado'));
        }

        return response()->json([
            'vecinos' => $query->orderBy('nombre')->get()->map(fn (Vecino $vecino) => ApiResources::vecino($vecino)),
        ]);
    }

    public function actualizar(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $query = Vecino::query()->with('user');
        if (! $actor->esAdminCentral() && in_array($actor->role, User::ROLES_DIRECTIVA, true)) {
            $query->whereHas('user', fn ($users) => $users->where('organizacion_id', $actor->organizacion_id));
        } elseif (! in_array($actor->role, User::ROLES_DIRECTIVA, true)) {
            $query->where('user_id', $actor->id);
        }
        $vecino = $query->findOrFail($id);
        Gate::authorize('update', $vecino);

        $esDirectiva = in_array($actor->role, User::ROLES_DIRECTIVA, true);
        $rules = [
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:20'],
            'direccion' => ['sometimes', 'required', 'string', 'max:255'],
            'sector' => ['sometimes', 'required', 'string', 'max:255'],
        ];
        if ($esDirectiva) {
            $rules['rut'] = ['sometimes', 'nullable', 'string', 'max:12', 'unique:vecinos,rut,'.$vecino->id];
            $rules['estado'] = ['sometimes', 'required', 'in:pendiente,aprobado,rechazado'];
        }

        $vecino->update($request->validate($rules));

        return response()->json(['vecino' => ApiResources::vecino($vecino->fresh())]);
    }

    public function comprobante(Request $request, int $id)
    {
        $vecino = $this->visibleVecino($request, $id);
        Gate::authorize('view', $vecino);
        abort_unless($vecino->comprobante_domicilio && Storage::disk('uploads')->exists($vecino->comprobante_domicilio), 404);

        return Storage::disk('uploads')->download($vecino->comprobante_domicilio);
    }

    public function certificado(Request $request, int $id)
    {
        $vecino = $this->visibleVecino($request, $id);
        Gate::authorize('view', $vecino);
        abort_unless($vecino->estado === 'aprobado', 403, 'El certificado aún no está disponible.');

        $organizacion = $vecino->user?->organizacion;
        $pdf = Pdf::loadView('pdf.certificado-residencia', [
            'vecino' => $vecino,
            'organizacion' => $organizacion,
            'nombreOrganizacion' => $organizacion?->nombre ?: 'Junta de Vecinos '.($vecino->sector ?: 'Comunidad'),
            'sectorOrganizacion' => $organizacion?->sector,
            'comuna' => 'Yumbel',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('Certificado-Residencia-'.$vecino->rut.'.pdf');
    }

    private function visibleVecino(Request $request, int $id): Vecino
    {
        $user = $request->user();
        $query = Vecino::query()->with('user.organizacion');
        if (! $user->esAdminCentral() && in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            $query->whereHas('user', fn ($users) => $users->where('organizacion_id', $user->organizacion_id));
        } elseif (! in_array($user->role, User::ROLES_DIRECTIVA, true)) {
            $query->where('user_id', $user->id);
        }

        return $query->findOrFail($id);
    }
}
