<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de ejecuciones de siaw_comandos (append-only: quién, con qué parámetros,
 * qué salió). No lleva soft delete: una ejecución no se borra. updated_by queda por el CrudService (cierre de la ejecución).
 */
return new class extends Migration
{
    protected $connection = 'dbsiaw';

    public function up(): void
    {
        Schema::connection($this->connection)->create('siaw_comando_ejecuciones', function (Blueprint $table) {
            $table->bigInteger('pkid')->autoIncrement()->index();
            $table->string('id', 36)->unique()->index();

            $table->bigInteger('comando_id')->index();               // → siaw_comandos.pkid
            $table->json('parametros')->nullable();                  // argumentos + opciones enviados
            $table->string('estado', 20)->index();                   // ejecutando | exitoso | fallido
            $table->integer('exit_code')->nullable();
            $table->longText('salida')->nullable();
            $table->timestamp('iniciado_en')->nullable();
            $table->timestamp('finalizado_en')->nullable();
            $table->unsignedInteger('duracion_ms')->nullable();

            $table->bigInteger('created_by_id')->nullable()->index(); // quien lo ejecutó
            $table->bigInteger('updated_by_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('siaw_comando_ejecuciones');
    }
};
