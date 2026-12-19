<?php

namespace App\Http\Controllers\Api;

use App\Models\Emergencia;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\InventarioPrestamo;
use App\Models\Organizacion;
use App\Models\Proyecto;
use App\Models\ProyectoExterno;
use App\Models\Reunion;
use App\Models\User;
use App\Models\Vecino;
use App\Models\Voluntario;
use Illuminate\Support\Facades\Storage;

final class ApiResources
{
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'organizacion_id' => $user->organizacion_id,
            'is_active' => (bool) $user->is_active,
            'rut' => $user->rut,
            'phone' => $user->phone,
            'avatar_url' => $user->avatarUrl(),
            'es_directiva' => in_array($user->role, User::ROLES_DIRECTIVA, true),
            'es_admin_central' => $user->esAdminCentral(),
            'puede_gestionar_usuarios' => in_array($user->role, User::ROLES_GESTION_USUARIOS, true),
            'organizacion' => $user->organizacion ? self::organizacion($user->organizacion) : null,
        ];
    }

    public static function organizacion(Organizacion $organizacion): array
    {
        return [
            'id' => $organizacion->id,
            'nombre' => $organizacion->nombre,
            'rut_juridico' => $organizacion->rut_juridico,
            'sector' => $organizacion->sector,
            'fecha_constitucion' => $organizacion->fecha_constitucion,
        ];
    }

    public static function vecino(Vecino $vecino): array
    {
        $vecino->loadMissing('user.organizacion');
        $path = $vecino->comprobante_domicilio;

        return [
            'id' => $vecino->id,
            'user_id' => $vecino->user_id,
            'organizacion_id' => $vecino->user?->organizacion_id,
            'nombre' => $vecino->nombre,
            'email' => $vecino->user?->email,
            'rut' => $vecino->rut,
            'telefono' => $vecino->telefono,
            'direccion' => $vecino->direccion,
            'sector' => $vecino->sector,
            'estado' => $vecino->estado,
            'comprobante_domicilio' => $path,
            'comprobante_url' => $path && Storage::disk('uploads')->exists($path)
                ? url('/api/vecinos/'.$vecino->id.'/comprobante')
                : null,
            'comprobante_validado' => $vecino->comprobante_validado,
            'comprobante_validado_at' => $vecino->comprobante_validado_at,
            'comprobante_motivo' => $vecino->comprobante_motivo,
            'certificado_disponible' => $vecino->estado === 'aprobado',
        ];
    }

    public static function voluntario(Voluntario $voluntario): array
    {
        $voluntario->loadMissing(['user', 'organizacion']);

        return [
            'id' => $voluntario->id,
            'user_id' => $voluntario->user_id,
            'organizacion_id' => $voluntario->organizacion_id,
            'organizacion_nombre' => $voluntario->organizacion?->nombre,
            'nombre' => $voluntario->nombre,
            'email' => $voluntario->user?->email,
            'telefono' => $voluntario->telefono,
            'sector' => $voluntario->sector,
            'area_apoyo' => $voluntario->area_apoyo,
            'disponibilidad' => $voluntario->disponibilidad,
            'estado' => $voluntario->estado,
        ];
    }

    public static function emergencia(Emergencia $emergencia): array
    {
        $emergencia->loadMissing(['vecino', 'organizacion', 'voluntario']);
        $path = $emergencia->evidencia;

        return [
            'id' => $emergencia->id,
            'vecino_id' => $emergencia->vecino_id,
            'vecino_nombre' => $emergencia->vecino?->nombre,
            'organizacion_id' => $emergencia->organizacion_id,
            'organizacion_nombre' => $emergencia->organizacion?->nombre,
            'voluntario_id' => $emergencia->voluntario_id,
            'voluntario_nombre' => $emergencia->voluntario?->nombre,
            'tipo' => $emergencia->tipo,
            'descripcion' => $emergencia->descripcion,
            'ubicacion' => $emergencia->ubicacion,
            'evidencia' => $path,
            'evidencia_url' => $path && Storage::disk('uploads')->exists($path) ? Storage::disk('uploads')->url($path) : null,
            'estado' => $emergencia->estado,
            'created_at' => $emergencia->created_at,
        ];
    }

    public static function reunion(Reunion $reunion): array
    {
        $reunion->loadMissing(['organizacion', 'convocadaPor']);

        return [
            'id' => $reunion->id,
            'organizacion_id' => $reunion->organizacion_id,
            'organizacion_nombre' => $reunion->organizacion?->nombre,
            'user_id' => $reunion->user_id,
            'convocada_por' => $reunion->convocadaPor?->name,
            'titulo' => $reunion->titulo,
            'descripcion' => $reunion->descripcion,
            'fecha_hora' => $reunion->fecha_hora,
            'lugar' => $reunion->lugar,
            'estado' => $reunion->estado,
        ];
    }

    public static function proyecto(Proyecto $proyecto): array
    {
        $proyecto->loadMissing('organizacion');
        $path = $proyecto->imagen_terreno;

        return [
            'id' => $proyecto->id,
            'organizacion_id' => $proyecto->organizacion_id,
            'organizacion_nombre' => $proyecto->organizacion?->nombre,
            'titulo' => $proyecto->titulo,
            'descripcion' => $proyecto->descripcion,
            'imagen_terreno' => $path,
            'imagen_terreno_url' => $path && Storage::disk('uploads')->exists($path) ? Storage::disk('uploads')->url($path) : null,
            'fuente_financiamiento' => $proyecto->fuente_financiamiento,
            'monto_solicitado' => $proyecto->monto_solicitado,
            'monto_adjudicado' => $proyecto->monto_adjudicado,
            'estado' => $proyecto->estado,
            'fecha_postulacion' => $proyecto->fecha_postulacion,
            'fecha_adjudicacion' => $proyecto->fecha_adjudicacion,
        ];
    }

    public static function proyectoExterno(ProyectoExterno $proyecto): array
    {
        return [
            'id' => $proyecto->id,
            'titulo' => $proyecto->titulo,
            'descripcion' => $proyecto->descripcion,
            'institucion' => $proyecto->institucion,
            'url_fuente' => $proyecto->url_fuente,
            'fecha_cierre' => $proyecto->fecha_cierre,
            'estado_vigencia' => $proyecto->estado_vigencia,
        ];
    }

    public static function inventarioItem(InventarioItem $item): array
    {
        $item->loadMissing('proyecto');

        return [
            'id' => $item->id,
            'organizacion_id' => $item->organizacion_id,
            'proyecto_id' => $item->proyecto_id,
            'proyecto_titulo' => $item->proyecto?->titulo,
            'nombre' => $item->nombre,
            'categoria' => $item->categoria,
            'descripcion' => $item->descripcion,
            'unidad' => $item->unidad,
            'cantidad_total' => $item->cantidad_total,
            'cantidad_prestada' => $item->cantidad_prestada,
            'cantidad_disponible' => $item->cantidad_disponible,
            'ubicacion' => $item->ubicacion,
            'estado' => $item->estado,
        ];
    }

    public static function movimiento(InventarioMovimiento $movimiento): array
    {
        $movimiento->loadMissing('usuario');

        return [
            'id' => $movimiento->id,
            'inventario_item_id' => $movimiento->inventario_item_id,
            'user_id' => $movimiento->user_id,
            'usuario_nombre' => $movimiento->usuario?->name,
            'tipo' => $movimiento->tipo,
            'cantidad' => $movimiento->cantidad,
            'motivo' => $movimiento->motivo,
            'observaciones' => $movimiento->observaciones,
            'fecha' => $movimiento->fecha,
        ];
    }

    public static function prestamo(InventarioPrestamo $prestamo): array
    {
        $prestamo->loadMissing(['vecino', 'voluntario']);

        return [
            'id' => $prestamo->id,
            'inventario_item_id' => $prestamo->inventario_item_id,
            'vecino_id' => $prestamo->vecino_id,
            'vecino_nombre' => $prestamo->vecino?->nombre,
            'voluntario_id' => $prestamo->voluntario_id,
            'voluntario_nombre' => $prestamo->voluntario?->nombre,
            'cantidad' => $prestamo->cantidad,
            'fecha_prestamo' => $prestamo->fecha_prestamo,
            'fecha_devolucion_esperada' => $prestamo->fecha_devolucion_esperada,
            'fecha_devolucion_real' => $prestamo->fecha_devolucion_real,
            'estado' => $prestamo->estado,
            'observaciones' => $prestamo->observaciones,
        ];
    }
}
