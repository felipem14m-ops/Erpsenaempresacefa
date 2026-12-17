<?php

namespace Modules\SGC\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Modules\SGC\Tests\SgcTestCase;

/**
 * CP14 · Arquitectura del backend
 * Protege la organización del módulo: cada pieza en la carpeta de su dominio,
 * validación en FormRequests y controladores sin métodos huérfanos.
 */
class CP14ArquitecturaBackendTest extends SgcTestCase
{
    private function php(string $carpeta): array
    {
        $base = module_path('SGC', $carpeta);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        $archivos = [];
        foreach ($it as $f) {
            if ($f->getExtension() === 'php') {
                $archivos[] = $f->getPathname();
            }
        }

        return $archivos;
    }

    public function test_cada_namespace_coincide_con_su_carpeta(): void
    {
        $raiz = str_replace('\\', '/', module_path('SGC')).'/';
        foreach (['Actions', 'Services', 'Reportes', 'Http', 'Events', 'Listeners', 'Models', 'Enums', 'DTOs', 'Exceptions'] as $carpeta) {
            foreach ($this->php($carpeta) as $archivo) {
                $relativo = substr(str_replace('\\', '/', dirname($archivo)), strlen($raiz));
                $esperado = 'Modules\\SGC\\'.str_replace('/', '\\', $relativo);
                $this->assertStringContainsString("namespace {$esperado};", file_get_contents($archivo), "{$archivo} no está en el namespace de su carpeta.");
            }
        }
    }

    public function test_actions_y_services_estan_agrupados_por_dominio(): void
    {
        foreach (['Actions', 'Services'] as $carpeta) {
            $sueltos = glob(module_path('SGC', $carpeta).'/*.php');
            $this->assertSame([], $sueltos, "{$carpeta}/ solo debe contener subcarpetas por dominio.");
        }
        $this->assertSame([], glob(module_path('SGC', 'Http/Requests').'/*.php'), 'Cada Request va en la carpeta de su entidad.');
    }

    public function test_los_controladores_validan_con_form_requests(): void
    {
        foreach ($this->php('Http/Controllers') as $archivo) {
            $codigo = file_get_contents($archivo);
            // Se permite validar filtros de listados (fechas); los formularios que escriben usan FormRequest.
            preg_match_all('/function (store|update|cambiarEstado|aprobar|rechazar)\([^)]*\)\s*\{(.{0,200})/s', $codigo, $m);
            foreach ($m[2] as $i => $inicio) {
                $this->assertStringNotContainsString('->validate(', $inicio, basename($archivo)."::{$m[1][$i]} valida en línea; usa un FormRequest.");
            }
        }
    }

    public function test_todo_metodo_publico_de_controlador_tiene_ruta(): void
    {
        $acciones = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => $r->getActionName())->all();
        foreach ($this->php('Http/Controllers') as $archivo) {
            $clase = 'Modules\\SGC\\Http\\Controllers\\'.basename($archivo, '.php');
            $reflejo = new \ReflectionClass($clase);
            // Métodos que llegan por traits (p. ej. RegistraBitacora::registrar) no son acciones HTTP.
            $deTraits = collect($reflejo->getTraits())->flatMap(fn ($t) => array_map(fn ($m) => $m->name, $t->getMethods()))->all();
            foreach ($reflejo->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                if ($metodo->class !== $clase || $metodo->isConstructor() || in_array($metodo->name, $deTraits, true)) {
                    continue;
                }
                $this->assertContains("{$clase}@{$metodo->name}", $acciones, "{$clase}::{$metodo->name} no tiene ruta (código muerto).");
            }
        }
    }
}
