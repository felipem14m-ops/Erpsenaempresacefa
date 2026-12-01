<?php

namespace Modules\SGC\Tests\Feature;

use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Tests\SgcTestCase;

class CP10TrazabilidadTest extends SgcTestCase
{
    private function evento(string $accion = 'edicion_documento', ?int $usuario = null, string $resultado = 'exitoso'): Bitacora
    {
        return Bitacora::registrar($accion, 'Edición de PRO-PEC-GUI-001', 'documentos', 1, ['nombre' => 'Antes'], ['nombre' => 'Después'],
            $resultado, 'SGC', $usuario ?? $this->calidad->id);
    }

    public function test_cp_tra_01_filtros(): void
    {
        $b = $this->evento();
        $this->evento('edicion_documento', $this->admin->id);
        $ultimo = $this->evento('eliminacion_documento');
        $this->actingAs($this->admin)->get('/sgc/trazabilidad')->assertOk()
            ->assertViewHas('bitacoras', fn ($p) => $p->first()->is($ultimo));
        $this->get('/sgc/trazabilidad?'.http_build_query(['search' => 'PRO-PEC-GUI-001', 'accion' => 'Modificación',
            'usuario' => $this->calidad->id, 'fecha' => now()->toDateString()]))
            ->assertViewHas('bitacoras', fn ($p) => $p->pluck('id')->all() === [$b->id]);
    }

    public function test_cp_tra_02_detalle(): void
    {
        $this->actingAs($this->admin)->getJson('/sgc/trazabilidad/'.$this->evento()->id)->assertOk()
            ->assertJsonPath('data.datos_anteriores.nombre', 'Antes')->assertJsonPath('data.datos_nuevos.nombre', 'Después')
            ->assertJsonPath('data.resultado', 'exitoso')->assertJsonStructure(['data' => ['fecha_hora', 'usuario', 'ip_address']]);
        $this->getJson('/sgc/trazabilidad/'.$this->evento('login_fallido', null, 'fallido')->id)->assertJsonPath('data.resultado', 'fallido');
    }

    public function test_cp_tra_03_exportar(): void
    {
        $this->evento();
        $this->evento('edicion_documento', $this->admin->id);
        $q = http_build_query(['usuario' => $this->calidad->id, 'accion' => 'Modificación']);
        $r = $this->actingAs($this->admin)->get("/sgc/trazabilidad/export?{$q}")->assertOk();
        $this->assertMatchesRegularExpression('/SGC_Bitacora_Trazabilidad_\d{4}-\d{2}-\d{2}_\d{6}\.xlsx/', $r->headers->get('content-disposition'));
        $contar = fn ($hoja) => collect($hoja->toArray())->flatten()->filter(fn ($v) => str_contains((string) $v, 'Edición de PRO-PEC-GUI-001'))->count();
        $this->assertSame(1, $contar($this->hojaExcel($r->getContent())));
        $this->assertSame(2, $contar($this->hojaExcel($this->get('/sgc/trazabilidad/export')->getContent())));

        // Al superar el límite se descarga completa en CSV.
        config(['sgc.reportes.limite_filas_excel' => 1]);
        $r = $this->get('/sgc/trazabilidad/export')->assertOk();
        $this->assertStringContainsString('.csv', $r->headers->get('content-disposition'));
        $this->assertSame(2, substr_count($r->streamedContent(), 'Edición de PRO-PEC-GUI-001'));
    }

    public function test_cp_tra_04_registro_automatico_e_inmutable(): void
    {
        $this->actingAs($this->admin)->post('/sgc/areas', ['codigo' => 'APC', 'nombre' => 'Apicultura', 'proceso_id' => $this->proceso->id]);
        $this->put("/sgc/usuarios/{$this->lider->id}", ['nombre_completo' => 'Nuevo', 'nombre_usuario' => 'lider_pecuaria',
            'correo' => $this->lider->correo, 'rol_id' => 3, 'activo' => 1]);
        $this->delete('/sgc/tipos-documento/'.TipoDocumento::create(['codigo' => 'PL', 'nombre' => 'Plan', 'activo' => 1])->id);
        $doc = $this->documento('DOC-1', 'en_revision');
        $this->version($doc, '1.0', 'en_revision');
        $s = $this->solicitud(['documento_id' => $doc->id, 'estado' => 'en_revision']);
        $this->actingAs($this->calidad)->post("/sgc/solicitudes/{$s->id}/aprobar");
        $this->post('/logout');
        foreach (['crear_area', 'Modificación', 'eliminar_tipo_documento', 'aprobar_solicitud_creacion', 'logout'] as $accion) {
            $this->assertBitacora($accion);
        }
        $id = Bitacora::value('id');
        $this->assertContains($this->actingAs($this->admin)->delete("/sgc/trazabilidad/{$id}")->status(), [404, 405]);
        $this->assertDatabaseHas('bitacora', ['id' => $id]);
    }
}
