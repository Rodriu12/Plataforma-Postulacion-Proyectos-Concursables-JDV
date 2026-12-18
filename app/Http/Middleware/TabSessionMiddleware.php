<?php

namespace App\Http\Middleware;

use App\Auth\TabSessionGuard;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class TabSessionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $tabId = TabSessionGuard::tabIdFromRequest($request);
        $tabToken = $request->query->get(TabSessionGuard::TAB_QUERY);
        $response = $next($request);

        if ($tabId === null
            || ! is_string($tabToken)
            || ! preg_match('/^[A-Za-z0-9]{64}$/', $tabToken)) {
            return $response;
        }

        if ($response instanceof RedirectResponse) {
            $response->setTargetUrl(
                $this->appendTabToken(
                    $response->getTargetUrl(),
                    $tabToken,
                    $request,
                ),
            );
        }

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $this->appendToRedirects($data, $tabToken, $request);
            $response->setData($data);
        }

        return $response;
    }

    private function appendToRedirects(
        array &$data,
        string $tabToken,
        Request $request,
    ): void {
        foreach ($data as $key => &$value) {
            if ($key === 'redirect' && is_string($value)) {
                $value = $this->appendTabToken($value, $tabToken, $request);
            } elseif (is_array($value)) {
                $this->appendToRedirects($value, $tabToken, $request);
            }
        }
    }

    private function appendTabToken(
        string $url,
        string $tabToken,
        Request $request,
    ): string {
        $parts = parse_url($url);

        if ($parts === false) {
            return $url;
        }

        if (isset($parts['host'])) {
            $origin = $request->getSchemeAndHttpHost();
            $urlOrigin = ($parts['scheme'] ?? '').'://'.$parts['host'];

            if (isset($parts['port'])) {
                $urlOrigin .= ':'.$parts['port'];
            }

            if ($urlOrigin !== $origin) {
                return $url;
            }
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $query[TabSessionGuard::TAB_QUERY] = $tabToken;

        $result = isset($parts['host'])
            ? ($parts['scheme'].'://'.$parts['host'])
            : ($parts['path'] ?? '/');

        if (isset($parts['host']) && isset($parts['port'])) {
            $result .= ':'.$parts['port'];
        }

        if (isset($parts['host']) && isset($parts['path'])) {
            $result .= $parts['path'];
        }

        $result .= '?'.http_build_query($query);

        if (isset($parts['fragment'])) {
            $result .= '#'.$parts['fragment'];
        }

        return $result;
    }
}
