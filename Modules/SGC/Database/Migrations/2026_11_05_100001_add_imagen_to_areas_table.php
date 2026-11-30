<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: add_imagen_to_areas_table
 * Agrega el campo opcional 'imagen' a la tabla areas para almacenar
 * la ruta relativa de la imagen representativa del área en el disco público.
 * La columna es nullable y no afecta datos existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->string('imagen')->nullable()->after('activo')
                ->comment('Ruta relativa del archivo de imagen del área (storage/areas/...)');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('imagen');
        });
    }
};
