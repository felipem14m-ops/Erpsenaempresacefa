<?php

namespace Modules\SGC\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Tests\SgcTestCase;

class CP07EstructuraTest extends SgcTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin);
    }

    private function eva(): Proceso
    {
        return Proceso::create(['codigo' => 'EVA', 'nombre' => 'Evaluación y Mejora', 'activo' => 1]);
    }

    private function pl(string $nombre = 'Plan de Trabajo'): TipoDocumento
    {
        return TipoDocumento::create(['codigo' => 'PL', 'nombre' => $nombre, 'activo' => 1]);
    }

    public function test_cp_est_01_registrar_proceso(): void
    {
        $this->get('/sgc/estructura-documental')->assertOk();
        $this->post('/sgc/procesos', [])->assertSessionHasErrors([
            'codigo' => 'El código del proceso es obligatorio.', 'nombre' => 'El nombre del proceso es obligatorio.']);
        $this->post('/sgc/procesos', ['codigo' => 'PRO', 'nombre' => 'X'])
            ->assertSessionHasErrors(['codigo' => 'El código ingresado ya se encuentra registrado para otro proceso.']);
        $this->post('/sgc/procesos', ['codigo' => 'EVA', 'nombre' => 'Evaluación y Mejora'])
            ->assertSessionHas('success', "Proceso 'Evaluación y Mejora' (EVA) registrado exitosamente.");
        $this->assertDatabaseHas('procesos', ['codigo' => 'EVA', 'activo' => 1]);
        $this->assertBitacora('crear_proceso');
    }

    public function test_cp_est_02_editar_proceso(): void
    {
        $p = $this->eva();
        $this->put("/sgc/procesos/{$p->id}", ['codigo' => 'EVA', 'nombre' => 'Evaluación, Control y Mejora'])
            ->assertSessionHas('success', "Proceso 'Evaluación, Control y Mejora' actualizado correctamente.");
        $this->put("/sgc/procesos/{$p->id}", ['codigo' => 'PRO', 'nombre' => 'X'])
            ->assertSessionHasErrors(['codigo' => 'El código ingresado ya se encuentra registrado para otro proceso.']);
        $this->assertSame('EVA', $p->fresh()->codigo);
    }

    public function test_cp_est_03_estado_proceso(): void
    {
        $p = $this->eva();
        foreach (['desactivado' => false, 'activado' => true] as $texto => $visible) {
            $this->post("/sgc/procesos/{$p->id}/toggle-status")->assertSessionHas('success', "El proceso 'Evaluación y Mejora' ha sido {$texto}.");
            $this->get('/sgc/documentos/create')->assertViewHas('procesos', fn ($c) => $c->contains($p) === $visible);
            $this->get('/sgc/lider-area/solicitudes')->assertViewHas('procesos', fn ($c) => $c->contains($p) === $visible);
        }
    }

    public function test_cp_est_04_eliminar_proceso(): void
    {
        $this->delete("/sgc/procesos/{$this->proceso->id}")
            ->assertSessionHas('error', "No se puede eliminar el proceso 'Producción' porque contiene áreas o documentos asociados.");
        $this->assertModelExists($this->proceso);
        $p = $this->eva();
        $this->delete("/sgc/procesos/{$p->id}")->assertSessionHas('success', 'Proceso eliminado correctamente.');
        $this->assertModelMissing($p);
        $this->assertBitacora('eliminar_proceso');
    }

    public function test_cp_est_05_registrar_area(): void
    {
        $d = ['codigo' => 'APC', 'nombre' => 'Apicultura', 'proceso_id' => $this->proceso->id];
        $this->post('/sgc/areas', ['proceso_id' => ''] + $d)
            ->assertSessionHasErrors(['proceso_id' => 'Debe seleccionar el proceso al que pertenece esta área.']);
        $this->post('/sgc/areas', $d + ['imagen' => UploadedFile::fake()->create('manual.pdf', 10)])
            ->assertSessionHasErrors(['imagen' => 'El archivo cargado debe ser una imagen válida.']);
        $this->post('/sgc/areas', $d + ['imagen' => UploadedFile::fake()->create('imagen_3mb.png', 3072)])
            ->assertSessionHasErrors(['imagen' => 'La imagen no puede superar los 2 MB de tamaño.']);
        $this->post('/sgc/areas', $d + ['imagen' => UploadedFile::fake()->create('apicultura.jpg', 800)])
            ->assertSessionHas('success', "Área 'Apicultura' (APC) registrada exitosamente.");
        $a = Area::where('codigo', 'APC')->firstOrFail();
        Storage::disk('public')->assertExists($a->imagen);
        $this->getJson('/sgc/public/areas')->assertJsonFragment(['nombre' => 'Apicultura', 'imagen_url' => $a->imagen_url]);
    }

    public function test_cp_est_06_editar_area(): void
    {
        $a = $this->nuevaArea('APC', 'Apicultura');
        Storage::disk('public')->put('areas/vieja.jpg', 'x');
        $a->update(['imagen' => 'areas/vieja.jpg']);
        $d = ['codigo' => 'APC', 'nombre' => 'Apicultura y Meliponicultura', 'proceso_id' => $this->proceso->id];
        $this->put("/sgc/areas/{$a->id}", $d + ['imagen' => UploadedFile::fake()->create('apicultura_v2.png', 10)])
            ->assertSessionHas('success', "Área 'Apicultura y Meliponicultura' actualizada correctamente.");
        Storage::disk('public')->assertExists($a->fresh()->imagen);
        Storage::disk('public')->assertMissing('areas/vieja.jpg');
        $this->put("/sgc/areas/{$a->id}", ['codigo' => 'PEC'] + $d)
            ->assertSessionHasErrors(['codigo' => 'El código ingresado ya se encuentra registrado para otra área.']);
    }

    public function test_cp_est_07_estado_area(): void
    {
        $a = $this->nuevaArea('APC', 'Apicultura');
        foreach (['desactivada' => false, 'activada' => true] as $texto => $visible) {
            $this->post("/sgc/areas/{$a->id}/toggle-status")->assertSessionHas('success', "El área 'Apicultura' ha sido {$texto}.");
            $this->assertSame($visible, collect($this->getJson('/sgc/public/areas')->json('areas'))->contains('id', $a->id));
            $this->get('/sgc/lider-area/solicitudes')->assertViewHas('areas', fn ($c) => $c->contains($a) === $visible);
        }
    }

    public function test_cp_est_08_eliminar_area(): void
    {
        $this->documento();
        $this->delete("/sgc/areas/{$this->area->id}")
            ->assertSessionHas('error', "No se puede eliminar el área 'Pecuaria' porque tiene documentos vinculados.");
        $a = $this->nuevaArea('APC', 'Apicultura');
        Storage::disk('public')->put('areas/a.jpg', 'x');
        $a->update(['imagen' => 'areas/a.jpg']);
        $this->delete("/sgc/areas/{$a->id}")->assertSessionHas('success', 'Área eliminada correctamente.');
        $this->assertModelMissing($a);
        Storage::disk('public')->assertMissing('areas/a.jpg');
        $this->assertBitacora('eliminar_area');
    }

    public function test_cp_est_09_registrar_tipo(): void
    {
        $this->post('/sgc/tipos-documento', [])->assertSessionHasErrors([
            'codigo' => 'La sigla o código del tipo documental es obligatorio (ej: FO, IT, PR, MN, GU).',
            'nombre' => 'El nombre del tipo documental es obligatorio.']);
        $this->post('/sgc/tipos-documento', ['codigo' => 'GUI', 'nombre' => 'X'])
            ->assertSessionHasErrors(['codigo' => 'La sigla o código ingresado ya se encuentra registrado para otro tipo documental.']);
        $this->post('/sgc/tipos-documento', ['codigo' => 'PL', 'nombre' => 'Plan'])
            ->assertSessionHas('success', "Tipo documental 'Plan' (PL) registrado exitosamente.");
        $this->get('/sgc/documentos/create')->assertViewHas('tiposDoc', fn ($t) => $t->contains('codigo', 'PL'));
    }

    public function test_cp_est_10_editar_tipo(): void
    {
        $t = $this->pl('Plan');
        $this->put("/sgc/tipos-documento/{$t->id}", ['codigo' => 'PL', 'nombre' => str_repeat('a', 90)])
            ->assertSessionHasErrors(['nombre' => 'El nombre no puede superar los 80 caracteres.']);
        $this->put("/sgc/tipos-documento/{$t->id}", ['codigo' => 'PL', 'nombre' => 'Plan de Trabajo'])
            ->assertSessionHas('success', "Tipo documental 'Plan de Trabajo' actualizado correctamente.");
        $this->assertSame('PL', $t->fresh()->codigo);
    }

    public function test_cp_est_11_estado_tipo(): void
    {
        $t = $this->pl();
        foreach (['desactivado' => false, 'activado' => true] as $texto => $visible) {
            $this->post("/sgc/tipos-documento/{$t->id}/toggle-status")
                ->assertSessionHas('success', "El tipo documental 'Plan de Trabajo' ha sido {$texto}.");
            $this->get('/sgc/documentos/create')->assertViewHas('tiposDoc', fn ($c) => $c->contains($t) === $visible);
            $this->get('/sgc/lider-area/solicitudes')->assertViewHas('tiposDoc', fn ($c) => $c->contains($t) === $visible);
        }
    }

    public function test_cp_est_12_eliminar_tipo(): void
    {
        $this->documento();
        $this->delete("/sgc/tipos-documento/{$this->tipo->id}")
            ->assertSessionHas('error', "No se puede eliminar el tipo documental 'Guía' porque está asignado a documentos existentes.");
        $t = $this->pl();
        $this->delete("/sgc/tipos-documento/{$t->id}")->assertSessionHas('success', 'Tipo documental eliminado correctamente.');
        $this->assertModelMissing($t);
        $this->assertBitacora('eliminar_tipo_documento');
    }
}
