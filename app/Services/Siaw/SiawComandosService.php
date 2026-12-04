<?php

namespace App\Services\Siaw;

use App\Http\Token;
use App\Models\dbsiaw\SiawComandoEjecuciones;
use App\Models\dbsiaw\SiawComandos;
use App\Models\dbsiaw\SiawSistemas;
use App\Services\AbstractModuleService;
use App\Services\CrudService;
use App\Support\AccesoUsuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

/**
 * Catálogo de comandos Artisan para mapearlos y ejecutarlos desde la web.
 *
 *  - sincronizar(): lee Artisan y crea/actualiza filas (los comandos nuevos nacen deshabilitados).
 *  - ejecutar():    corre un comando HABILITADO con Artisan::call (sin shell), valida los
 *                   argumentos/opciones contra lo declarado y deja el historial en
 *                   siaw_comando_ejecuciones.
 *
 * Seguridad: PROHIBIDOS nunca se pueden habilitar ni ejecutar desde la web, estén o no en la tabla.
 */
class SiawComandosService extends AbstractModuleService
{
    const RELATIONS = ['sistema', 'created_by', 'updated_by'];

    /** Destructivos o que rompen el entorno: jamás desde la web. */
    const PROHIBIDOS = [
        'migrate:fresh', 'migrate:reset', 'migrate:rollback', 'migrate:refresh', 'db:wipe', 'db:seed',
        'key:generate', 'down', 'up', 'serve', 'tinker', 'env:decrypt', 'env:encrypt', 'auth:rotate-keys',
        // Agregar acá los comandos del negocio que borren o recarguen datos (ej. un `{prefijo}:demo`).
    ];

    /**
     * Comandos que borran/recargan datos de negocio. Prohibidos siempre (deben estar también en PROHIBIDOS), SALVO
     * los de este mapa cuando su interruptor de entorno (clave de config/sistemas.php) está activo: firma => clave de config.
     * Fuera de production se liberan sin interruptor.
     * Aunque se liberen, nacen marcados como peligrosos y siempre piden confirmación.
     * Vacío en la plantilla: un proyecto con una demo reseteable lo declara acá (ej. '{prefijo}:demo' => 'sistemas.demo_permitida').
     */
    const PELIGROSOS_CONDICIONADOS = [];

    /** Opciones globales de Symfony/Laravel que no se exponen. */
    private const OPCIONES_GLOBALES = [
        'help', 'quiet', 'verbose', 'version', 'ansi', 'no-ansi', 'no-interaction', 'env', 'silent',
    ];

    private const SALIDA_MAX = 100000;

    protected array $uuidMapping = [
        'sistema_id' => SiawSistemas::class,
    ];

    public function __construct(protected CrudService $crud) {}

    /** Lista efectiva de prohibidos: la fija menos los liberados por el interruptor de su entorno. */
    private function prohibidos(): array
    {
        $esSuperUsuario = $this->esSuperUsuario();
        $liberados = array_keys(array_filter(
            self::PELIGROSOS_CONDICIONADOS,
            // Fuera de production no hay riesgo de tocar datos reales; en production hace falta el interruptor
            // del entorno, o que quien lo pide sea GM (siempre con confirmación).
            fn(string $config) => $esSuperUsuario || !app()->environment('production') || (bool) config($config),
        ));

        return array_values(array_diff(self::PROHIBIDOS, $liberados));
    }

    private function esSuperUsuario(): bool
    {
        $pkid = Token::pkid();

        return $pkid && AccesoUsuario::esSuper((int) $pkid);
    }

    public function index(bool $paginate = false): mixed
    {
        $query = SiawComandos::useFilters()->with(self::RELATIONS)->orderBy('signature');

        return $paginate ? $query->dynamicPaginate() : $query->get();
    }

    public function show(Model $model): SiawComandos
    {
        return $model->load(self::RELATIONS);
    }

    public function store(array $data): SiawComandos
    {
        $this->crud->mapUuidsToPkids($data, $this->uuidMapping);
        $this->validarNoProhibido($data['signature'] ?? '', $data['habilitado'] ?? false);

        $data['categoria'] ??= Str::before($data['signature'], ':') ?: null;

        $model = $this->crud->create(SiawComandos::class, $data, 'crear_siaw_comandos');

        return $model->load(self::RELATIONS);
    }

