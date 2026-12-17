<?php

namespace Modules\SGC\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Tests\SgcTestCase;

class CP02PortalPublicoTest extends SgcTestCase
{
    public function test_cp_pub_01_portal_sin_autenticacion(): void
    {
        $this->documento();
        $this->get('/sgc')->assertOk()->assertSee('public/listado-maestro/pdf');
        $this->assertGuest();
    }

    public function test_cp_pub_02_areas_de_seis_en_seis(): void
    {
        foreach (range(1, 7) as $i) {
            $this->nuevaArea("A{$i}", "Área {$i}");
        }
        $this->nuevaArea('INA', 'Inactiva', 0);
        $this->getJson('/sgc/public/areas')->assertJsonCount(6, 'areas')->assertJsonPath('pagination.total', 8)->assertJsonMissing(['nombre' => 'Inactiva']);
        $this->getJson('/sgc/public/areas?page=2')->assertJsonCount(2, 'areas')->assertJsonMissing(['nombre' => 'Inactiva']);
        Area::whereIn('codigo', ['A1', 'A2'])->update(['activo' => 0]);
        $this->getJson('/sgc/public/areas')->assertJsonPath('pagination.last_page', 1);
    }

    public function test_cp_pub_03_filtros_combinados(): void
    {
        $formato = TipoDocumento::create(['codigo' => 'FOR', 'nombre' => 'Formato', 'activo' => 1]);
        $this->documento();
        $this->documento('PRO-PEC-GUI-002', 'vigente', ['nombre' => 'Guía de porcinos']);
        $this->documento('PRO-PEC-FOR-001', 'vigente', ['nombre' => 'Formato bovinos', 'tipo_doc_id' => $formato->id]);
        $url = "/sgc/public/areas/{$this->area->id}/documentos";
        $this->getJson($url)->assertJsonPath('total', 3)->assertJsonStructure(['documentos' => [['codigo', 'nombre', 'tipo_doc', 'version']]]);
        $this->getJson("{$url}?tipo_doc_id={$this->tipo->id}")->assertJsonPath('total', 2);
        $this->getJson("{$url}?tipo_doc_id={$this->tipo->id}&proceso_id={$this->proceso->id}&q=bovinos")
            ->assertJsonPath('total', 1)->assertJsonPath('documentos.0.codigo', 'PRO-PEC-GUI-001');
    }

    public function test_cp_pub_04_visualizacion_solo_lectura(): void
    {
        $doc = $this->documento();
        $this->version($doc);
        $this->get("/sgc/public/documentos/{$doc->id}/preview")
            ->assertRedirect(route('sgc.public.documento.pdf', $doc->id));
        $pdf = $this->get("/sgc/public/documentos/{$doc->id}/pdf")->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('inline', $pdf->headers->get('content-disposition'));
        $this->getJson("/sgc/public/documentos/{$doc->id}/detalle")->assertOk()
            ->assertJsonPath('documento.codigo', $doc->codigo)->assertJsonPath('documento.area', 'Pecuaria')
            ->assertJsonPath('documento.proceso', 'Producción')->assertJsonPath('documento.version_actual', 'V1.0');
        $this->assertSame('vigente', $doc->fresh()->estado->value);
    }

    public function test_cp_pub_05_pdf_protegido(): void
    {
        $doc = $this->documento();
        $original = $this->pdf('Original');
        $this->version($doc, contenido: $original);
        $r = $this->get("/sgc/public/documentos/{$doc->id}/pdf?download=1");
        $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
        $this->assertPdfControlado($r, $original);
        // documentos_frecuentes exige usuario; las descargas anónimas quedan en la bitácora.
        $this->assertBitacora('descargar_documento_publico', ['entidad_id' => $doc->id]);
        $this->actingAs($this->lider)->get("/sgc/public/documentos/{$doc->id}/pdf?download=1");
        $this->assertDatabaseHas('documentos_frecuentes', ['usuario_id' => $this->lider->id, 'documento_id' => $doc->id]);
    }

