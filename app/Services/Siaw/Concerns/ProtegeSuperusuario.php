<?php

namespace App\Services\Siaw\Concerns;

use App\Http\Token;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Solo un GM puede tocar lo que sea del GM: su cuenta, el
 * rol GM, sus permisos y su asignación. Sin esto, un administrador
 * podría asignarse el rol y tomar el control total.
 *
 * El rol se mira en las dos fuentes que usa el sistema: `siaw_usuarios.rol_id`
 * y las asignaciones vigentes de `siaw_rol_usuario`.
 */
trait ProtegeSuperusuario
{
    private function rolEsSuper(mixed $rolPkid): bool
    {
        return $this->slugDeRol($rolPkid) === 'GM';
    }

    private function slugDeRol(mixed $rolPkid): ?string
    {
        return empty($rolPkid) ? null : DB::connection('dbsiaw')
            ->table('siaw_roles')->where('pkid', $rolPkid)->value('slug');
    }

    private function usuarioTieneRol(mixed $usuarioPkid, string $slug): bool
    {
        if (empty($usuarioPkid)) {
            return false;
        }

        $db = DB::connection('dbsiaw');

        return $db->table('siaw_usuarios as u')->join('siaw_roles as r', 'r.pkid', '=', 'u.rol_id')
            ->where('u.pkid', $usuarioPkid)->where('r.slug', $slug)->whereNull('r.deleted_at')->exists()
            || $db->table('siaw_rol_usuario as ru')->join('siaw_roles as r', 'r.pkid', '=', 'ru.rol_id')
                ->where('ru.usuario_id', $usuarioPkid)->where('r.slug', $slug)
                ->whereNull('ru.deleted_at')->whereNull('r.deleted_at')->exists();
    }

    private function usuarioEsSuper(mixed $usuarioPkid): bool
    {
        return $this->usuarioTieneRol($usuarioPkid, 'GM');
    }

    /** Sin usuario autenticado solo se confía en procesos de consola (seeders y comandos). */
    private function actorEsSuper(): bool
    {
        $pkid = Token::pkid();

        return $pkid === null ? app()->runningInConsole() : $this->usuarioEsSuper($pkid);
    }

    protected function exigirSuperSi(bool $afectaAlSuperusuario, string $campo = 'usuario'): void
    {
        if ($afectaAlSuperusuario && ! $this->actorEsSuper()) {
            throw ValidationException::withMessages([
                $campo => ['Solo un GM puede hacer cambios sobre un GM o su rol.'],
            ]);
        }
    }

    /** Para quien asigna un rol de forma indirecta (cargos): los roles de administración no se delegan hacia abajo. */
    protected function exigirRolDelegable(mixed $rolPkid, string $campo = 'rol_id'): void
    {
        $this->exigirSuperSi($this->rolEsSuper($rolPkid), $campo);

        $pkid = Token::pkid();
        if ($this->slugDeRol($rolPkid) === 'isAdmin' && ! $this->actorEsSuper() && ! $this->usuarioTieneRol($pkid, 'isAdmin')) {
            throw ValidationException::withMessages([
                $campo => ['Solo un administrador puede asignar el rol de administrador.'],
            ]);
        }
    }
}