    public function update(Model $model, array $data): SiawComandos
    {
        $this->crud->mapUuidsToPkids($data, $this->uuidMapping);
        $this->validarNoProhibido($model->signature, $data['habilitado'] ?? $model->habilitado);

        $model = $this->crud->update($model, $data, 'actualizar_siaw_comandos');

        return $model->load(self::RELATIONS);
    }

    public function destroy(Model $model): SiawComandos
    {
        return $this->crud->delete($model, 'eliminar_siaw_comandos');
    }

    // ─── Mapeo desde Artisan ───────────────────────────────────────────

    /**
     * Refleja los comandos de Artisan en la tabla. Por defecto solo los definidos en App\ (los
     * que se crean por código); `$incluirFramework` suma los de Laravel/paquetes.
     *
     * @return array{creados:int, actualizados:int, huerfanos:int, total:int}
     */
    public function sincronizar(bool $incluirFramework = false): array
    {
        $creados = $actualizados = 0;
        $vistos  = [];
        $sistemas = SiawSistemas::pluck('pkid', 'codigo')->mapWithKeys(fn($pkid, $codigo) => [Str::lower($codigo) => $pkid]);

        foreach (Artisan::all() as $signature => $comando) {
            if (!$this->esMapeable($comando, $incluirFramework)) {
                continue;
            }

            $vistos[] = $signature;
            $definicion = [
                'argumentos' => $this->describirArgumentos($comando),
                'opciones'   => $this->describirOpciones($comando),
            ];

            $existente = SiawComandos::withTrashed()->where('signature', $signature)->first();

            if (!$existente) {
                $this->crud->create(SiawComandos::class, $definicion + [
                    'signature'             => $signature,
                    'nombre'                => Str::headline(str_replace(':', ' ', $signature)),
                    'descripcion'           => Str::limit((string) $comando->getDescription(), 500, ''),
                    'categoria'             => Str::contains($signature, ':') ? Str::before($signature, ':') : null,
                    'sistema_id'            => $this->sistemaDe($signature, $sistemas),
                    'habilitado'            => false,
                    'requiere_confirmacion' => true,
                    'es_peligroso'          => array_key_exists($signature, self::PELIGROSOS_CONDICIONADOS),
                    'activo'                => true,
                ], 'sincronizar_siaw_comandos');
                $creados++;
                continue;
            }

            // El nombre, la descripción editada y los flags de ejecución son del admin: no se pisan.
            $cambios = $definicion + ['activo' => true];
            // Solo se completa el sistema cuando está vacío: el que el admin eligió no se pisa.
            if (!$existente->sistema_id) {
                $cambios['sistema_id'] = $this->sistemaDe($signature, $sistemas);
            }
            if (!$existente->descripcion) {
                $cambios['descripcion'] = Str::limit((string) $comando->getDescription(), 500, '');
            }
            if ($existente->trashed()) {
                $existente->restore();
            }
            $this->crud->update($existente, $cambios, 'sincronizar_siaw_comandos');
            $actualizados++;
        }

        // Los que ya no existen en código quedan marcados como huérfanos (y no ejecutables).
        $huerfanos = SiawComandos::whereNotIn('signature', $vistos ?: [''])->where('activo', true)->get()
            ->each(fn(SiawComandos $c) => $this->crud->update($c, ['activo' => false, 'habilitado' => false], 'sincronizar_siaw_comandos'))
            ->count();

        return ['creados' => $creados, 'actualizados' => $actualizados, 'huerfanos' => $huerfanos, 'total' => count($vistos)];
    }

    /** El prefijo del comando (`{prefijo}:demo` → sistema de ese código) lo liga al sistema de ese código; sin coincidencia queda general (null). */
    private function sistemaDe(string $signature, $sistemas): ?int
    {
        return Str::contains($signature, ':') ? ($sistemas[Str::before($signature, ':')] ?? null) : null;
    }

    private function esMapeable(SymfonyCommand $comando, bool $incluirFramework): bool
    {
        $signature = (string) $comando->getName();

        if ($signature === '' || $comando->isHidden() || in_array($signature, ['list', 'help', 'completion', '_complete'], true)) {
            return false;
        }

        return $incluirFramework || str_starts_with($comando::class, 'App\\');
    }

    private function describirArgumentos(SymfonyCommand $comando): array
    {
        return array_values(array_map(fn(InputArgument $a) => [
            'nombre'      => $a->getName(),
            'descripcion' => $a->getDescription(),
            'requerido'   => $a->isRequired(),
            'por_defecto' => $a->getDefault(),
            'es_array'    => $a->isArray(),
        ], $comando->getDefinition()->getArguments()));
    }

