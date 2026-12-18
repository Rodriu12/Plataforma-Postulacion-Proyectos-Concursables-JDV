<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Http\Middleware\AuthenticateSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TabAuthenticateSession extends AuthenticateSession
{
    public function handle($request, Closure $next): Response
    {
        if (! $request->hasSession()
            || ! $request->user()
            || ! $request->user()->getAuthPassword()) {
            return $next($request);
        }

        if ($this->guard()->viaRemember()) {
            $passwordHashFromCookie = explode(
                '|',
                $request->cookies->get($this->guard()->getRecallerName()),
            )[2] ?? null;

            if (! $passwordHashFromCookie
                || ! $this->validatePasswordHash(
                    $request->user()->getAuthPassword(),
                    $passwordHashFromCookie,
                )) {
                $this->logout($request);
            }
        }

        $passwordHashName = $this->guard()->getPasswordHashName();

        if (! $request->session()->has($passwordHashName)) {
            $this->storePasswordHashInSession($request);
        }

        $sessionPasswordHash = $request->session()->get($passwordHashName);

        if (! $this->validatePasswordHash(
            $request->user()->getAuthPassword(),
            $sessionPasswordHash,
        )) {
            $this->logout($request);
        }

        return tap($next($request), function () use ($request): void {
            if (! is_null($this->guard()->user())) {
                $this->storePasswordHashInSession($request);
            }
        });
    }

    protected function storePasswordHashInSession($request): void
    {
        if (! $request->user()) {
            return;
        }

        $passwordHash = $request->user()->getAuthPassword();

        $passwordHash = $this->guard()->hashPasswordForCookie($passwordHash);

        $request->session()->put([
            $this->guard()->getPasswordHashName() => $passwordHash,
        ]);
    }

}
