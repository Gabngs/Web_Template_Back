<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detrás de Cloudflare la IP del visitante llega en CF-Connecting-IP. Solo se
 * cree si la petición viene realmente de Cloudflare (corre después de confiar en
 * los proxies internos) o si `seguridad.confiar_cf` declara que el origen no
 * acepta tráfico de otro lado; si no, cualquiera podría falsificar su IP.
 */
class IpRealCloudflare
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->headers->get('CF-Connecting-IP');

        if ($ip && filter_var($ip, FILTER_VALIDATE_IP)
            && (config('seguridad.confiar_cf') || IpUtils::checkIp((string) $request->ip(), config('seguridad.rangos_cloudflare')))) {
            $request->server->set('REMOTE_ADDR', $ip);
            $request->headers->remove('X-Forwarded-For');
        }

        return $next($request);
    }
}
