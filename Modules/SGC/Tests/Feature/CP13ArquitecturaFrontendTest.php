<?php

namespace Modules\SGC\Tests\Feature;

use Modules\SGC\Tests\SgcTestCase;

/**
 * Protege la arquitectura del frontend del SGC:
 * - Todo archivo del manifiesto de estilos y scripts existe.
 * - Las vistas no enlazan CSS/JS del módulo por fuera de los manifiestos.
 * - Las pantallas usan el encabezado estándar <x-sgc::encabezado-pagina>.
 */
class CP13ArquitecturaFrontendTest extends SgcTestCase
{
    private function vistas(): array
    {
        $raiz = module_path('SGC', 'Resources/views');
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz));
        $archivos = [];
        foreach ($iterador as $archivo) {
            if (str_ends_with($archivo->getFilename(), '.blade.php')) {
                $archivos[] = $archivo->getPathname();
            }
        }

        return $archivos;
    }

    public function test_los_manifiestos_apuntan_a_archivos_existentes(): void
    {
        foreach (['estilos' => 'css', 'scripts' => 'js'] as $manifiesto => $tipo) {
            $contenido = file_get_contents(module_path('SGC', "Resources/views/layouts/partials/{$manifiesto}.blade.php"));
            preg_match_all("/'([a-z]+\/[a-z0-9-]+\.{$tipo})'/", $contenido, $m);
            $this->assertNotEmpty($m[1], "El manifiesto {$manifiesto} no declara archivos.");
            foreach ($m[1] as $ruta) {
                $this->assertFileExists(public_path("modules/sgc/{$tipo}/{$ruta}"), "Falta {$tipo}/{$ruta}");
            }
        }
    }

    public function test_las_vistas_internas_no_enlazan_recursos_sueltos(): void
    {
        foreach ($this->vistas() as $vista) {
            $nombre = str_replace('\\', '/', $vista);
            // La portada pública y los PDF tienen su propio <head>.
            if (preg_match('#/(publico/|pdf/|documentos/vista-previa|layouts/partials/)#', $nombre)) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression(
                '#asset\([\'"]modules/sgc/(css|js)/#',
                file_get_contents($vista),
                "{$nombre} enlaza CSS/JS directamente; agrégalo al manifiesto."
            );
        }
    }

    public function test_las_pantallas_principales_usan_el_encabezado_estandar(): void
    {
        $this->actingAs($this->admin);
        foreach (['/sgc/usuarios', '/sgc/documentos', '/sgc/estructura-documental', '/sgc/trazabilidad', '/sgc/versiones'] as $url) {
            $this->get($url)->assertOk()->assertSee('ds-pagina', false);
        }
    }

    public function test_cada_rol_ve_sus_modulos_con_los_componentes_del_sistema(): void
    {
        $this->actingAs($this->calidad)->get('/sgc/solicitudes')->assertOk()
            ->assertSee('ds-indicadores', false)->assertSee('En revisión');
        $this->actingAs($this->lider)->get('/sgc/lider-area/solicitudes')->assertOk()
            ->assertSee('ds-pagina', false)->assertSee('ds-indicador', false);
        $this->actingAs($this->admin)->get('/sgc/admin/solicitudes')->assertOk()
            ->assertSee('ds-indicadores', false);
        foreach ([$this->admin, $this->calidad, $this->lider] as $usuario) {
            $this->actingAs($usuario)->get('/sgc/notificaciones/todas')->assertOk()
                ->assertSee('Centro de notificaciones')->assertSee('ds-tarjeta', false);
        }
    }
}
