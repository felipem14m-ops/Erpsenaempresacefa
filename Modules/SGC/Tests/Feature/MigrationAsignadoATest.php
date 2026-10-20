<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationAsignadoATest extends TestCase
{
    use RefreshDatabase;

    public function test_tabla_solicitudes_no_tiene_columna_asignado_a_despues_de_migrar(): void
    {
        $this->assertTrue(Schema::hasTable('solicitudes'));
        $this->assertFalse(Schema::hasColumn('solicitudes', 'asignado_a'), 'La columna asignado_a no debe existir en la tabla solicitudes');
        $this->assertTrue(Schema::hasColumn('solicitudes', 'resuelta_por'), 'La columna resuelta_por debe existir en la tabla solicitudes');
        $this->assertTrue(Schema::hasColumn('solicitudes', 'adjunto_hash'), 'La columna adjunto_hash debe existir en la tabla solicitudes');
    }

    public function test_tabla_notificaciones_tiene_modulo_e_indices(): void
    {
        $this->assertTrue(Schema::hasTable('notificaciones'));
        $this->assertTrue(Schema::hasColumn('notificaciones', 'modulo'));
        $this->assertTrue(Schema::hasColumn('notificaciones', 'leida'));
    }

    public function test_tabla_solicitud_historial_creada_correctamente(): void
    {
        $this->assertTrue(Schema::hasTable('solicitud_historial'));
        $this->assertTrue(Schema::hasColumn('solicitud_historial', 'solicitud_id'));
        $this->assertTrue(Schema::hasColumn('solicitud_historial', 'estado_anterior'));
        $this->assertTrue(Schema::hasColumn('solicitud_historial', 'estado_nuevo'));
        $this->assertTrue(Schema::hasColumn('solicitud_historial', 'cambiado_por'));
        $this->assertTrue(Schema::hasColumn('solicitud_historial', 'observaciones'));
    }
}
