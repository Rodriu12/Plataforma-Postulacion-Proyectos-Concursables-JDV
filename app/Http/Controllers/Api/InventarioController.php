<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\InventarioPrestamo;
use App\Models\Proyecto;
use App\Models\Vecino;
use App\Models\Voluntario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InventarioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', InventarioItem::class);

        return response()->json([
            'items' => $this->itemsQuery($request)->orderBy('nombre')->get()->map(fn (InventarioItem $item) => ApiResources::inventarioItem($item)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', InventarioItem::class);
        $actor = $request->user();
        $data = $this->validateItem($request, true);
        $organizationId = $actor->esAdminCentral() ? ($data['organizacion_id'] ?? null) : $actor->organizacion_id;
        abort_unless($organizationId, 422, 'Se requiere una organización para crear el artículo.');
        $this->assertProjectInOrganization($data['proyecto_id'] ?? null, $organizationId);

        $item = InventarioItem::create([
            ...$data,
            'organizacion_id' => $organizationId,
            'cantidad_total' => $data['cantidad_total'] ?? 0,
        ]);

        return response()->json(['item' => ApiResources::inventarioItem($item)], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->itemsQuery($request)->findOrFail($id);
        Gate::authorize('update', $item);
        $data = $this->validateItem($request, false);
        unset($data['organizacion_id'], $data['cantidad_total']);
        if (array_key_exists('proyecto_id', $data)) {
            $this->assertProjectInOrganization($data['proyecto_id'], $item->organizacion_id);
        }
        $item->update($data);

        return response()->json(['item' => ApiResources::inventarioItem($item->fresh())]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $item = $this->itemsQuery($request)->findOrFail($id);
        Gate::authorize('delete', $item);
        abort_if($item->prestamos()->whereIn('estado', ['prestado', 'atrasado'])->exists(), 422, 'No se puede eliminar un artículo con préstamos activos.');
        $item->delete();

        return response()->json(['message' => 'Artículo eliminado correctamente.']);
    }

    public function movimientos(Request $request, int $id): JsonResponse
    {
        $item = $this->findItem($request, $id);
        Gate::authorize('view', $item);

        return response()->json([
            'movimientos' => $item->movimientos()->with('usuario')->latest('fecha')->get()->map(fn (InventarioMovimiento $row) => ApiResources::movimiento($row)),
        ]);
    }

    public function crearMovimiento(Request $request, int $id): JsonResponse
    {
        $item = $this->findItem($request, $id);
        Gate::authorize('create', InventarioMovimiento::class);
        $data = $request->validate([
            'tipo' => ['required', 'in:entrada,salida,ajuste'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        [$movimiento, $item] = DB::transaction(function () use ($item, $data) {
            $locked = InventarioItem::query()->lockForUpdate()->findOrFail($item->id);
            if ($data['tipo'] === 'salida') {
                abort_if($data['cantidad'] > $locked->cantidad_disponible, 422, 'La cantidad supera el stock disponible.');
            }
            $row = $locked->movimientos()->create($data + ['user_id' => auth()->id()]);

            return [$row, $locked->fresh()];
        });

        Gate::authorize('view', $item);

        return response()->json([
            'movimiento' => ApiResources::movimiento($movimiento),
            'item' => ApiResources::inventarioItem($item),
        ], 201);
    }

    public function eliminarMovimiento(Request $request, int $itemId, int $movimientoId): JsonResponse
    {
        $item = $this->findItem($request, $itemId);
        $row = $item->movimientos()->findOrFail($movimientoId);
        Gate::authorize('delete', $row);
        $delta = $row->tipo === 'entrada' || $row->tipo === 'ajuste' ? -$row->cantidad : $row->cantidad;
        abort_if($item->cantidad_total + $delta < $item->cantidad_prestada, 422, 'El movimiento no se puede eliminar porque el stock está prestado.');

        DB::transaction(fn () => $row->delete());

        return response()->json(['message' => 'Movimiento eliminado correctamente.']);
    }

    public function prestamos(Request $request, int $id): JsonResponse
    {
        $item = $this->findItem($request, $id);
        Gate::authorize('view', $item);

        return response()->json([
            'prestamos' => $item->prestamos()->with(['vecino', 'voluntario'])->latest('fecha_prestamo')->get()->map(fn (InventarioPrestamo $row) => ApiResources::prestamo($row)),
        ]);
    }

    public function crearPrestamo(Request $request, int $id): JsonResponse
    {
        $item = $this->findItem($request, $id);
        Gate::authorize('create', InventarioPrestamo::class);
        $data = $request->validate([
            'vecino_id' => ['nullable', 'required_without:voluntario_id', 'integer', 'exists:vecinos,id'],
            'voluntario_id' => ['nullable', 'required_without:vecino_id', 'integer', 'exists:voluntarios,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
            'fecha_devolucion_esperada' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if(! empty($data['vecino_id']) && ! empty($data['voluntario_id']), 422, 'Indica un vecino o un voluntario, no ambos.');

        if (! empty($data['vecino_id'])) {
            $vecino = Vecino::with('user')->findOrFail($data['vecino_id']);
            abort_unless($vecino->user?->organizacion_id === $item->organizacion_id, 422, 'El vecino debe pertenecer a la misma organización.');
        }
        if (! empty($data['voluntario_id'])) {
            $voluntario = Voluntario::findOrFail($data['voluntario_id']);
            abort_unless($voluntario->organizacion_id === $item->organizacion_id, 422, 'El voluntario debe pertenecer a la misma organización.');
        }

        [$prestamo, $item] = DB::transaction(function () use ($item, $data) {
            $locked = InventarioItem::query()->lockForUpdate()->findOrFail($item->id);
            abort_if($data['cantidad'] > $locked->cantidad_disponible, 422, 'La cantidad supera el stock disponible.');
            $row = $locked->prestamos()->create($data + [
                'fecha_prestamo' => today(),
                'estado' => 'prestado',
            ]);

            return [$row, $locked->fresh()];
        });
        Gate::authorize('view', $item);

        return response()->json([
            'prestamo' => ApiResources::prestamo($prestamo),
            'item' => ApiResources::inventarioItem($item),
        ], 201);
    }

    public function actualizarPrestamo(Request $request, int $itemId, int $prestamoId): JsonResponse
    {
        $item = $this->findItem($request, $itemId);
        $prestamo = $item->prestamos()->findOrFail($prestamoId);
        Gate::authorize('update', $prestamo);
        $data = $request->validate([
            'estado' => ['sometimes', 'required', 'in:prestado,devuelto,atrasado'],
            'fecha_devolucion_real' => ['sometimes', 'nullable', 'date'],
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);
        $prestamo->update($data);
        $prestamo->load(['vecino', 'voluntario']);

        return response()->json([
            'prestamo' => ApiResources::prestamo($prestamo),
            'item' => ApiResources::inventarioItem($item->fresh()),
        ]);
    }

    public function eliminarPrestamo(Request $request, int $itemId, int $prestamoId): JsonResponse
    {
        $item = $this->findItem($request, $itemId);
        $prestamo = $item->prestamos()->findOrFail($prestamoId);
        Gate::authorize('delete', $prestamo);
        $prestamo->delete();

        return response()->json(['message' => 'Préstamo eliminado correctamente.']);
    }

    private function validateItem(Request $request, bool $creating): array
    {
        $rules = [
            'nombre' => [$creating ? 'required' : 'sometimes|required', 'string', 'max:255'],
            'categoria' => [$creating ? 'required' : 'sometimes|required', 'string', 'in:mobiliario,herramientas,materiales,equipamiento,otro'],
            'proyecto_id' => ['sometimes', 'nullable', 'integer', 'exists:proyectos,id'],
            'unidad' => ['sometimes', 'required', 'string', 'max:50'],
            'cantidad_total' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'ubicacion' => ['sometimes', 'nullable', 'string', 'max:255'],
            'estado' => ['sometimes', 'in:disponible,agotado,de_baja'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'organizacion_id' => ['sometimes', 'nullable', 'integer', 'exists:organizaciones,id'],
        ];

        return $request->validate($rules);
    }

    private function assertProjectInOrganization(?int $projectId, int $organizationId): void
    {
        if ($projectId !== null) {
            abort_unless(Proyecto::whereKey($projectId)->where('organizacion_id', $organizationId)->exists(), 422, 'El proyecto debe pertenecer a la misma organización.');
        }
    }

    private function itemsQuery(Request $request)
    {
        $user = $request->user();

        return InventarioItem::query()
            ->with('proyecto')
            ->when(! $user->esAdminCentral(), fn ($query) => $query->where('organizacion_id', $user->organizacion_id));
    }

    private function findItem(Request $request, int $id): InventarioItem
    {
        return $this->itemsQuery($request)->findOrFail($id);
    }
}
