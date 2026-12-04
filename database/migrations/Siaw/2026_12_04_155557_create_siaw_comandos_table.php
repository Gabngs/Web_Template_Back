<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de comandos Artisan (los que se crean por código) para poder mapearlos,
 * documentarlos y ejecutarlos desde la web. `signature` es el nombre real del comando
 * (`auth:rotate-keys`); `argumentos` / `opciones` se rellenan al sincronizar con
 * Artisan y definen lo único que la web puede enviar. Un comando nuevo nace con
 * `habilitado = false`: ejecutarlo desde la web es una decisión explícita.
 */
return new class extends Migration
{
    protected $connection = 'dbsiaw';

    public function up(): void
    {
        Schema::connection($this->connection)->create('siaw_comandos', function (Blueprint $table) {
            $table->bigInteger('pkid')->autoIncrement()->index();
            $table->string('id', 36)->unique()->index();

            $table->bigInteger('sistema_id')->nullable()->index();   // → siaw_sistemas.pkid (null = transversal)
            $table->string('signature', 120)->unique();              // nombre real en Artisan
            $table->string('nombre', 120);                           // nombre legible para la web
            $table->string('descripcion', 500)->nullable();
            $table->string('categoria', 60)->nullable()->index();    // prefijo antes de ':' al sincronizar
            $table->json('argumentos')->nullable();                  // [{nombre, descripcion, requerido, por_defecto, es_array}]
            $table->json('opciones')->nullable();                    // [{nombre, descripcion, acepta_valor, requerido, por_defecto, es_array}]

            $table->boolean('habilitado')->default(false);           // ¿se puede ejecutar desde la web?
            $table->boolean('requiere_confirmacion')->default(true); // la web debe mandar confirmado = true
            $table->boolean('es_peligroso')->default(false);         // destacado en la UI; exige confirmación siempre
            $table->boolean('activo')->default(true);                // false = ya no existe en Artisan (huérfano)

            $table->bigInteger('created_by_id')->nullable()->index();
            $table->bigInteger('updated_by_id')->nullable()->index();
            $table->bigInteger('deleted_by_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('siaw_comandos');
    }
};
