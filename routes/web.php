<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Models\Vecino;
use App\Auth\TabSessionGuard;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request as HttpRequest;
use App\Services\AuditService;

Route::get('/', function () {
    return view('welcome');
});
Route::post('/tab-session/token', function (HttpRequest $request) {
    $tabId = TabSessionGuard::tabIdFromRequest($request);

    abort_unless($tabId !== null, 400);

    $token = Str::random(64);
    Cache::put('tab-session-token:'.$token, $tabId, now()->addHours(2));

    return response()->json(['token' => $token]);
})->middleware('web')->withoutMiddleware(VerifyCsrfToken::class);
Route::redirect('/register', '/admin/login');
Route::get('/vecinos/{id}/certificado', function ($id) {
    $vecino = Vecino::with('user.organizacion')->findOrFail($id);
    $usuario = Auth::user();

    $esDueno = $vecino->user_id === $usuario->id;
    $esAdminCentral = $usuario->esAdminCentral();
    $esDirectivaDeSuOrganizacion = in_array($usuario->role, User::ROLES_DIRECTIVA)
        && $vecino->user?->organizacion_id === $usuario->organizacion_id;

    if (! $esDueno && ! $esAdminCentral && ! $esDirectivaDeSuOrganizacion) {
        abort(403, 'No tienes permiso para descargar este certificado.');
    }

    if ($vecino->estado !== 'aprobado') {
        abort(403, 'El certificado de este vecino aún no está aprobado.');
    }

    $organizacion = $vecino->user?->organizacion;
    $nombreOrganizacion = $organizacion?->nombre
        ?: 'Junta de Vecinos ' . ($vecino->sector ?: 'Comunidad');
    $sectorOrganizacion = $organizacion?->sector;

    $pdf = Pdf::loadView('pdf.certificado-residencia', [
        'vecino' => $vecino,
        'organizacion' => $organizacion,
        'nombreOrganizacion' => $nombreOrganizacion,
        'sectorOrganizacion' => $sectorOrganizacion,
        'comuna' => 'Yumbel',
    ])->setPaper('a4', 'portrait');

    app(AuditService::class)->record(
        action: 'downloaded',
        module: 'vecinos',
        subject: $vecino,
        description: 'Descargó el certificado de residencia.',
    );

    return $pdf->download('Certificado-Residencia-' . $vecino->rut . '.pdf');
})->middleware('auth')->name('vecino.certificado');
Route::post('/admin/proyectos-externos/actualizar-fondos', function () {
    abort_unless(Auth::check(), 403);

    Artisan::call('app:sincronizar-fondos-gob');

    return redirect()->back()->with('status', 'Los fondos se actualizaron correctamente.');
})->middleware('auth')->name('proyectos.externos.actualizar');

Route::get('/salir', function () {
    Auth::logout();

    return redirect('/');
});
