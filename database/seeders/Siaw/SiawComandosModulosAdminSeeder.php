<?php

namespace Database\Seeders\Siaw;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * content_model + permisos del módulo Comandos del sistema (siaw_comandos): ver, crear, editar,
 * eliminar, sincronizar con Artisan y ejecutar. Ejecutar es un permiso aparte a propósito:
 * ver/editar el catálogo no implica poder correr comandos.
 * GM e isAdmin reciben todos. Las rutas además aceptan esos roles por slug
 * (routes/modules/siaw_comandos.php), así que funcionan aunque este seeder no haya corrido.
 */
class SiawComandosModulosAdminSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $db  = DB::connection('dbsiaw');

        $roles = $db->table('siaw_roles')->whereIn('slug', ['GM', 'isAdmin'])->get();

        $modelPkid = $db->table('siaw_content_model')->where('app_model', 'comandos')->value('pkid')
            ?? $db->table('siaw_content_model')->insertGetId([
                'id'             => Str::uuid()->toString(),
                'app_label'      => 'siaw',
                'app_model'      => 'comandos',
                'nombre_display' => 'Comandos del sistema',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

        $permisos = [
            ['can_view_comandos',    'Puede visualizar los Comandos del sistema y su historial'],
            ['can_create_comandos',  'Puede registrar Comandos del sistema'],
            ['can_update_comandos',  'Puede modificar Comandos del sistema (habilitar/deshabilitar su ejecución web)'],
            ['can_delete_comandos',  'Puede eliminar Comandos del sistema'],
            ['can_sync_comandos',    'Puede sincronizar los Comandos del sistema con Artisan'],
            ['can_execute_comandos', 'Puede ejecutar Comandos del sistema desde la web'],
        ];

        foreach ($permisos as [$codename, $desc]) {
            $permisoPkid = $db->table('siaw_content_permisos')->where('codename', $codename)->value('pkid')
                ?? $db->table('siaw_content_permisos')->insertGetId([
                    'id'               => Str::uuid()->toString(),
                    'content_model_id' => $modelPkid,
                    'codename'         => $codename,
                    'desc'             => $desc,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

            foreach ($roles as $rol) {
                $existe = $db->table('siaw_permiso_rol')
                    ->where('permiso_id', $permisoPkid)->where('rol_id', $rol->pkid)->exists();

                if (!$existe) {
                    $db->table('siaw_permiso_rol')->insert([
                        'id'         => Str::uuid()->toString(),
                        'permiso_id' => $permisoPkid,
                        'rol_id'     => $rol->pkid,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
