<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'dbsincro';

    public function up(): void
    {
        // Hash del archivo del seeder en su última corrida: permite re-ejecutar los seeders
        // idempotentes (permisos/menús) cuando se les agrega algo (ver DatabaseSeeder::RESINCRONIZABLES).
        Schema::connection($this->connection)->table('seeders_log', function (Blueprint $table) {
            $table->string('checksum', 64)->nullable()->after('seeder');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('seeders_log', function (Blueprint $table) {
            $table->dropColumn('checksum');
        });
    }
};
