<?php

namespace App\Http\Middleware;

use App\Support\AccesoUsuario;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequierePermiso
{
    /**
     * Uso en rutas — dos modos, distinguidos por el prefijo `can_`:
     *
     * 1) Slugs de rol (legacy, sin cambios — lo sigue usando Siaw):
     *      ->middleware('permiso:GM')
     *      ->middleware('permiso:isAdmin,GM')  (cualquiera de los dos)
     *
     * 2) Codenames del catálogo siaw_content_permisos (Agh/Nexo):
     *      ->middleware('permiso:can_create_habitaciones')
     *      ->middleware('permiso:can_update_x,can_admin_y')  (cualquiera de los dos)
     *    Resuelve con App\Support\AccesoUsuario: la UNIÓN de los roles del usuario
     *    (siaw_usuarios.rol_id + siaw_rol_usuario, que se suman y no se pisan) con
     *    override explícito por usuario en siaw_permiso_usuario.permitido
     *    (0 = denegado aunque un rol lo otorgue, 1 = otorgado aunque ningún rol
     *    lo tenga). GM siempre pasa cualquier codename — nunca
     *    se puede quedar bloqueado por un permiso mal asignado o sin sembrar.
     *
     * Antes de esta clase, todas las rutas de escritura de Agh/Nexo usaban el
     * modo 1 con GM,isAdmin — un gate de rol, no de acción concreta,
     * pese a que el catálogo can_{accion}_{modulo} ya existía como data desde
     * los seeders (ver AghModulosAdminSeeder). Ese catálogo pasa a ser real acá.
     */
    public function handle(Request $request, Closure $next, string ...$args): Response
    {
        $usuario = $request->user();

        if (!$usuario) {
            return $this->forbidden('No autenticado.');
        }

        $codenames = array_values(array_filter($args, fn($a) => str_starts_with($a, 'can_')));
        $slugs     = array_values(array_diff($args, $codenames));

        if ($slugs && $this->tieneAlgunRol($usuario->pkid, $slugs)) {
            return $next($request);
        }

        if ($codenames && $this->tieneAlgunCodename($usuario->pkid, $codenames)) {
            return $next($request);
        }

        return $this->forbidden('No tiene permiso para realizar esta acción.');
    }

    private function tieneAlgunRol(int $usuarioPkid, array $slugs): bool
    {
        return AccesoUsuario::tieneRol($usuarioPkid, $slugs);
    }

    private function tieneAlgunCodename(int $usuarioPkid, array $codenames): bool
    {
        if (AccesoUsuario::esSuper($usuarioPkid)) {
            return true;
        }

        $permisoIds = DB::connection('dbsiaw')->table('siaw_content_permisos')
            ->whereIn('codename', $codenames)->whereNull('deleted_at')->pluck('pkid')->map(fn ($v) => (int) $v);

        return $permisoIds->intersect(AccesoUsuario::permisoIds($usuarioPkid))->isNotEmpty();
    }

    private function forbidden(string $message): Response
    {
        return response()->json([
            'status'  => 'error',
            'message' => $message,
        ], 403);
    }
}
