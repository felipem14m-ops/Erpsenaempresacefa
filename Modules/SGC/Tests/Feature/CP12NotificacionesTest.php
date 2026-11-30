<?php

namespace Modules\SGC\Tests\Feature;

use App\Models\Notificacion;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Tests\SgcTestCase;

class CP12NotificacionesTest extends SgcTestCase
{
    public function test_cp_not_01_resumen(): void
    {
        $this->getJson('/sgc/notificaciones/resumen')->assertUnauthorized();
        foreach (range(1, 12) as $i) {
            $n = $this->notificacion($this->calidad);
            if ($i <= 9) {
                $n->marcarLeida();
            }
        }
        $n->forceFill(['creado_en' => now()->subMinutes(5)])->save();
        $r = $this->actingAs($this->calidad)->getJson('/sgc/notificaciones/resumen')->assertJsonPath('unread_count', 3)
            ->assertJsonCount(10, 'notificaciones')->assertJsonPath('notificaciones.0.id', $n->id)
            ->assertJsonStructure(['notificaciones' => [['titulo', 'mensaje', 'tiempo', 'icon_class']]]);
        $this->assertMatchesRegularExpression('/^hace 5 min/i', $r->json('notificaciones.0.tiempo'));
    }

    public function test_cp_not_02_todas(): void
    {
        foreach (range(1, 21) as $i) {
            $this->notificacion($this->calidad);
        }
        $this->notificacion($this->lider);
        $this->actingAs($this->calidad)->get('/sgc/notificaciones/todas')->assertOk()
            ->assertViewHas('notificaciones', fn ($p) => $p->total() === 21 && $p->count() === 20)
            ->assertDontSee('Aviso de lider_pecuaria');
    }

    public function test_cp_not_03_marcar_una(): void
    {
        $propia = $this->notificacion($this->calidad);
        $this->notificacion($this->calidad);
        $ajena = $this->notificacion($this->lider);
        $this->actingAs($this->calidad)->postJson("/sgc/notificaciones/{$propia->id}/leer")->assertOk();
        $this->getJson('/sgc/notificaciones/resumen')->assertJsonPath('unread_count', 1);
        $this->assertTrue($propia->fresh()->leida);
        $this->postJson("/sgc/notificaciones/{$ajena->id}/leer")->assertForbidden();
        $this->assertFalse($ajena->fresh()->leida);
    }

    public function test_cp_not_04_marcar_todas(): void
    {
        $this->notificacion($this->calidad);
        $this->notificacion($this->calidad);
        $ajena = $this->notificacion($this->lider);
        $this->actingAs($this->calidad)->postJson('/sgc/notificaciones/leer-todas')->assertOk();
        $this->getJson('/sgc/notificaciones/resumen')->assertJsonPath('unread_count', 0);
        $this->assertFalse($ajena->fresh()->leida);
    }

    public function test_cp_not_05_flujo_automatico(): void
    {
        $this->actingAs($this->lider)->post('/sgc/solicitudes', ['tipo' => 'creacion', 'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id, 'tipo_doc_id' => $this->tipo->id, 'nombre_propuesto' => 'Formato de control de ordeño',
            'justificacion' => 'Control diario del ordeño']);
        $s = Solicitud::firstOrFail();
        $n = Notificacion::where('usuario_id', $this->calidad->id)->firstOrFail();
        $this->assertStringContainsString($s->numero, $n->mensaje);
        $this->actingAs($this->calidad)->get($n->url_destino)->assertOk();
        $this->post("/sgc/solicitudes/{$s->id}/enviar-a-revision");
        $this->post("/sgc/solicitudes/{$s->id}/rechazar", ['observaciones' => 'Falta la casilla de responsable']);
        $this->assertSame(['solicitud_en_revision', 'solicitud_rechazada'],
            Notificacion::where('usuario_id', $this->lider->id)->where('modulo', 'SGC')->orderBy('id')->pluck('tipo')->all());
        $rechazo = Notificacion::where('tipo', 'solicitud_rechazada')->first();
        $this->assertStringContainsString('Falta la casilla de responsable', $rechazo->mensaje);
        $this->actingAs($this->lider)->get($rechazo->url_destino)->assertOk();
    }
}
