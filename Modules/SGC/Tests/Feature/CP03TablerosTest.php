<?php

namespace Modules\SGC\Tests\Feature;

use Modules\SGC\Tests\SgcTestCase;

class CP03TablerosTest extends SgcTestCase
{
    public function test_cp_dash_01_enrutamiento(): void
    {
        $r = $this->get('/sgc/dashboard');
        $this->assertStringEndsWith('/login?redirect=/sgc', urldecode($r->headers->get('Location')));
        foreach ([[$this->admin, 'admin'], [$this->calidad, 'resp-calidad'], [$this->lider, 'lider-area']] as [$u, $t]) {
            $this->actingAs($u)->get('/sgc/dashboard')->assertRedirect("/sgc/{$t}/dashboard");
        }
        $this->actingAs($this->lider)->get('/sgc/admin/dashboard')->assertRedirect('/sgc/dashboard')->assertSessionHas('error');
    }

    public function test_cp_dash_02_administrador(): void
    {
        $this->documento('HOY', 'vigente', ['fecha_proxima_revision' => today()]);
        $this->documento('LEJOS', 'vigente', ['fecha_proxima_revision' => today()->addDays(60)]);
        $s = $this->solicitud();
        $this->solicitud(['estado' => 'aprobada']);
        $this->actingAs($this->admin)->get('/sgc/admin/dashboard')->assertOk()
            ->assertViewHas('metricVigentes', 2)->assertViewHas('metricPendientes', 1)
            ->assertViewHas('metricUsuarios', 3)->assertViewHas('metricProximosVencer', 1)->assertSee($s->numero);
        $this->get("/sgc/admin/solicitudes/{$s->id}")->assertOk();
    }

    public function test_cp_dash_03_responsable_de_calidad(): void
    {
        $this->solicitud();
        $this->solicitud();
        $s = $this->solicitud(['estado' => 'en_revision']);
        $this->version($this->documento('DOC-1', 'vigente', ['fecha_proxima_revision' => today()->addDays(20)]));
        $this->actingAs($this->calidad)->get('/sgc/resp-calidad/dashboard')->assertOk()
            ->assertViewHas('metricPendientes', 3)->assertViewHas('metricVersionesHoy', 1)
            ->assertViewHas('metricProximosVencer', 1)->assertSee($s->numero);
        $this->get("/sgc/solicitudes/{$s->id}/evaluar")->assertOk();
    }

    public function test_cp_dash_04_lider_de_area(): void
    {
        $otro = $this->usuario('lider_agricola', 3);
        $propia = $this->solicitud();
        $this->solicitud(['estado' => 'aprobada']);
        $this->solicitud(['estado' => 'rechazada']);
        $ajena = $this->solicitud(['solicitado_por' => $otro->id]);
        $this->documento();
        $this->documento('PRO-AGR-GUI-001', 'vigente', ['area_id' => $this->nuevaArea('AGR', 'Agrícola')->id]);
        $this->actingAs($this->lider)->get('/sgc/lider-area/dashboard')->assertOk()
            ->assertViewHas('metricSolicitudesTramite', 1)->assertViewHas('metricSolicitudesAprobadas', 1)
            ->assertSee($propia->numero)->assertDontSee($ajena->numero)
            ->assertViewHas('metricSolicitudesRechazadas', 1)->assertSee('Solicitudes rechazadas')
            ->assertDontSee('Documentos de mi área')->assertDontSee('Documentos vigentes de mi área')
            ->assertDontSee('PRO-PEC-GUI-001')->assertDontSee('PRO-AGR-GUI-001');
        $this->get("/sgc/lider-area/solicitudes/{$propia->id}")->assertOk();
    }
}
