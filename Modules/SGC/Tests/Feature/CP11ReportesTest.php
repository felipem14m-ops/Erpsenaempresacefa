<?php

namespace Modules\SGC\Tests\Feature;

use Modules\SGC\Models\ReporteGenerado;
use Modules\SGC\Services\Excel\ExcelInstitucionalService;
use Modules\SGC\Services\Pdf\FirmaDelSistema;
use Modules\SGC\Tests\SgcTestCase;

class CP11ReportesTest extends SgcTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->calidad);
    }

    public function test_cp_rep_01_panel(): void
    {
        $this->get('/sgc/reportes')->assertOk()->assertSee('Documentos Vigentes')->assertSee('Documentos Próximos a Vencer')
            ->assertSee('Actividad por Proceso')->assertSee('Exportación para Auditoría');
        $this->actingAs($this->lider)->get('/sgc/reportes')->assertRedirect('/sgc/dashboard')->assertSessionHas('error');
    }

    public function test_cp_rep_02_vista_previa(): void
    {
        $this->documento('VENCIDO', 'vigente', ['fecha_proxima_revision' => today()->subDays(5)]);
        $this->documento('PROXIMO', 'vigente', ['fecha_proxima_revision' => today()->addDays(10)]);
        $this->documento('LEJANO', 'vigente', ['fecha_proxima_revision' => today()->addDays(60)]);
        $this->documento('AJENO', 'vigente', ['area_id' => $this->nuevaArea('AGR', 'Agrícola')->id]);
        $this->postJson('/sgc/reportes/vista-previa', ['formato' => 'pdf', 'tipo_reporte' => 'documentos_vigentes',
            'proceso_id' => $this->proceso->id, 'area_id' => $this->area->id])->assertJsonPath('totalFilas', 3);
        $r = $this->postJson('/sgc/reportes/vista-previa', ['formato' => 'pdf', 'tipo_reporte' => 'documentos_proximos_vencer']);
        $r->assertJsonPath('totalFilas', 1);
        $this->assertStringContainsString('PROXIMO', $r->json('html'));
        $this->assertDatabaseCount('reportes_generados', 0);
    }

    public function test_cp_rep_03_exportar_pdf(): void
    {
        $this->documento();
        $this->solicitud();
        $this->post('/sgc/reportes/exportar', ['tipo_reporte' => 'actividad_por_proceso', 'formato' => 'pdf',
            'desde' => '2026-01-01', 'hasta' => '2030-12-31'])->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('reportes_generados', ['tipo' => 'actividad_por_proceso', 'formato' => 'pdf', 'generado_por' => $this->calidad->id]);
    }

    public function test_cp_rep_04_exportar_excel(): void
    {
        $this->documento();
        $r = $this->post('/sgc/reportes/exportar', ['tipo_reporte' => 'documentos_vigentes', 'formato' => 'xlsx', 'area_id' => $this->area->id])->assertOk();
        $this->assertStringEndsWith('.xlsx"', $r->headers->get('content-disposition'));
        $hoja = $this->hojaExcel($r->getContent());
        $this->assertSame('Logo SENA', $hoja->getDrawingCollection()[0]->getName());
        $this->assertSame('DOCUMENTOS VIGENTES', $hoja->getCell('A4')->getValue());
        $this->assertSame('Guía de manejo de bovinos', $hoja->getCell('B9')->getValue());
        $this->assertSame('A8:G9', $hoja->getTableCollection()[0]->getRange());
        $this->assertDatabaseHas('reportes_generados', ['formato' => 'xlsx']);
    }

    public function test_cp_rep_05_validaciones(): void
    {
        $url = '/sgc/reportes/exportar';
        $this->documento();
        $d = ['tipo_reporte' => 'auditoria_documental', 'formato' => 'pdf'];
        $this->post($url, $d)->assertSessionHasErrors(['desde' => 'Seleccione el período de análisis para generar este reporte.']);
        $this->post($url, $d + ['desde' => '2026-11-25', 'hasta' => '2026-01-01'])
            ->assertSessionHasErrors(['hasta' => 'El rango de fechas no es válido: la fecha inicial no puede ser posterior a la fecha final.']);
        $this->post($url, ['formato' => 'xlsx'] + $d + ['desde' => '2026-01-01', 'hasta' => '2026-11-25'])
            ->assertSessionHas('error', 'El reporte de auditoría solo puede exportarse en formato PDF.');
        $this->post($url, ['tipo_reporte' => 'actividad_por_proceso', 'formato' => 'pdf', 'desde' => '2020-01-01', 'hasta' => '2020-01-31'])
            ->assertSessionHas('warning', 'No se encontraron registros para los filtros aplicados.');
        $this->assertDatabaseCount('reportes_generados', 0);
    }

    public function test_cp_rep_06_historial(): void
    {
        $this->documento();
        foreach ([$this->calidad, $this->admin] as $u) {
            $this->actingAs($u)->post('/sgc/reportes/exportar', ['tipo_reporte' => 'documentos_vigentes', 'formato' => 'xlsx'])->assertOk();
            $this->travel(1)->minutes();
        }
        $this->assertDatabaseCount('reportes_generados', 2);
        $this->get('/sgc/reportes/historial')->assertOk()->assertSee($this->calidad->nombre_completo)
            ->assertViewHas('historial', fn ($h) => $h->total() === ReporteGenerado::count()
                && (int) $h->first()->generado_por === $this->admin->id);
    }

    public function test_cp_rep_07_auditoria_protegida(): void
    {
        $this->documento();
        $r = $this->post('/sgc/reportes/exportar', ['tipo_reporte' => 'auditoria_documental', 'formato' => 'pdf',
            'desde' => '2026-01-01', 'hasta' => '2030-12-31'])->assertOk();
        $this->assertTrue(str_contains($r->getContent(), '/Encrypt'), 'El PDF de auditoría no está protegido.');
    }

    public function test_cp_rep_08_codigo_no_usa_clave_vacia(): void
    {
        config(['sgc.reportes.firma_key' => null]);
        $hash = hash('sha256', 'reporte');
        $sinClave = strtoupper(substr(hash_hmac('sha256', $hash, ''), 0, 12));
        $codigo = app(FirmaDelSistema::class)->calcularCodigoVerificacion($hash);
        $this->assertNotSame($sinClave, str_replace('-', '', $codigo));
    }

    public function test_cp_rep_09_excel_tipos_totales_y_formulas(): void
    {
        $hoja = $this->hojaExcel(app(ExcelInstitucionalService::class)->generar('Prueba', ['Texto', 'Fecha', 'Cantidad'], [
            ['=1+1', '25/11/2026', 3], ['Texto', '31/02/2026', 4], ['TOTALES', '—', 7],
        ], conTotales: true));

        $this->assertSame('s', $hoja->getCell('A9')->getDataType());
        $this->assertSame('=1+1', $hoja->getCell('A9')->getValue());
        $this->assertSame('25/11/2026', $hoja->getCell('B9')->getFormattedValue());
        $this->assertSame('n', $hoja->getCell('B9')->getDataType());
        $this->assertSame('31/02/2026', $hoja->getCell('B10')->getValue());
        $this->assertEquals(7, $hoja->getCell('C11')->getValue());
        $this->assertSame('A8:C10', $hoja->getTableCollection()[0]->getRange());
    }

    public function test_cp_rep_10_dias_restantes_y_fila_de_totales(): void
    {
        $this->documento('PROXIMO', 'vigente', ['fecha_proxima_revision' => today('America/Bogota')->addDays(5)]);
        $this->solicitud();
        $exportar = fn (array $datos) => $this->hojaExcel(
            $this->post('/sgc/reportes/exportar', $datos + ['formato' => 'xlsx'])->assertOk()->getContent()
        );

        $hoja = $exportar(['tipo_reporte' => 'documentos_proximos_vencer']);
        $this->assertSame('En 5 días', $hoja->getCell('E9')->getValue());

        $hoja = $exportar(['tipo_reporte' => 'actividad_por_proceso', 'desde' => '2026-01-01', 'hasta' => '2030-12-31']);
        $ultima = $hoja->getHighestDataRow();
        $this->assertSame('TOTALES', $hoja->getCell("A{$ultima}")->getValue());
        $this->assertSame('A8:E'.($ultima - 1), $hoja->getTableCollection()[0]->getRange());
    }
}
