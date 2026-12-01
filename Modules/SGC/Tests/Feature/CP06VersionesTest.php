<?php

namespace Modules\SGC\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Tests\SgcTestCase;

class CP06VersionesTest extends SgcTestCase
{
    private function datos(int $doc, array $extra = []): array
    {
        return $extra + ['documento_id' => $doc, 'numero_version' => '2.0', 'estado' => 'vigente',
            'descripcion_cambio' => 'Actualización del plan de vacunación según ICA', 'archivo' => $this->archivo()];
    }

    public function test_cp_ver_01_listado(): void
    {
        $doc = $this->documento();
        $this->version($doc, '1.0', 'obsoleto');
        $v = $this->version($doc, '2.0');
        $this->version($this->documento('OTRO-1'));
        $this->actingAs($this->calidad)->get('/sgc/versiones')->assertOk()->assertViewHas('versiones', fn ($p) => $p->total() === 3);
        $this->get('/sgc/versiones?estado=vigente&search=PRO-PEC-GUI-001')
            ->assertViewHas('versiones', fn ($p) => $p->pluck('id')->all() === [$v->id]);
        $this->getJson("/sgc/versiones/{$v->id}")->assertOk()->assertJsonPath('version.descripcion_cambio', 'Cambio 2.0');
    }

    public function test_cp_ver_02_registrar(): void
    {
        $doc = $this->documento();
        $v1 = $this->version($doc);
        $this->actingAs($this->calidad)->post('/sgc/versiones', $this->datos($doc->id))
            ->assertSessionHas('success', 'La versión 2.0 del documento PRO-PEC-GUI-001 fue registrada exitosamente.');
        $this->assertSame('obsoleto', $v1->fresh()->estado->value);
        $vigente = $doc->fresh()->versionVigente;
        $this->assertSame('2.0', $vigente->numero_version);
        $this->assertDatabaseHas('listado_maestro', ['documento_id' => $doc->id, 'version_id' => $vigente->id]);
        $this->assertBitacora('Creación', ['entidad' => 'versiones_doc']);
    }

    public function test_cp_ver_03_validaciones(): void
    {
        $doc = $this->documento();
        $this->version($doc, '2.0');
        $this->actingAs($this->calidad)->post('/sgc/versiones', $this->datos($doc->id))
            ->assertSessionHas('error', 'La versión 2.0 ya se encuentra registrada para el documento PRO-PEC-GUI-001.');
        foreach ([['descripcion_cambio', 'Ok'], ['archivo', UploadedFile::fake()->create('video.mp4', 10)],
            ['archivo', UploadedFile::fake()->create('grande.pdf', 25600)], ['estado', '']] as [$campo, $valor]) {
            $this->post('/sgc/versiones', $this->datos($doc->id, ['numero_version' => '3.0', $campo => $valor]))->assertSessionHasErrors($campo);
        }
        $this->assertDatabaseCount('versiones_doc', 1);
    }

    public function test_cp_ver_04_cambiar_estado(): void
    {
        $doc = $this->documento('PRO-PEC-FOR-005', 'borrador');
        $v = $this->version($doc, '1.0', 'borrador');
        $this->actingAs($this->calidad);
        foreach (['en_revision', 'vigente', 'obsoleto'] as $estado) {
            $this->post("/sgc/versiones/{$v->id}/cambiar-estado", ['estado' => $estado])
                ->assertSessionHas('success', "Estado de la versión 1.0 actualizado exitosamente a {$estado}.");
            $this->assertSame($estado, $v->fresh()->estado->value);
            $this->assertSame($estado, $doc->fresh()->estado->value);
            $this->getJson("/sgc/public/areas/{$this->area->id}/documentos")->assertJsonPath('total', $estado === 'vigente' ? 1 : 0);
        }
        $this->assertNotNull($doc->fresh()->fecha_obsolescencia);
        $b = Bitacora::where('entidad', 'versiones_doc')->orderBy('id')->get();
        $this->assertCount(3, $b);
        $this->assertSame(['estado' => 'borrador'], $b[0]->datos_anteriores);
        $this->assertSame(['estado' => 'en_revision'], $b[0]->datos_nuevos);

        // Un borrador nuevo no debe retirar un documento que conserva otra versión vigente.
        $otro = $this->documento('PRO-PEC-GUI-001');
        $this->version($otro);
        $borrador = $this->version($otro, '2.0', 'borrador');
        $this->post("/sgc/versiones/{$borrador->id}/cambiar-estado", ['estado' => 'en_revision']);
        $this->assertSame('vigente', $otro->fresh()->estado->value);
    }

    public function test_cp_ver_05_historial(): void
    {
        $doc = $this->documento();
        $this->version($doc, '1.0', 'obsoleto');
        $this->version($doc, '2.0');
        $this->actingAs($this->calidad)->getJson("/sgc/versiones/documento/{$doc->id}/historial")->assertJsonCount(2, 'versiones');
        $otro = $this->documento('OTRO-1');
        $this->get("/sgc/versiones/historial/{$otro->id}")->assertOk()->assertViewHas('documento', fn ($d) => $d->is($otro));
        $this->get("/sgc/versiones/historial/{$doc->id}")->assertOk()
            ->assertSee('Versión 1.0')->assertSee('Versión 2.0')->assertSee('Cambio 2.0')
            ->assertSee('data-estado-version="Vigente"', false)->assertSee('data-estado-version="Obsoleto"', false);
    }

    public function test_cp_ver_06_descarga(): void
    {
        $doc = $this->documento();
        $original = $this->pdf('Original');
        $v1 = $this->version($doc, '1.0', 'obsoleto', $original);
        $this->version($doc, '2.0');
        $this->assertStringContainsString('/login', $this->get("/sgc/versiones/{$v1->id}/download")->headers->get('Location'));
        $this->get("/sgc/public/versiones/{$v1->id}/download")->assertNotFound();
        $r = $this->actingAs($this->calidad)->get("/sgc/versiones/{$v1->id}/download");
        $this->assertStringContainsString('v1.0.pdf', $r->headers->get('content-disposition'));
        $this->assertPdfControlado($r, $original);
    }

    public function test_cp_ver_07_exportar(): void
    {
        $doc = $this->documento();
        $this->version($doc, '1.0', 'obsoleto');
        $this->version($doc, '2.0');
        $exportar = fn (string $filtro = '') => $this->hojaExcel(
            $this->actingAs($this->calidad)->get("/sgc/versiones/export/excel{$filtro}")->assertOk()->getContent()
        );
        $hoja = $exportar('?estado=vigente');
        $this->assertSame(9, $hoja->getHighestDataRow());
        $this->assertStringContainsString('Guía', $hoja->getCell('C9')->getValue());
        $this->assertSame('VIGENTE', $hoja->getCell('E9')->getValue());
        $this->assertSame(10, $exportar()->getHighestDataRow());
    }

    public function test_cp_ver_historial_solo_muestra_datos_reales_y_filtra_correcciones(): void
    {
        $doc = $this->documento('PR-CA-001');
        $this->version($doc)->update(['descripcion_cambio' => 'Corrección ortográfica']);
        $this->actingAs($this->calidad)->get("/sgc/versiones/historial/{$doc->id}?tipo_cambio=correccion")->assertOk()
            ->assertViewHas('timelineEvents', fn ($eventos) => $eventos->count() === 1)
            ->assertDontSee('Sandra Perdomo')->assertDontSee('Amanda Ortiz');
    }
}