    public function test_cp_pub_06_listado_maestro(): void
    {
        $this->documento();
        $this->documento('BORRADOR-1', 'borrador');
        $r = $this->get('/sgc/public/listado-maestro/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('attachment', $r->headers->get('content-disposition'));
        $this->assertTrue((bool) preg_match('/MediaBox \[0\.0+ 0\.0+ 792\.0+ 612\.0+\]/', $r->getContent()), 'El PDF no es horizontal.');
    }

    public function test_cp_pub_07_no_vigentes_restringidos(): void
    {
        foreach (['borrador', 'en_revision', 'obsoleto'] as $estado) {
            $doc = $this->documento("DOC-{$estado}", $estado);
            $version = $this->version($doc, '1.0', $estado);
            foreach (['preview', 'pdf', 'detalle'] as $ruta) {
                $this->get("/sgc/public/documentos/{$doc->id}/{$ruta}")->assertNotFound();
            }
            $this->get("/sgc/public/versiones/{$version->id}/download")->assertNotFound();
        }
        $this->getJson("/sgc/public/areas/{$this->area->id}/documentos")->assertJsonPath('total', 0);

        $vigente = $this->documento();
        $this->version($vigente, '1.0', 'obsoleto');
        $this->version($vigente, '2.0');
        $this->version($vigente, '3.0', 'borrador');
        $this->getJson("/sgc/public/documentos/{$vigente->id}/detalle")->assertJsonCount(1, 'documento.versiones');
    }

    public function test_cp_pub_08_detalle_html_escapado_y_sin_borradores(): void
    {
        $doc = $this->documento(extra: ['nombre' => '<img src=x onerror=alert(1)>']);
        $this->version($doc)->update(['descripcion_cambio' => '<script>alert(2)</script>']);
        $this->version($doc, '2.0', 'borrador')->update(['descripcion_cambio' => 'Texto reservado']);
        $this->get("/sgc/public/documentos/{$doc->id}/detalle?vista=html")->assertOk()
            ->assertSee('<img src=x onerror=alert(1)>')->assertDontSee('<img src=x', false)
            ->assertSee('<script>alert(2)</script>')->assertDontSee('<script>', false)
            ->assertSee('data-categorias="inicial"', false)->assertDontSee('Texto reservado');
    }

    public function test_cp_pub_09_filtros_cargados_con_blade(): void
    {
        $this->get('/sgc')->assertOk()
            ->assertSee('<option value="'.$this->proceso->id.'">Producción</option>', false)
            ->assertSee('<option value="'.$this->tipo->id.'">Guía</option>', false);
    }

    public function test_cp_pub_10_version_publica_nunca_es_un_borrador(): void
    {
        // Con borrador posterior se muestra la vigente; sin vigente, "Sin versión".
        $conVigente = $this->documento();
        $this->version($conVigente, '2.0');
        $this->version($conVigente, '7.7', 'borrador');
        $sinVigente = $this->documento('PRO-PEC-GUI-002');
        $this->version($sinVigente, '8.8', 'borrador');

        $this->get('/sgc')->assertOk()->assertSee('V.2.0')->assertSee('Sin versión')
            ->assertDontSee('V.7.7')->assertDontSee('V.8.8');
        $this->getJson("/sgc/public/areas/{$this->area->id}/documentos")
            ->assertJsonPath('documentos.0.version', 'V.2.0')->assertJsonPath('documentos.1.version', 'Sin versión');

        foreach ([[$conVigente, 'V.2.0', 'V2.0'], [$sinVigente, 'Sin versión', null]] as [$doc, $etiqueta, $actual]) {
            $base = "/sgc/public/documentos/{$doc->id}";
            $json = $this->getJson("{$base}/detalle")->assertJsonPath('documento.version_actual', $actual);
            $this->assertStringNotContainsString('8.8', $json->json('documento.std_filename'));
            $this->get("{$base}/detalle?vista=html")->assertOk()->assertSee($etiqueta)
                ->assertDontSee('7.7')->assertDontSee('8.8');
            $this->get("{$base}/preview")->assertRedirect(route('sgc.public.documento.pdf', $doc->id));
            $archivo = $this->get("{$base}/pdf?download=1")->assertOk()->headers->get('content-disposition');
            $this->assertSame($actual !== null, str_contains($archivo, '_v2.0.pdf'));
            $this->assertStringNotContainsString('_v.pdf', $archivo);
        }

        $listado = view('sgc::pdf.listado-maestro', [
            'documentos' => Documento::with('versionVigente')->get(), 'procesos' => collect(), 'procesoFiltro' => 'TODOS',
            'fechaHora' => '', 'hash' => '', 'codigoVerif' => '',
        ])->render();
        $this->assertStringContainsString('V.2.0', $listado);
        $this->assertStringContainsString('Sin versión', $listado);
        $this->assertStringNotContainsString('V.7.7', $listado);
        $this->assertStringNotContainsString('V.8.8', $listado);
    }

    public function test_cp_pub_11_ficha_tecnica_sin_borradores(): void
    {
        $doc = $this->documento();
        $vigente = $this->version($doc, '2.0');
        $this->version($doc, '7.7', 'borrador');
        Storage::disk('public')->delete($vigente->archivo_ruta);

        // Sin archivo físico se genera la ficha: se revisan los datos que recibe la plantilla.
        $numeros = [];
        View::composer('sgc::pdf.documento', function ($vista) use (&$numeros) {
            $numeros[] = $vista->getData()['documento']->versiones->pluck('numero_version')->all();
        });
        $this->get("/sgc/public/versiones/{$vigente->id}/download")->assertOk();
        $this->get("/sgc/public/documentos/{$doc->id}/pdf")->assertOk();
        $this->assertSame([['2.0'], ['2.0']], $numeros);

        $sinVersiones = $this->documento('PRO-PEC-GUI-002');
        $ficha = view('sgc::pdf.documento', [
            'documento' => $sinVersiones, 'versionActual' => null, 'formattedVer' => 'Sin versión',
            'hash' => str_repeat('a', 64), 'codigoVerif' => 'X', 'fechaHoraEmision' => '',
        ])->render();
        $this->assertStringContainsString('No hay versiones publicadas.', $ficha);
        $this->assertStringNotContainsString('Versión inicial aprobada', $ficha);
    }
}
