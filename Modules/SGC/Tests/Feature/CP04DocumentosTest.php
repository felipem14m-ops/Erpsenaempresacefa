<?php

namespace Modules\SGC\Tests\Feature;

use App\Models\Rol;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\ListadoMaestro;
use Modules\SGC\Services\SelladorPdfService;
use Modules\SGC\Services\WordToPdfConverterService;
use Modules\SGC\Tests\SgcTestCase;

class CP04DocumentosTest extends SgcTestCase
{
    private function datos(array $extra = []): array
    {
        return $extra + ['nombre' => 'Guía de manejo sanitario de porcinos', 'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id, 'tipo_doc_id' => $this->tipo->id, 'responsable_id' => $this->lider->id,
            'numero_version' => '1.0', 'fecha_elaboracion' => '2026-11-25', 'fecha_proxima_revision' => '2027-11-25',
            'archivo' => $this->archivo()];
    }

    public function test_cp_doc_01_listado_con_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->documento("DOC-{$i}");
        }
        $this->documento('BORR-1', 'borrador');
        $this->actingAs($this->admin)->get('/sgc/documentos')->assertOk()->assertViewHas('documentos', fn ($d) => $d->total() === 13);
        $this->get("/sgc/documentos?proceso_id={$this->proceso->id}&estado=vigente&search=bovinos&page=2")->assertOk()
            ->assertViewHas('documentos', fn ($d) => $d->total() === 12 && $d->count() === 2
                && str_contains($d->url(1), 'search=bovinos') && str_contains($d->url(1), 'estado=vigente'));
    }

    public function test_cp_doc_02_documentos_vigentes(): void
    {
        $doc = $this->documento();
        foreach (['borrador', 'obsoleto', 'en_revision'] as $estado) {
            $this->documento("NO-{$estado}", $estado);
        }
        $this->actingAs($this->lider)->get("/sgc/documentos-vigentes?area_id={$this->area->id}")->assertOk()
            ->assertViewHas('documentos', fn ($d) => $d->pluck('id')->all() === [$doc->id]);
    }

    public function test_cp_doc_03_registro_con_codigo_automatico(): void
    {
        $this->documento();
        $this->actingAs($this->calidad)->get('/sgc/documentos/create')->assertOk()
            ->assertSee('Registrar Documento Oficial')->assertSee('Ingrese la información');
        $this->getJson("/sgc/documentos/siguiente-codigo?proceso_id={$this->proceso->id}&area_id={$this->area->id}&tipo_doc_id={$this->tipo->id}")
            ->assertJsonPath('codigo', 'PRO-PEC-GUI-002');
        $this->post('/sgc/documentos', $this->datos())
            ->assertSessionHas('success', 'Documento PRO-PEC-GUI-002 registrado exitosamente. Pendiente de revisión y aprobación.');
        $doc = Documento::where('codigo', 'PRO-PEC-GUI-002')->firstOrFail();
        $this->assertSame('borrador', $doc->estado->value);
        $this->assertSame('1.0', $doc->versionActual->numero_version);
        Storage::disk('public')->assertExists($doc->versionActual->archivo_ruta);
        $this->assertBitacora('registro_documento', ['entidad_id' => $doc->id]);
    }

    public function test_cp_doc_04_validaciones(): void
    {
        $this->actingAs($this->calidad)->post('/sgc/documentos', [])->assertSessionHasErrors([
            'nombre' => 'El nombre del documento es obligatorio.',
            'proceso_id' => 'Debe seleccionar el proceso al que pertenece el documento.',
            'archivo' => 'Debe adjuntar el archivo digital del documento.']);
        $this->post('/sgc/documentos', $this->datos(['archivo' => UploadedFile::fake()->create('imagen.png', 10)]))
            ->assertSessionHasErrors(['archivo' => 'Solo se permiten archivos en formato XLSX, DOCX o PDF.']);
        $this->post('/sgc/documentos', $this->datos(['archivo' => UploadedFile::fake()->create('grande.pdf', 30720)]))
            ->assertSessionHasErrors(['archivo' => 'El tamaño del archivo no puede superar los 25 MB.']);
        $this->post('/sgc/documentos', $this->datos(['fecha_proxima_revision' => '2026-10-01']))
            ->assertSessionHasErrors(['fecha_proxima_revision' => 'La fecha de próxima revisión debe ser igual o posterior a la fecha de elaboración.']);
        $this->assertDatabaseCount('documentos', 0);
    }

    public function test_cp_doc_05_detalle(): void
    {
        $doc = $this->documento();
        $this->version($doc, '1.0', 'obsoleto');
        $this->version($doc, '2.0');
        Bitacora::registrar('edicion_documento', 'Edición', 'documentos', $doc->id);
        $this->actingAs($this->admin)->getJson("/sgc/documentos/{$doc->id}")->assertOk()
            ->assertJsonPath('documento.codigo', $doc->codigo)->assertJsonCount(2, 'documento.versiones')->assertJsonCount(1, 'bitacoras');
        $this->assertDatabaseHas('documentos_frecuentes', ['documento_id' => $doc->id, 'usuario_id' => $this->admin->id]);
    }

    public function test_cp_doc_06_edicion(): void
    {
        $doc = $this->documento('PRO-PEC-GUI-002', 'borrador');
        $v = $this->version($doc, '1.0', 'borrador');
        $this->actingAs($this->calidad)->put("/sgc/documentos/{$doc->id}", $this->datos([
            'nombre' => 'Guía de manejo sanitario de porcinos y aves', 'fecha_proxima_revision' => '2027-06-30',
            'archivo' => $this->archivo('guia_v2.docx')]))->assertSessionHas('success', 'Datos actualizados exitosamente.');
        $this->assertSame('PRO-PEC-GUI-002', $doc->fresh()->codigo);
        $this->assertSame('guia_v2.docx', $v->fresh()->archivo_nombre);
        $b = Bitacora::where('accion', 'edicion_documento')->firstOrFail();
        $this->assertSame('Guía de manejo de bovinos', $b->datos_anteriores['nombre']);
        $this->assertSame('Guía de manejo sanitario de porcinos y aves', $b->datos_nuevos['nombre']);
    }

    public function test_cp_doc_07_descarga_controlada(): void
    {
        $doc = $this->documento();
        $original = $this->pdf('Original');
        $this->version($doc, contenido: $original);
        $r = $this->actingAs($this->lider)->get("/sgc/documentos/{$doc->id}/download");
        $this->assertStringContainsString('inline', $r->headers->get('content-disposition'));
        $this->assertPdfControlado($r, $original);
        $r = $this->get("/sgc/documentos/{$doc->id}/download?download=1");
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
        $this->assertDatabaseHas('documentos_frecuentes', ['documento_id' => $doc->id, 'total_accesos' => 2]);

        // Se sustituye Microsoft Word: aquí se valida la copia controlada resultante.
        $convertido = tempnam(sys_get_temp_dir(), 'sgc');
        file_put_contents($convertido, $original);
        $this->mock(WordToPdfConverterService::class)->shouldReceive('convertWordToPdf')->times(3)->andReturn($convertido, $convertido, null);
        $word = $this->documento('PRO-PEC-FOR-003');
        $v = $this->version($word);
        Storage::disk('public')->put('sgc/documentos/b.docx', 'docx');
        $v->update(['archivo_ruta' => 'sgc/documentos/b.docx', 'archivo_formato' => 'docx']);
        $this->assertPdfControlado($this->get("/sgc/documentos/{$word->id}/download"), $original);

        // Los Excel también se entregan en PDF y, si la conversión falla, nunca se entrega el original.
        Storage::disk('public')->put('sgc/documentos/c.xlsx', 'xlsx');
        $v->update(['archivo_ruta' => 'sgc/documentos/c.xlsx', 'archivo_formato' => 'xlsx']);
        $r = $this->get("/sgc/public/documentos/{$word->id}/pdf?download=1");
        $this->assertStringContainsString('.pdf', $r->headers->get('content-disposition'));
        $this->assertPdfControlado($r, $original);
        $this->get("/sgc/public/documentos/{$word->id}/pdf?download=1")->assertStatus(503);
        @unlink($convertido);
    }

    public function test_cp_doc_08_marcar_obsoleto(): void
    {
        $doc = $this->documento('PRO-PEC-FOR-003');
        $v = $this->version($doc);
        ListadoMaestro::create(['documento_id' => $doc->id, 'version_id' => $v->id, 'proceso_id' => $this->proceso->id,
            'publicado_por' => $this->calidad->id, 'fecha_pub' => now(), 'activo' => 1]);
        $motivo = 'Formato reemplazado por nueva versión del procedimiento sanitario';
        $this->actingAs($this->calidad)->post("/sgc/documentos/{$doc->id}/marcar-obsoleto", ['motivo' => $motivo])
            ->assertSessionHas('success', "El documento 'PRO-PEC-FOR-003 — {$doc->nombre}' fue marcado como obsoleto y retirado del Listado Maestro activo.");
        $this->assertSame('obsoleto', $doc->fresh()->estado->value);
        $this->assertNotNull($doc->fresh()->fecha_obsolescencia);
        $this->assertDatabaseHas('listado_maestro', ['documento_id' => $doc->id, 'activo' => 0]);
        $this->assertDatabaseHas('historial_estados', ['documento_id' => $doc->id, 'observaciones' => $motivo]);
        $this->getJson("/sgc/public/areas/{$this->area->id}/documentos")->assertJsonPath('total', 0);
        $this->assertBitacora('marcar_documento_obsoleto');
    }

    public function test_cp_doc_09_eliminacion(): void
    {
        $b = $this->documento();
        $this->solicitud(['documento_id' => $b->id, 'tipo' => 'modificacion']);
        $this->actingAs($this->admin)->delete("/sgc/documentos/{$b->id}")
            ->assertSessionHas('error', "No se puede eliminar el documento 'PRO-PEC-GUI-001' porque tiene solicitudes de cambio o revisión actualmente en trámite.");
        $this->assertModelExists($b);
        $a = $this->documento('PRO-PEC-GUI-009', 'borrador');
        $v = $this->version($a, '1.0', 'borrador');
        $this->delete("/sgc/documentos/{$a->id}")
            ->assertSessionHas('success', 'El documento PRO-PEC-GUI-009 y sus versiones asociadas han sido eliminados exitosamente.');
        $this->assertModelMissing($a);
        $this->assertModelMissing($v);
        Storage::disk('public')->assertMissing($v->archivo_ruta);
        $this->assertBitacora('eliminacion_documento');
    }

    public function test_cp_doc_10_control_de_acceso(): void
    {
        $rol = Rol::create(['nombre' => 'Consulta', 'slug' => 'consulta']);
        $rol->permisos()->attach($this->permisoId('consultar_documento'));
        $u = $this->usuario('consulta_sgc', $rol->id);
        $doc = $this->documento('PRO-PEC-GUI-001', 'borrador');

        $this->actingAs($u)->get('/sgc/documentos/create')->assertRedirect('/sgc/dashboard');
        $this->assertStringStartsWith('Acceso Denegado: Tu rol (Consulta) no cuenta con los permisos necesarios', session('error'));
        $this->put("/sgc/documentos/{$doc->id}", $this->datos(['nombre' => 'Alterado']));
        $this->post('/sgc/documentos', $this->datos());
        $this->delete("/sgc/documentos/{$doc->id}");
        $this->assertDatabaseCount('documentos', 1);
        $this->assertSame('Guía de manejo de bovinos', $doc->fresh()->nombre);

        $this->get('/sgc/documentos')->assertOk()
            ->assertDontSee('data-accion="nuevo-documento"', false)
            ->assertDontSee('title="Editar Datos"', false)->assertDontSee('title="Eliminar Documento"', false);

        $rol->permisos()->attach($this->permisoId('editar_documento'));
        $datos = $this->datos(['nombre' => 'Permitido']);
        unset($datos['archivo']);
        $this->actingAs($u->fresh())->put("/sgc/documentos/{$doc->id}", $datos);
        $this->assertSame('Permitido', $doc->fresh()->nombre);
    }

    public function test_cp_doc_detalle_html_escapado(): void
    {
        $doc = $this->documento(extra: ['nombre' => '<img src=x onerror=alert(1)>']);
        $version = $this->version($doc);
        $version->update(['descripcion_cambio' => '<script>alert(2)</script> Corrección']);

        foreach (['admin' => $this->admin, 'lider' => $this->lider] as $vista => $usuario) {
            $this->actingAs($usuario->fresh())->get("/sgc/documentos/{$doc->id}?vista={$vista}")->assertOk()
                ->assertSee('<img src=x onerror=alert(1)>')->assertDontSee('<img src=x', false)
                ->assertSee('<script>alert(2)</script>')->assertDontSee('<script>', false)
                ->assertSee('data-categorias="inicial correccion"', false);
        }

        // La vista de administración no ofrece descargas de gestión a quien no tiene ese permiso.
        $this->get("/sgc/documentos/{$doc->id}?vista=admin")->assertDontSee("/sgc/versiones/{$version->id}/download");
    }

    public function test_cp_doc_lider_no_accede_a_documentos_no_vigentes(): void
    {
        foreach (['borrador', 'en_revision', 'obsoleto'] as $estado) {
            $doc = $this->documento("DOC-{$estado}", $estado);
            $this->version($doc, '1.0', $estado);
            $url = "/sgc/documentos/{$doc->id}";

            $this->actingAs($this->lider);
            $this->getJson($url)->assertForbidden();
            $this->get("{$url}/download")->assertForbidden();
            foreach (['lider', 'admin'] as $vista) {
                $this->get("{$url}?vista={$vista}")->assertForbidden();
            }
            $this->get('/sgc/documentos')->assertOk()->assertDontSee($doc->codigo);
            $this->assertDatabaseMissing('documentos_frecuentes', ['documento_id' => $doc->id]);

            foreach ([$this->calidad, $this->admin] as $gestor) {
                $this->actingAs($gestor)->getJson($url)->assertOk()->assertJsonCount(1, 'documento.versiones');
            }
        }
    }

    public function test_cp_doc_lider_solo_ve_versiones_publicadas(): void
    {
        $doc = $this->documento();
        $this->version($doc, '1.0', 'obsoleto');
        $this->version($doc, '2.0');
        foreach (['3.7' => 'borrador', '3.8' => 'en_revision'] as $numero => $estado) {
            $this->version($doc, (string) $numero, $estado)->update(['descripcion_cambio' => 'Texto reservado']);
        }
        Bitacora::registrar('edicion_documento', 'Texto reservado', 'documentos', $doc->id);
        $url = "/sgc/documentos/{$doc->id}";

        $this->actingAs($this->lider)->getJson($url)->assertOk()
            ->assertJsonCount(2, 'documento.versiones')->assertJsonCount(0, 'bitacoras')
            ->assertJsonCount(0, 'documento.historial_estados')->assertDontSee('Texto reservado');
        foreach (["{$url}?vista=lider", "{$url}?vista=admin", '/sgc/documentos', '/sgc/documentos-vigentes'] as $ruta) {
            $this->get($ruta)->assertOk()->assertSee('2.0')
                ->assertDontSee('Texto reservado')->assertDontSee('V.3.8')->assertDontSee('Versión 3.');
        }

        $this->actingAs($this->calidad)->getJson($url)->assertJsonCount(4, 'documento.versiones')->assertJsonCount(1, 'bitacoras');
    }

    public function test_cp_doc_descarga_nunca_usa_un_borrador(): void
    {
        $doc = $this->documento();
        $borrador = $this->version($doc, '1.0', 'borrador');
        $this->mock(SelladorPdfService::class)->shouldReceive('sellar')->once()
            ->withArgs(fn ($ruta, $documento, $version) => $version->is($borrador))->andReturn('%PDF borrador');

        // Ni el líder ni el portal usan el archivo del borrador: reciben la ficha técnica.
        foreach (["/sgc/documentos/{$doc->id}/download", "/sgc/public/documentos/{$doc->id}/pdf"] as $ruta) {
            $r = $this->actingAs($this->lider)->get($ruta)->assertOk();
            $this->assertNotSame('%PDF borrador', $r->getContent());
        }

        $r = $this->actingAs($this->calidad)->get("/sgc/documentos/{$doc->id}/download")->assertOk();
        $this->assertSame('%PDF borrador', $r->getContent());
    }
}
