<?php

namespace Database\Seeders\Siaw;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ítem "Comandos del sistema" en el grupo "Parámetros del sistema" (raíz de SiawMenusAdminSeeder), al final,
 * en cada sistema que tenga ese grupo. Exige can_view_comandos (SiawComandosModulosAdminSeeder).
 * Idempotente: si el ítem ya existe no lo duplica.
 */
class SiawComandosMenuSeeder extends Seeder
{
    private const RUTA = '/dashboard/parametros-sistema/comandos-sistema';

    public function run(): void
    {
        $now = now();
        $db  = DB::connection('dbsiaw');

        $permiso = $db->table('siaw_content_permisos')->where('codename', 'can_view_comandos')->value('pkid');

        $grupos = $db->table('siaw_menus')
            ->whereNull('parent_id')->whereNull('deleted_at')
            ->where('titulo', 'Parámetros del sistema')
            ->get();

        foreach ($grupos as $grupo) {
            $menuPkid = $db->table('siaw_menus')
                ->where('parent_id', $grupo->pkid)->where('ruta', self::RUTA)->whereNull('deleted_at')
                ->value('pkid');

            if (!$menuPkid) {
                $orden = ((int) $db->table('siaw_menus')->where('parent_id', $grupo->pkid)->whereNull('deleted_at')->max('orden')) + 1;

                $menuPkid = $db->table('siaw_menus')->insertGetId([
                    'id'          => Str::uuid()->toString(),
                    'sistema_id'  => $grupo->sistema_id,
                    'parent_id'   => $grupo->pkid,
                    'titulo'      => 'Comandos del sistema',
                    'descripcion' => 'Comandos Artisan: mapear, habilitar y ejecutar desde la web',
                    'ruta'        => self::RUTA,
                    'nombre_icon' => 'terminal',
                    'orden'       => $orden,
                    'activo'      => 1,
                    'dashboard'   => 0,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);

                $clavePadre = $grupo->clave ?: (string) $grupo->pkid;
                $db->table('siaw_menus')->where('pkid', $menuPkid)->update(['clave' => $clavePadre . '-' . $menuPkid]);
            }

            if ($permiso && !$db->table('siaw_menu_permiso')->where('menu_id', $menuPkid)->where('permiso_id', $permiso)->exists()) {
                $db->table('siaw_menu_permiso')->insert([
                    'id'         => Str::uuid()->toString(),
                    'menu_id'    => $menuPkid,
                    'permiso_id' => $permiso,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
