<?php

namespace Database\Seeders;

use Database\Seeders\Lcs\LcsCatalogoSeeder;
use Database\Seeders\Siaw\SiawRolesSeeder;
use Database\Seeders\Siaw\SiawUsuarioAdminSeeder;
use Database\Seeders\Siaw\SiawModelosAdminSeeder;
use Database\Seeders\Siaw\SiawPermisosAdminSeeder;
use Database\Seeders\Siaw\SiawSistemasSeeder;
use Database\Seeders\Siaw\SiawUsuariosAdminSeeder;
use Database\Seeders\Siaw\SiawRolesAdminSeeder;
use Database\Seeders\Siaw\SiawDashboardAdminSeeder;
use Database\Seeders\Siaw\SiawSistemasAdminSeeder;
use Database\Seeders\Siaw\SiawMenusAdminSeeder;
use Database\Seeders\Siaw\SiawParametrosCatalogosAdminSeeder;
use Database\Seeders\Siaw\SiawComandosModulosAdminSeeder;
use Database\Seeders\Siaw\SiawComandosMenuSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeders 100 % idempotentes (find-or-create, no borran ni sobrescriben): se re-ejecutan si cambia su archivo.
     * Agregar acá SOLO los que cumplan eso. Los que insertan sin verificar siguen corriendo una única vez.
     */
    private const RESINCRONIZABLES = [
        SiawParametrosCatalogosAdminSeeder::class,
        SiawComandosModulosAdminSeeder::class,
        SiawComandosMenuSeeder::class,
    ];

    public function run(): void
    {
        // El orden importa: roles → usuario (necesita el rol) → catálogo de modelos → permisos (necesita el rol)
        // → sistema/usuarios (necesitan roles) → menús (necesita sistema + los permisos ya sembrados arriba)
        $seeders = [
            SiawRolesSeeder::class,          // 1. Roles base (SuperUser, Admin)
            SiawUsuarioAdminSeeder::class,    // 2. Usuario admin + asignación de rol SuperUser
            SiawModelosAdminSeeder::class,    // 3. Modelo siaw_content_model registrándose a sí mismo
            SiawPermisosAdminSeeder::class,   // 4. Permisos de ejemplo del módulo siaw_content_permisos
            SiawSistemasSeeder::class,        // 5. Sistema base LCS (necesario para siaw_menus)
            SiawUsuariosAdminSeeder::class,   // 6. content_model 'usuarios' + sus 4 permisos
            SiawRolesAdminSeeder::class,      // 7. content_model 'roles' + sus 4 permisos
            SiawDashboardAdminSeeder::class,  // 8. content_model 'dashboard' + can_view_dashboard
            SiawSistemasAdminSeeder::class,   // 9. content_model 'sistemas' + sus 4 permisos
            SiawMenusAdminSeeder::class,      // 10. content_model 'menus' + árbol base del sidebar
            LcsCatalogoSeeder::class,         // 11. catálogo estándar catalogo_tipodato (dblcs)
            SiawParametrosCatalogosAdminSeeder::class, // 12. content_model + permisos de parámetros y catálogos, y sus ítems de menú
            SiawComandosModulosAdminSeeder::class,     // 13. content_model + permisos de Comandos del sistema (ver/crear/editar/eliminar/sincronizar/ejecutar)
            SiawComandosMenuSeeder::class,             // 14. ítem "Comandos del sistema" en Parámetros del sistema (usa can_view_comandos de 13)
        ];

        // db:seed corre en cada deploy (k8s/05-job-migrate.yaml). Sin este
        // registro, cada seeder no-idempotente reinserta sus filas en cada
        // push a main. Acá cada seeder corre una única vez: se registra en
        // seeders_log (dbsincro) apenas termina, y las corridas siguientes
        // solo ejecutan las clases nuevas que se agreguen arriba.
        //
        // Excepción: los seeders de RESINCRONIZABLES son find-or-create (solo
        // agregan lo que falta, nunca pisan). Se vuelven a ejecutar solos cuando
        // cambia su archivo (checksum distinto al de la última corrida), así que
        // agregar un permiso/menú nuevo ahí se aplica en el siguiente deploy.
        $conn       = DB::connection('dbsincro');
        $yaCorridos = $conn->table('seeders_log')->pluck('checksum', 'seeder')->all();

        foreach ($seeders as $seederClass) {
            $resync   = in_array($seederClass, self::RESINCRONIZABLES, true);
            $checksum = $resync ? $this->checksum($seederClass) : null;

            if (array_key_exists($seederClass, $yaCorridos)
                && (!$resync || $yaCorridos[$seederClass] === $checksum)) {
                continue;
            }

            $this->call($seederClass);

            $conn->table('seeders_log')->updateOrInsert(
                ['seeder' => $seederClass],
                ['checksum' => $checksum, 'ran_at' => now()],
            );
        }
    }

    private function checksum(string $clase): string
    {
        return md5_file((new \ReflectionClass($clase))->getFileName());
    }
}
