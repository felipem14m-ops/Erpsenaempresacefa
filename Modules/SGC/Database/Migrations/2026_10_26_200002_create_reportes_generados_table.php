<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HU-12 / RNF-07
 * Crea la tabla `reportes_generados` para el registro inmutable de cada
 * exportación realizada (firma de integridad, auditoría, trazabilidad).
 *
 * Nota: sin updated_at por diseño (registro inmutable); el modelo bloquea
 * cualquier operación de update o delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes_generados', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('tipo', 60)->comment('Valor de Modules\SGC\Enums\TipoReporte');
            $table->string('formato', 10)->comment('pdf | csv');
            $table->json('filtros')->nullable()->comment('Serialización de FiltrosReporte');
            $table->char('hash_sha256', 64)->comment('SHA-256 del contenido del reporte');
            $table->string('codigo_verificacion', 20)->unique()->comment('HMAC corto para impresión');
            $table->unsignedInteger('generado_por')->comment('FK a usuarios');
            $table->string('resultado', 15)->default('exitoso')->comment('exitoso | fallido');
            $table->timestamp('created_at')->useCurrent();

            // NO se define updated_at (registro inmutable)

            $table->foreign('generado_por')
                ->references('id')
                ->on('usuarios')
                ->restrictOnDelete();

            // Índice para el historial de reportes paginado
            $table->index(['generado_por', 'created_at'], 'idx_rep_gen_usuario_fecha');
            $table->index('tipo', 'idx_rep_gen_tipo');
            $table->index('created_at', 'idx_rep_gen_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes_generados');
    }
};
