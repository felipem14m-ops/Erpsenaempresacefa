<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HU-12 / Reportes SGC — RNF-01
 * Agrega índices de búsqueda en tablas de negocio para optimizar las
 * consultas de reportes con 800+ documentos sin N+1.
 * No altera columnas existentes; solo agrega índices donde falten.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Documentos ────────────────────────────────────────────────────────
        Schema::table('documentos', function (Blueprint $table) {
            // Índice para filtrar y ordenar por estado (vigente/borrador...)
            if (! $this->hasIndex('documentos', 'idx_documentos_estado')) {
                $table->index('estado', 'idx_documentos_estado');
            }
            // Índice compuesto (estado + proceso) para reporte de vigentes
            if (! $this->hasIndex('documentos', 'idx_documentos_estado_proceso')) {
                $table->index(['estado', 'proceso_id'], 'idx_documentos_estado_proceso');
            }
            // Índice para reporte próximos a vencer
            if (! $this->hasIndex('documentos', 'idx_documentos_prox_revision')) {
                $table->index(['estado', 'fecha_proxima_revision'], 'idx_documentos_prox_revision');
            }
            // Índice para fecha de publicación (filtros y orden)
            if (! $this->hasIndex('documentos', 'idx_documentos_fecha_pub')) {
                $table->index('fecha_publicacion', 'idx_documentos_fecha_pub');
            }
        });

        // ── Solicitudes ───────────────────────────────────────────────────────
        Schema::table('solicitudes', function (Blueprint $table) {
            // Índice para filtrar por estado en conteos
            if (! $this->hasIndex('solicitudes', 'idx_solicitudes_estado')) {
                $table->index('estado', 'idx_solicitudes_estado');
            }
            // Índice compuesto (proceso + estado) para actividad por proceso
            if (! $this->hasIndex('solicitudes', 'idx_solicitudes_proceso_estado')) {
                $table->index(['proceso_id', 'estado'], 'idx_solicitudes_proceso_estado');
            }
            // Índice en creado_en para filtros de período
            if (! $this->hasIndex('solicitudes', 'idx_solicitudes_creado_en')) {
                $table->index('creado_en', 'idx_solicitudes_creado_en');
            }
            // Índice en fecha_resolucion para promedio de aprobación
            if (! $this->hasIndex('solicitudes', 'idx_solicitudes_fecha_resolucion')) {
                $table->index('fecha_resolucion', 'idx_solicitudes_fecha_resolucion');
            }
        });

        // ── Versiones ─────────────────────────────────────────────────────────
        Schema::table('versiones_doc', function (Blueprint $table) {
            // Índice para buscar versiones publicadas en período (auditoría)
            if (! $this->hasIndex('versiones_doc', 'idx_versiones_estado_pub')) {
                $table->index(['estado', 'fecha_publicacion'], 'idx_versiones_estado_pub');
            }
            // Índice compuesto documento+estado para versión vigente
            if (! $this->hasIndex('versiones_doc', 'idx_versiones_doc_estado')) {
                $table->index(['documento_id', 'estado'], 'idx_versiones_doc_estado');
            }
        });

        // ── Bitacora ──────────────────────────────────────────────────────────
        Schema::table('bitacora', function (Blueprint $table) {
            // Índice para filtrar por módulo SGC
            if (! $this->hasIndex('bitacora', 'idx_bitacora_modulo')) {
                $table->index('modulo', 'idx_bitacora_modulo');
            }
            // Índice compuesto modulo + registrado_en para reportes de auditoría
            if (! $this->hasIndex('bitacora', 'idx_bitacora_modulo_fecha')) {
                $table->index(['modulo', 'registrado_en'], 'idx_bitacora_modulo_fecha');
            }
        });
    }

    public function down(): void
    {
        Schema::table('documentos', function (Blueprint $table) {
            $table->dropIndexIfExists('idx_documentos_estado');
            $table->dropIndexIfExists('idx_documentos_estado_proceso');
            $table->dropIndexIfExists('idx_documentos_prox_revision');
            $table->dropIndexIfExists('idx_documentos_fecha_pub');
        });

        Schema::table('solicitudes', function (Blueprint $table) {
            $table->dropIndexIfExists('idx_solicitudes_estado');
            $table->dropIndexIfExists('idx_solicitudes_proceso_estado');
            $table->dropIndexIfExists('idx_solicitudes_creado_en');
            $table->dropIndexIfExists('idx_solicitudes_fecha_resolucion');
        });

        Schema::table('versiones_doc', function (Blueprint $table) {
            $table->dropIndexIfExists('idx_versiones_estado_pub');
            $table->dropIndexIfExists('idx_versiones_doc_estado');
        });

        Schema::table('bitacora', function (Blueprint $table) {
            $table->dropIndexIfExists('idx_bitacora_modulo');
            $table->dropIndexIfExists('idx_bitacora_modulo_fecha');
        });
    }

    /**
     * Comprueba si un índice ya existe para evitar errores en entornos
     * donde pueda haberse creado manualmente.
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        try {
            $indexes = \DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);

            return ! empty($indexes);
        } catch (\Throwable) {
            return false;
        }
    }
};
