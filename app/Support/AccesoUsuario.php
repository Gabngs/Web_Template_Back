<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Qué puede hacer un usuario, resuelto en UN solo lugar (gate de rutas y paquete de sesión usan esto).
 *
 * Un usuario tiene roles por DOS vías que se SUMAN, nunca se pisan:
 *   - siaw_usuarios.rol_id      → su rol principal.
 *   - siaw_rol_usuario          → roles adicionales (p. ej. un rol de otro sistema).
 * Los permisos efectivos son la unión de los permisos de todos esos roles
 * (siaw_permiso_rol), ajustada por los overrides del propio usuario
 * (siaw_permiso_usuario: permitido=1 otorga aunque ningún rol lo tenga,
 * permitido=0 deniega aunque algún rol lo otorgue). El rol GM lo tiene todo.
 */
class AccesoUsuario
{
    public const ROL_SUPER = 'GM';

    /** Roles vivos del usuario (principal + adicionales, sin repetir): objetos con pkid, id, name, slug. */
    public static function roles(int $usuarioPkid): Collection
    {
        $db = DB::connection('dbsiaw');

        $pkids = $db->table('siaw_rol_usuario')
            ->where('usuario_id', $usuarioPkid)->whereNull('deleted_at')->pluck('rol_id')
            ->push($db->table('siaw_usuarios')->where('pkid', $usuarioPkid)->whereNull('deleted_at')->value('rol_id'))
            ->filter()->unique()->values();

        if ($pkids->isEmpty()) {
            return collect();
        }

        return $db->table('siaw_roles')->whereIn('pkid', $pkids)->whereNull('deleted_at')
            ->get(['pkid', 'id', 'name', 'slug']);
    }

    public static function tieneRol(int $usuarioPkid, array $slugs): bool
    {
        return static::roles($usuarioPkid)->whereIn('slug', $slugs)->isNotEmpty();
    }

    public static function esSuper(int $usuarioPkid): bool
    {
        return static::tieneRol($usuarioPkid, [self::ROL_SUPER]);
    }

    /** pkids de los permisos efectivos de un NO GM (el GM no necesita lista: tiene todos). */
    public static function permisoIds(int $usuarioPkid): Collection
    {
        $db = DB::connection('dbsiaw');

        $rolPkids = static::roles($usuarioPkid)->pluck('pkid');

        $porRol = $rolPkids->isEmpty()
            ? collect()
            : $db->table('siaw_permiso_rol')->whereIn('rol_id', $rolPkids)->whereNull('deleted_at')->pluck('permiso_id');

        $overrides = $db->table('siaw_permiso_usuario')
            ->where('usuario_id', $usuarioPkid)->whereNull('deleted_at')->pluck('permitido', 'permiso_id');

        $denegados  = $overrides->filter(fn ($p) => !$p)->keys();
        $otorgados  = $overrides->filter(fn ($p) => (bool) $p)->keys();

        return $porRol->diff($denegados)->merge($otorgados)->map(fn ($v) => (int) $v)->unique()->values();
    }
}
