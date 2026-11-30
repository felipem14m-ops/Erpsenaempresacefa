<?php

namespace Modules\SGC\Tests\Feature;

use App\Models\Notificacion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Tests\SgcTestCase;

class CP05SolicitudesTest extends SgcTestCase
{
    private function datos(array $extra = []): array
    {
        return $extra + ['tipo' => 'creacion', 'proceso_id' => $this->proceso->id, 'area_id' => $this->area->id,
            'tipo_doc_id' => $this->tipo->id, 'nombre_propuesto' => 'Formato de registro de vacunación bovina',
            'justificacion' => 'Se requiere estandarizar el registro de vacunas del hato.'];
    }

    private function radicar(): Solicitud
    {
        $this->actingAs($this->lider)->post('/sgc/solicitudes', $this->datos(['adjunto' => $this->archivo('borrador_formato.docx')]));

        return Solicitud::latest('id')->firstOrFail();
    }

    public function test_cp_sol_01_creacion(): void
    {
        $s = $this->radicar();
        $this->assertMatchesRegularExpression('/^SOL-SGC-'.now()->year.'-\d{4}$/', $s->numero);
        $this->assertSame("Solicitud radicada exitosamente. Número de solicitud: {$s->numero}.", session('success'));
        $this->assertSame('radicada', $s->estado->value);
        $this->assertSame('borrador', $s->documento->estado->value);
        $this->assertSame('1.0', $s->documento->versionActual->numero_version);
        $this->assertDatabaseHas('notificaciones', ['usuario_id' => $this->calidad->id, 'entidad_id' => $s->id, 'modulo' => 'SGC']);
        $this->get('/sgc/lider-area/solicitudes')->assertOk()->assertSee($s->numero);
    }

    public function test_cp_sol_02_modificacion(): void
    {
        $doc = $this->documento();
        $this->version($doc);
        $this->actingAs($this->lider)->post('/sgc/solicitudes', $this->datos(['tipo' => 'modificacion', 'documento_id' => $doc->id,
            'descripcion_cambio' => 'Actualización del plan de vacunación', 'adjunto' => $this->archivo('guia_bovinos_v2.pdf')]))
            ->assertSessionHas('success', 'Solicitud de modificación radicada exitosamente.');
        $this->assertDatabaseHas('solicitudes', ['documento_id' => $doc->id, 'tipo' => 'modificacion', 'estado' => 'radicada']);
    }

    public function test_cp_sol_03_eliminacion(): void
    {
        $doc = $this->documento('PRO-PEC-INS-004');
        $this->actingAs($this->lider)->post('/sgc/solicitudes', $this->datos(['tipo' => 'eliminacion', 'documento_id' => $doc->id]));
        $s = Solicitud::firstOrFail();
        $this->assertSame("Solicitud radicada exitosamente. Número de solicitud: {$s->numero}.", session('success'));
        $this->assertSame(['eliminacion', 'radicada'], [$s->tipo->value, $s->estado->value]);
        $this->assertSame('vigente', $doc->fresh()->estado->value);
    }

    public function test_cp_sol_04_validaciones_y_duplicado(): void
    {
        $this->actingAs($this->lider)->post('/sgc/solicitudes', [])->assertSessionHasErrors([
            'tipo' => 'Debe seleccionar el tipo de solicitud (Creación, Modificación o Eliminación).', 'proceso_id', 'area_id', 'justificacion']);
        $this->post('/sgc/solicitudes', ['tipo' => 'creacion'])->assertSessionHasErrors([
            'nombre_propuesto' => 'El nombre propuesto para el nuevo documento es obligatorio.',
            'tipo_doc_id' => 'Debe seleccionar el tipo de documento a crear.']);
        $this->post('/sgc/solicitudes', $this->datos(['justificacion' => 'Cambio']))
            ->assertSessionHasErrors(['justificacion' => 'La justificación debe contener al menos 10 caracteres explicativos.']);
        $this->post('/sgc/solicitudes', $this->datos(['adjunto' => UploadedFile::fake()->create('foto.jpg', 5)]))
            ->assertSessionHasErrors(['adjunto' => 'El formato del archivo no está permitido. Solo se aceptan archivos PDF o DOCX protegidos.']);
        $this->post('/sgc/solicitudes', $this->datos(['adjunto' => UploadedFile::fake()->create('grande.pdf', 51201)]))
            ->assertSessionHasErrors('adjunto');
        $doc = $this->documento();
        $activa = $this->solicitud(['documento_id' => $doc->id, 'tipo' => 'modificacion']);
        $this->post('/sgc/solicitudes', $this->datos(['tipo' => 'modificacion', 'documento_id' => $doc->id]));
        $this->assertStringContainsString($activa->numero, (string) session('error'));
        $this->assertDatabaseCount('solicitudes', 1);
    }

