<?php

namespace App\Providers;

use App\Auth\TabSessionGuard;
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
use App\Observers\AuditModelObserver;
use App\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::extend('tab-session', function ($app, string $name, array $config): TabSessionGuard {
            $guard = new TabSessionGuard(
                $name,
                $app['auth']->createUserProvider($config['provider'] ?? null),
                $app['session.store'],
                rehashOnLogin: $app['config']->get('hashing.rehash_on_login', true),
                timeboxDuration: $app['config']->get('auth.timebox_duration', 200000),
                hashKey: $app['config']->get('app.key'),
            );

            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            if (isset($config['remember'])) {
                $guard->setRememberDuration($config['remember']);
            }

            return $guard;
        });

        foreach ([
            User::class,
            Vecino::class,
            Emergencia::class,
            Voluntario::class,
            Reunion::class,
            Proyecto::class,
            ProyectoExterno::class,
            Organizacion::class,
            InventarioItem::class,
            InventarioMovimiento::class,
            InventarioPrestamo::class,
        ] as $model) {
            $model::observe(AuditModelObserver::class);
        }

        Event::listen(Login::class, function (Login $event): void {
            app(AuditService::class)->record(
                action: 'login',
                module: 'seguridad',
                subject: $event->user instanceof \Illuminate\Database\Eloquent\Model
                    ? $event->user
                    : null,
                description: 'Inicio de sesión correcto.',
                actor: $event->user instanceof \Illuminate\Database\Eloquent\Model
                    ? $event->user
                    : null,
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            app(AuditService::class)->record(
                action: 'logout',
                module: 'seguridad',
                subject: $event->user instanceof \Illuminate\Database\Eloquent\Model
                    ? $event->user
                    : null,
                description: 'Cierre de sesión.',
                actor: $event->user instanceof \Illuminate\Database\Eloquent\Model
                    ? $event->user
                    : null,
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $email = is_string($event->credentials['email'] ?? null)
                ? $event->credentials['email']
                : 'correo desconocido';

            app(AuditService::class)->record(
                action: 'login_failed',
                module: 'seguridad',
                description: "Intento fallido de inicio de sesión para {$email}.",
                status: 'error',
            );
        });
    }
}
