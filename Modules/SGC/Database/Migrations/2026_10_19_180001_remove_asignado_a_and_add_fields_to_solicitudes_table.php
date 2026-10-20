<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * HU-08 / Regla de negocio: SGC tiene un único Responsable de Calidad.
     * Se elimina 'asignado_a' y se agregan 'resuelta_por' y 'adjunto_hash'.
     */
    public function up(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            if (Schema::hasColumn('solicitudes', 'asignado_a')) {
                // En MySQL la convención es tabla_columna_foreign
                $table->dropForeign(['asignado_a']);
                $table->dropColumn('asignado_a');
            }

            if (! Schema::hasColumn('solicitudes', 'resuelta_por')) {
                $table->unsignedInteger('resuelta_por')->nullable()->after('solicitado_por');
                $table->foreign('resuelta_por')->references('id')->on('usuarios')->nullOnDelete();
            }

            if (! Schema::hasColumn('solicitudes', 'adjunto_hash')) {
                $table->string('adjunto_hash', 64)->nullable()->after('adjunto_ruta');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solicitudes', function (Blueprint $table) {
            if (Schema::hasColumn('solicitudes', 'resuelta_por')) {
                $table->dropForeign(['resuelta_por']);
                $table->dropColumn('resuelta_por');
            }

            if (Schema::hasColumn('solicitudes', 'adjunto_hash')) {
                $table->dropColumn('adjunto_hash');
            }

            if (! Schema::hasColumn('solicitudes', 'asignado_a')) {
                $table->unsignedInteger('asignado_a')->nullable()->after('solicitado_por');
                $table->foreign('asignado_a')->references('id')->on('usuarios');
            }
        });
    }
};
