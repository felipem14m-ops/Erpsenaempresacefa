<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * HU-08 Escenario 3: Historial cronológico de cambios de estado de cada solicitud.
     */
    public function up(): void
    {
        if (! Schema::hasTable('solicitud_historial')) {
            Schema::create('solicitud_historial', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('solicitud_id');
                $table->string('estado_anterior', 20)->nullable();
                $table->string('estado_nuevo', 20);
                $table->unsignedInteger('cambiado_por');
                $table->text('observaciones')->nullable();
                $table->timestamp('creado_en')->useCurrent();

                $table->foreign('solicitud_id')->references('id')->on('solicitudes')->cascadeOnDelete();
                $table->foreign('cambiado_por')->references('id')->on('usuarios');
                $table->index(['solicitud_id', 'creado_en']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_historial');
    }
};
