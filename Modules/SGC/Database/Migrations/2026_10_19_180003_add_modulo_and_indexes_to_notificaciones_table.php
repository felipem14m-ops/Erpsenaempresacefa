<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Soporte multi-módulo y optimización de consultas para la campanita.
     */
    public function up(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            if (! Schema::hasColumn('notificaciones', 'modulo')) {
                $table->string('modulo', 50)->default('SGC')->after('usuario_id');
            }

            // Índice compuesto para consultas eficientes de la campanita
            // En la tabla actual las columnas son 'leida' (tinyInteger) y 'creado_en' (timestamp)
            $table->index(['usuario_id', 'modulo', 'leida', 'creado_en'], 'idx_notif_user_mod_leida');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->dropIndex('idx_notif_user_mod_leida');
            if (Schema::hasColumn('notificaciones', 'modulo')) {
                $table->dropColumn('modulo');
            }
        });
    }
};
