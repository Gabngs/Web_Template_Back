<?php

namespace Database\Seeders\Siaw;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * content_model + permisos CRUD de los módulos estándar de configuración: parámetros del sistema
 * (siaw_parametros) y catálogo genérico (lcs_catalogo / lcs_catalogo_det), asignados a GM e isAdmin.
 * Además cuelga del grupo "Parámetros del sistema" los ítems "Parámetros" y "Catálogos" (gateados por can_view_*).
 * 100 % idempotente (find-or-create).
 *
 * Debe correr después de SiawRolesSeeder y SiawMenusAdminSeeder.
 */
class SiawParametrosCatalogosAdminSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $db  = DB::connection('dbsiaw');

        $roles = $db->table('siaw_roles')->whereIn('slug', ['GM', 'isAdmin'])->get();

        // [app_label, app_model, nombre_display]
        $modelos = [
            ['siaw', 'parametros',   'Parámetros del sistema'],
            ['lcs',  'catalogo',     'Catálogos genéricos'],
            ['lcs',  'catalogo_det', 'Valores de catálogo'],
        ];

        foreach ($modelos as [$appLabel, $appModel, $display]) {
            $modelPkid = $db->table('siaw_content_model')->where('app_model', $appModel)->value('pkid')
                ?? $db->table('siaw_content_model')->insertGetId([
                    'id'             => Str::uuid()->toString(),
                    'app_label'      => $appLabel,
                    'app_model'      => $appModel,
                    'nombre_display' => $display,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

            $permisos = [
                ["can_view_{$appModel}",   "Puede visualizar {$display}"],
                ["can_create_{$appModel}", "Puede crear registros en {$display}"],
                ["can_update_{$appModel}", "Puede modificar registros en {$display}"],
                ["can_delete_{$appModel}", "Puede eliminar registros en {$display}"],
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
                    if (!$db->table('siaw_permiso_rol')->where('permiso_id', $permisoPkid)->where('rol_id', $rol->pkid)->exists()) {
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

        // Menús: hijos de "Parámetros del sistema" (raíz sembrada por SiawMenusAdminSeeder).
        // Las rutas del front son las convenciones del template: ajustarlas si el front usa otras.
        $grupo = $db->table('siaw_menus')->whereNull('parent_id')->whereNull('deleted_at')
            ->where('titulo', 'Parámetros del sistema')->first();

        if (!$grupo) {
            return;
        }

        $this->menu($db, $now, $grupo, 'Parámetros', 'Parámetros clave/valor del sistema', '/dashboard/parametros-sistema/parametros', 'sliders-h', 'can_view_parametros');
        $this->menu($db, $now, $grupo, 'Catálogos', 'Catálogos genéricos y sus valores', '/dashboard/parametros-sistema/catalogos', 'list', 'can_view_catalogo');
    }

    private function menu($db, $now, object $grupo, string $titulo, string $descripcion, string $ruta, string $icono, string $permiso): void
    {
        $menuPkid = $db->table('siaw_menus')->where('parent_id', $grupo->pkid)->where('titulo', $titulo)->whereNull('deleted_at')->value('pkid');

        if (!$menuPkid) {
            $menuPkid = $db->table('siaw_menus')->insertGetId([
                'id'          => Str::uuid()->toString(),
                'sistema_id'  => $grupo->sistema_id,
                'parent_id'   => $grupo->pkid,
                'titulo'      => $titulo,
                'descripcion' => $descripcion,
                'ruta'        => $ruta,
                'nombre_icon' => $icono,
                'orden'       => ((int) $db->table('siaw_menus')->where('parent_id', $grupo->pkid)->whereNull('deleted_at')->max('orden')) + 1,
                'activo'      => 1,
                'dashboard'   => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $db->table('siaw_menus')->where('pkid', $menuPkid)->update(['clave' => ($grupo->clave ?: (string) $grupo->pkid) . '-' . $menuPkid]);
        }

        $permisoPkid = $db->table('siaw_content_permisos')->where('codename', $permiso)->value('pkid');

        if ($permisoPkid && !$db->table('siaw_menu_permiso')->where('menu_id', $menuPkid)->where('permiso_id', $permisoPkid)->exists()) {
            $db->table('siaw_menu_permiso')->insert([
                'id'         => Str::uuid()->toString(),
                'menu_id'    => $menuPkid,
                'permiso_id' => $permisoPkid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
