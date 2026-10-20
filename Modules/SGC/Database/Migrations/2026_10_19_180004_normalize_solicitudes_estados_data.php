<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Normalización de estados en la tabla solicitudes:
     * 'pendiente' (o variantes) -> 'radicada'.
     */
    public function up(): void
    {
        DB::table('solicitudes')
            ->where('estado', 'pendiente')
            ->update(['estado' => 'radicada']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operación idempotente de datos; no es necesario revertir a un estado obsoleto
    }
};
