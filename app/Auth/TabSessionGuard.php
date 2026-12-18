<?php

namespace App\Auth;

use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Request;

class TabSessionGuard extends SessionGuard
{
    public const TAB_HEADER = 'X-Tab-ID';

    public const TAB_QUERY = 'tab_token';

    public static function tabIdFromRequest(Request $request): ?string
    {
        $tabId = $request->headers->get(self::TAB_HEADER);

        if (is_string($tabId)
            && preg_match('/^[A-Za-z0-9_-]{16,128}$/', $tabId)) {
            return $tabId;
        }

        $token = $request->query->get(self::TAB_QUERY);

        if (! is_string($token)
            || ! preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return null;
        }

        $tabId = Cache::get('tab-session-token:'.$token);

        return is_string($tabId)
            && preg_match('/^[A-Za-z0-9_-]{16,128}$/', $tabId)
            ? $tabId
            : null;
    }

    public function getName(): string
    {
        return parent::getName().$this->tabSuffix();
    }

    public function getRecallerName(): string
    {
        return parent::getRecallerName().$this->tabSuffix();
    }

    public function getPasswordHashName(): string
    {
        return 'password_hash_'.$this->name.$this->tabSuffix();
    }

    public function login(Authenticatable $user, $remember = false): void
    {
        parent::login($user, $remember);

        $this->session->remove('password_hash_'.$this->name);

        if ($passwordHash = $user->getAuthPassword()) {
            $this->session->put(
                $this->getPasswordHashName(),
                $this->hashPasswordForCookie($passwordHash),
            );
        }
    }

    protected function updateSession($id): void
    {
        $this->session->put($this->getName(), $id);
        $this->session->migrate(true);
    }

    protected function clearUserDataFromStorage(): void
    {
        parent::clearUserDataFromStorage();

        $this->session->remove($this->getPasswordHashName());
    }

    private function tabSuffix(): string
    {
        $tabId = $this->request
            ? self::tabIdFromRequest($this->request)
            : null;

        return $tabId !== null
            ? '_'.substr(hash('sha256', $tabId), 0, 32)
            : '';
    }
}