    private function describirOpciones(SymfonyCommand $comando): array
    {
        $opciones = array_filter(
            $comando->getDefinition()->getOptions(),
            fn(InputOption $o) => !in_array($o->getName(), self::OPCIONES_GLOBALES, true),
        );

        return array_values(array_map(fn(InputOption $o) => [
            'nombre'       => $o->getName(),
            'descripcion'  => $o->getDescription(),
            'acepta_valor' => $o->acceptValue(),
            'requerido'    => $o->isValueRequired(),
            'por_defecto'  => $o->getDefault(),
            'es_array'     => $o->isArray(),
        ], $opciones));
    }

    // ─── Ejecución ─────────────────────────────────────────────────────

    /**
     * @param array{confirmado?:bool, argumentos?:array, opciones?:array} $data
     */
    public function ejecutar(SiawComandos $comando, array $data): SiawComandoEjecuciones
    {
        $this->validarEjecutable($comando, $data);
        $parametros = $this->construirParametros($comando, $data);

        $ejecucion = $this->crud->create(SiawComandoEjecuciones::class, [
            'comando_id'  => $comando->pkid,
            'parametros'  => $parametros,
            'estado'      => SiawComandoEjecuciones::EJECUTANDO,
            'iniciado_en' => now(),
        ], 'ejecutar_siaw_comandos');

        $salida   = new BufferedOutput();
        $exitCode = 1;
        $inicio   = microtime(true);

        try {
            @set_time_limit(300);
            $exitCode = Artisan::call($comando->signature, $parametros, $salida);
            $texto    = $salida->fetch();
        } catch (Throwable $e) {
            $texto = $salida->fetch() . "\n[EXCEPCIÓN] " . $e::class . ': ' . $e->getMessage();
        }

        $ejecucion = $this->crud->update($ejecucion, [
            'estado'        => $exitCode === 0 ? SiawComandoEjecuciones::EXITOSO : SiawComandoEjecuciones::FALLIDO,
            'exit_code'     => $exitCode,
            'salida'        => Str::limit($texto, self::SALIDA_MAX, "\n[salida truncada]"),
            'finalizado_en' => now(),
            'duracion_ms'   => (int) round((microtime(true) - $inicio) * 1000),
        ], 'ejecutar_siaw_comandos');

        return $ejecucion->load('comando');
    }

    private function validarEjecutable(SiawComandos $comando, array $data): void
    {
        if (in_array($comando->signature, $this->prohibidos(), true)) {
            $this->fallar('signature', 'Este comando está prohibido desde la web.');
        }
        if (!$comando->activo) {
            $this->fallar('signature', 'El comando ya no existe en el código (huérfano). Vuelve a sincronizar.');
        }
        if (!$comando->habilitado) {
            $this->fallar('signature', 'El comando no está habilitado para ejecutarse desde la web.');
        }
        if (($comando->requiere_confirmacion || $comando->es_peligroso) && empty($data['confirmado'])) {
            $this->fallar('confirmado', 'Debes confirmar la ejecución de este comando.');
        }
    }

    /** Solo pasa lo declarado por el comando; lo demás se descarta (nada de flags arbitrarios). */
    private function construirParametros(SiawComandos $comando, array $data): array
    {
        $parametros = ['--no-interaction' => true];

        foreach ($comando->argumentos ?? [] as $def) {
            $valor = $data['argumentos'][$def['nombre']] ?? null;
            if ($valor === null || $valor === '') {
                if ($def['requerido'] && $def['por_defecto'] === null) {
                    $this->fallar("argumentos.{$def['nombre']}", "El argumento {$def['nombre']} es obligatorio.");
                }
                continue;
            }
            $parametros[$def['nombre']] = $valor;
        }

        foreach ($comando->opciones ?? [] as $def) {
            $valor = $data['opciones'][$def['nombre']] ?? null;
            if ($valor === null || $valor === '' || $valor === false) {
                continue;
            }
            $parametros['--' . $def['nombre']] = $def['acepta_valor'] ? $valor : true;
        }

        return $parametros;
    }

    private function validarNoProhibido(string $signature, mixed $habilitado): void
    {
        if ($habilitado && in_array($signature, $this->prohibidos(), true)) {
            $this->fallar('habilitado', 'Este comando está prohibido desde la web y no puede habilitarse.');
        }
    }

    private function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => [$mensaje]]);
    }
}