    public function test_cp_sol_05_bandeja_del_lider(): void
    {
        $propia = $this->solicitud();
        $this->solicitud(['estado' => 'aprobada']);
        $ajena = $this->solicitud(['solicitado_por' => $this->usuario('lider_agricola', 3)->id]);
        $this->actingAs($this->lider)->get('/sgc/lider-area/solicitudes?estado=radicada&tipo=creacion')->assertOk()
            ->assertViewHas('solicitudes', fn ($s) => $s->pluck('id')->all() === [$propia->id]);
        $this->get("/sgc/lider-area/solicitudes/{$propia->id}")->assertOk();
        $this->get("/sgc/lider-area/solicitudes/{$ajena->id}")->assertForbidden();
    }

    public function test_cp_sol_06_enviar_a_revision(): void
    {
        $s = $this->radicar();
        $this->actingAs($this->calidad)->get("/sgc/solicitudes/{$s->id}/evaluar")->assertOk();
        $this->post("/sgc/solicitudes/{$s->id}/enviar-a-revision")
            ->assertSessionHas('success', "La solicitud N° {$s->numero} está en revisión.");
        $this->assertSame('en_revision', $s->fresh()->estado->value);
        $this->assertTrue($s->historial()->where('estado_nuevo', 'en_revision')->exists());
        $this->assertDatabaseHas('notificaciones', ['usuario_id' => $this->lider->id, 'tipo' => 'solicitud_en_revision']);
    }

    public function test_cp_sol_07_aprobar_y_publicar(): void
    {
        $s = $this->radicar();
        $this->actingAs($this->calidad)->post("/sgc/solicitudes/{$s->id}/enviar-a-revision");
        $this->post("/sgc/solicitudes/{$s->id}/aprobar", ['observaciones' => 'Documento cumple con la estructura normativa'])
            ->assertSessionHas('success', 'Documento aprobado y publicado exitosamente.');
        $s->refresh();
        $this->assertSame('aprobada', $s->estado->value);
        $this->assertEquals($this->calidad->id, $s->resuelta_por);
        $this->assertSame('vigente', $s->documento->estado->value);
        $this->assertNotNull($s->documento->fecha_publicacion);
        $this->assertDatabaseHas('listado_maestro', ['documento_id' => $s->documento_id, 'activo' => 1]);
        $this->getJson("/sgc/public/areas/{$this->area->id}/documentos")->assertJsonPath('total', 1);
        $this->assertDatabaseHas('notificaciones', ['usuario_id' => $this->lider->id, 'tipo' => 'solicitud_aprobada']);

        // Al aprobar una modificación, la versión vigente anterior queda obsoleta.
        $this->actingAs($this->lider)->post('/sgc/solicitudes', $this->datos(['tipo' => 'modificacion',
            'documento_id' => $s->documento_id, 'adjunto' => $this->archivo('v2.pdf')]));
        $m = Solicitud::latest('id')->first();
        $this->actingAs($this->calidad)->post("/sgc/solicitudes/{$m->id}/enviar-a-revision");
        $this->post("/sgc/solicitudes/{$m->id}/aprobar");
        $this->assertDatabaseHas('versiones_doc', ['documento_id' => $s->documento_id, 'numero_version' => '1.0', 'estado' => 'obsoleto']);
        $this->assertDatabaseHas('versiones_doc', ['documento_id' => $s->documento_id, 'numero_version' => '2.0', 'estado' => 'vigente']);
    }

