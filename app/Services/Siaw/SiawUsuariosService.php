<?php

namespace App\Services\Siaw;

use App\Http\Token;
use App\Mail\UsuarioCreadoMail;
use App\Models\dbsiaw\SiawRoles;
use App\Models\dbsiaw\SiawUsuarios;
use App\Services\AbstractModuleService;
use App\Services\CrudService;
use App\Services\Siaw\Concerns\ProtegeSuperusuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiawUsuariosService extends AbstractModuleService
{
    use ProtegeSuperusuario;

    public function __construct(protected CrudService $crud) {}

    /**
     * Relaciones eager-loaded en index/show, y en la respuesta de store/update.
     * Centralizada acá — el Controller nunca decide qué relaciones cargar.
     */
    const RELATIONS = [
        'rol',
        'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Mapeo de campos UUID -> PKID.
     * Clave: nombre del campo en $data que llega del frontend (UUID)
     * Valor: clase del modelo donde se busca ese UUID para obtener su pkid
     */
    protected array $uuidMapping = [
        'rol_id' => SiawRoles::class,
    ];

    public function index(bool $paginate = false): mixed
    {
        $query = SiawUsuarios::useFilters()->with(self::RELATIONS);

        return $paginate
            ? $query->dynamicPaginate()
            : $query->get();
    }

    public function show(Model $model): Model
    {
        return $model->load(self::RELATIONS);
    }

    public function store(array $data): Model
    {
        $temporal = Str::random(10) . random_int(10, 99);

        $data['id'] = Str::uuid()->toString();
        $data['password'] = Hash::make($temporal);
        $data['debe_cambiar_password'] = true;

        $this->crud->mapUuidsToPkids($data, $this->uuidMapping);

        // Alta directa de un GM: solo otro GM puede hacerlo.
        $this->assertPuedeAsignarRolSuper($data['rol_id'] ?? null);

        $usuario = $this->crud->create(
            SiawUsuarios::class,
            $data,
            'crear_siaw_usuario',
        );

        Mail::to($usuario->email)->send(new UsuarioCreadoMail($usuario, $temporal));

        return $usuario->load(self::RELATIONS);
    }

    public function update(Model $model, array $data): Model
    {
        // El cambio de password nunca pasa por aquí — ver AuthController::cambiarPassword
        // y AuthController::resetPassword.
        unset($data['password']);

        $this->crud->mapUuidsToPkids($data, $this->uuidMapping);

        // 1. Nadie que no sea GM toca a un GM (ningún campo).
        $this->assertPuedeGestionar($model);

        // 2. Ascender a alguien a GM también exige serlo.
        if (array_key_exists('rol_id', $data)) {
            $this->assertPuedeAsignarRolSuper($data['rol_id']);

            // 3. Candado: un GM no puede quitarse el rol a sí mismo.
            if ($this->esSuper($model) && $this->esActor($model) && !$this->rolEsSuper($data['rol_id'])) {
                throw ValidationException::withMessages([
                    'rol_id' => ['No puedes quitarte a ti mismo el rol de GM.'],
                ]);
            }
        }

        $model = $this->crud->update($model, $data, 'actualizar_siaw_usuario');

        // Desactivar a un usuario cierra al instante todas sus sesiones vivas.
        if (array_key_exists('activo', $data) && !$model->activo) {
            $model->tokens()->delete();
        }

        return $model->load(self::RELATIONS);
    }

    public function destroy(Model $model): Model
    {
        $this->assertPuedeGestionar($model);

        // Candado anti auto-bloqueo: un GM no puede borrar su propia cuenta.
        if ($this->esSuper($model) && $this->esActor($model)) {
            throw ValidationException::withMessages([
                'usuario' => ['No puedes eliminar tu propia cuenta de GM.'],
            ]);
        }

        $eliminado = $this->crud->delete($model, 'eliminar_siaw_usuario');

        // Un usuario eliminado no conserva sesiones vivas.
        $model->tokens()->delete();

        return $eliminado;
    }

    // ─── Guardas de GM ────────────────────────────────────────────

    /** El usuario dado tiene el rol GM. */
    private function esSuper(?SiawUsuarios $usuario): bool
    {
        return $this->usuarioEsSuper($usuario?->pkid);
    }

    /** El usuario dado es el propio actor autenticado. */
    private function esActor(SiawUsuarios $usuario): bool
    {
        return Token::pkid() !== null && (int) Token::pkid() === (int) $usuario->pkid;
    }

    /**
     * Ninguna acción de escritura sobre un usuario que ES GM, salvo
     * que quien la ejecuta también lo sea.
     */
    private function assertPuedeGestionar(Model $model): void
    {
        if ($this->esSuper($model) && !$this->actorEsSuper()) {
            throw ValidationException::withMessages([
                'usuario' => ['Solo un GM puede modificar o eliminar a otro GM.'],
            ]);
        }
    }

    /** Asignar/otorgar el rol GM solo lo puede hacer un GM. */
    private function assertPuedeAsignarRolSuper($rolPkid): void
    {
        if ($this->rolEsSuper($rolPkid) && !$this->actorEsSuper()) {
            throw ValidationException::withMessages([
                'rol_id' => ['Solo un GM puede asignar el rol de GM.'],
            ]);
        }
    }
}