    public function test_cp_sol_08_rechazar(): void
    {
        $s = $this->radicar();
        $url = "/sgc/solicitudes/{$s->id}/rechazar";
        $this->actingAs($this->calidad)->post("/sgc/solicitudes/{$s->id}/enviar-a-revision");
        $this->post($url)->assertSessionHasErrors(['observaciones' => 'Las observaciones de rechazo son obligatorias.']);
        $this->post($url, ['observaciones' => 'No cumple'])
            ->assertSessionHasErrors(['observaciones' => 'Las observaciones de rechazo deben contener al menos 10 caracteres explicativos.']);
        $motivo = 'El formato no incluye los campos de lote y dosis requeridos';
        $this->post($url, ['observaciones' => $motivo])
            ->assertSessionHas('warning', "La solicitud N° {$s->numero} ha sido rechazada.");
        $this->assertSame('rechazada', $s->fresh()->estado->value);
        $this->assertSame('Con Observaciones', $s->fresh()->estado->etiquetaLider());
        $this->assertSame('borrador', $s->fresh()->documento->estado->value);
        $this->assertStringContainsString($motivo, Notificacion::where('tipo', 'solicitud_rechazada')->value('mensaje'));
    }

    public function test_cp_sol_09_solicitud_resuelta(): void
    {
        $a = $this->solicitud(['estado' => 'aprobada']);
        $r = $this->solicitud(['estado' => 'rechazada']);
        $this->actingAs($this->calidad)->get("/sgc/solicitudes/{$a->id}/evaluar")->assertOk()
            ->assertDontSee("solicitudes/{$a->id}/aprobar\"", false);
        $this->post("/sgc/solicitudes/{$a->id}/rechazar", ['observaciones' => 'Observación suficiente'])
            ->assertSessionHas('warning', "La solicitud N° {$a->numero} ya fue resuelta previamente (Aprobada) y no puede ser modificada.");
        $this->post("/sgc/solicitudes/{$r->id}/aprobar")
            ->assertSessionHas('warning', "La solicitud N° {$r->numero} ya fue resuelta previamente (Rechazada) y no puede ser modificada.");
        $this->assertSame('aprobada', $a->fresh()->estado->value);
        $this->assertSame('rechazada', $r->fresh()->estado->value);
    }

    public function test_cp_sol_10_supervision_del_administrador(): void
    {
        $s = $this->solicitud(['estado' => 'aprobada', 'fecha_radicacion' => '2026-11-10 23:30:00']);
        $this->solicitud(['estado' => 'aprobada', 'fecha_radicacion' => '2026-09-10 10:00:00']);
        $this->solicitud(['solicitado_por' => $this->usuario('lider_agricola', 3)->id]);
        $this->actingAs($this->admin)->get("/sgc/admin/solicitudes/{$s->id}")->assertOk()->assertSee($this->lider->nombre_completo);
        $this->get('/sgc/admin/solicitudes')->assertOk()->assertViewHas('solicitudes', fn ($p) => $p->total() === 3);
        $this->get("/sgc/admin/solicitudes?estado=aprobada&tipo=creacion&area_id={$this->area->id}&fecha_desde=2026-11-01&fecha_hasta=2026-11-10")
            ->assertViewHas('solicitudes', fn ($p) => $p->pluck('id')->all() === [$s->id])
            ->assertSee('name="fecha_desde"', false)->assertSee('name="fecha_hasta"', false);
    }

    public function test_cp_sol_11_descarga_de_adjunto(): void
    {
        $s = $this->radicar();
        $url = "/sgc/solicitudes/{$s->id}/download-adjunto";
        $noDisponible = 'El archivo borrador adjunto no se encuentra disponible.';
        $this->actingAs($this->calidad)->get($url)->assertOk()->assertDownload('borrador_formato.docx');
        $b = $this->solicitud();
        $this->get("/sgc/solicitudes/{$b->id}/download-adjunto")->assertSessionHas('error', $noDisponible);
        $b->update(['adjunto_ruta' => 'sgc/solicitudes/perdido.docx']);
        $this->get("/sgc/solicitudes/{$b->id}/download-adjunto")->assertSessionHas('error', $noDisponible);
        Storage::disk('local')->put($s->adjunto_ruta, 'alterado');
        $r = $this->get($url)->assertStatus(500);
        $this->assertSame('Fallo de integridad del archivo adjunto: el hash SHA-256 no coincide.', $r->exception->getMessage());
    }
}
