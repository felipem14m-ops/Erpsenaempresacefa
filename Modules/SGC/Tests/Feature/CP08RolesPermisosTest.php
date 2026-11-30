<?php

namespace Modules\SGC\Tests\Feature;

use App\Models\Permiso;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Tests\SgcTestCase;

class CP08RolesPermisosTest extends SgcTestCase
{
    private const URL = '/sgc/roles-permisos';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin);
    }

    private function permiso(): Permiso
    {
        $p = Permiso::create(['modulo' => 'SGC', 'accion' => 'exportar_listado_maestro']);
        $p->roles()->attach(2);

        return $p;
    }

    public function test_cp_rol_01_matriz(): void
    {
        Permiso::create(['modulo' => 'SST', 'accion' => 'accion_sst']);
        $this->get(self::URL)->assertOk()->assertSee('crear_solicitud')->assertDontSee('accion_sst')
            ->assertViewHas('asignaciones', fn ($a) => $a->count() === DB::table('rol_permisos')->count());
    }

    public function test_cp_rol_02_crear(): void
    {
        $d = ['accion' => 'exportar_listado_maestro', 'descripcion' => 'Permite exportar', 'modulo' => 'SGC'];
        $this->post(self::URL.'/permisos', ['accion' => ''] + $d)
            ->assertSessionHasErrors(['accion' => 'El nombre de la acción del permiso es obligatorio.']);
        $this->post(self::URL.'/permisos', ['modulo' => 'SICA'] + $d)
            ->assertSessionHasErrors(['modulo' => 'El permiso debe pertenecer exclusivamente al módulo SGC.']);
        $this->post(self::URL.'/permisos', $d)
            ->assertSessionHas('success', "Permiso 'exportar_listado_maestro' creado correctamente para el SGC.");
        $this->assertBitacora('Creación', ['entidad' => 'permisos']);
    }

    public function test_cp_rol_03_editar(): void
    {
        $p = $this->permiso();
        $this->put(self::URL."/permisos/{$p->id}", ['accion' => str_repeat('a', 70)])
            ->assertSessionHasErrors(['accion' => 'El nombre de la acción no puede superar los 60 caracteres.']);
        $this->put(self::URL."/permisos/{$p->id}", ['accion' => $p->accion, 'descripcion' => 'Nueva'])
            ->assertSessionHas('success', 'Permiso actualizado.');
        $this->assertSame('Nueva', $p->fresh()->descripcion);
        $this->assertDatabaseHas('rol_permisos', ['rol_id' => 2, 'permiso_id' => $p->id]);
    }

    public function test_cp_rol_04_eliminar(): void
    {
        $base = Permiso::count();
        $p = $this->permiso();
        $this->delete(self::URL."/permisos/{$p->id}")
            ->assertSessionHas('success', "Permiso 'exportar_listado_maestro' eliminado correctamente.");
        $this->assertDatabaseMissing('rol_permisos', ['permiso_id' => $p->id]);
        $this->assertDatabaseCount('permisos', $base);
        $this->assertBitacora('Eliminación', ['entidad' => 'permisos']);
    }

    public function test_cp_rol_05_asignar_por_ajax(): void
    {
        $d = ['rol_id' => 3, 'permiso_id' => $this->permisoId('ver_reportes')];
        $this->actingAs($this->lider)->get('/sgc/reportes')->assertRedirect();
        $this->actingAs($this->admin)->postJson(self::URL.'/asignar', $d)->assertOk()
            ->assertJsonPath('message', "Permiso 'ver_reportes' asignado al rol Líder de Área.");
        $this->assertDatabaseHas('rol_permisos', $d);
        $this->assertBitacora('Modificación', ['entidad' => 'rol_permisos']);
        $this->actingAs($this->lider->fresh())->get('/sgc/reportes')->assertOk();
    }

    public function test_cp_rol_06_quitar_por_ajax(): void
    {
        $d = ['rol_id' => 3, 'permiso_id' => $this->permisoId('ver_reportes')];
        DB::table('rol_permisos')->insert($d);
        $this->postJson(self::URL.'/quitar', $d)->assertOk()
            ->assertJsonPath('message', "Permiso 'ver_reportes' retirado del rol Líder de Área.");
        $this->assertDatabaseMissing('rol_permisos', $d);
        $this->postJson(self::URL.'/asignar', ['rol_id' => 3, 'permiso_id' => 9999])
            ->assertJsonValidationErrors(['permiso_id' => 'El permiso seleccionado no es válido en el sistema.']);
        $this->actingAs($this->lider->fresh())->get('/sgc/reportes')->assertRedirect('/sgc/dashboard')->assertSessionHas('error');
    }

    public function test_cp_rol_07_usuarios_por_rol(): void
    {
        // El orden alfabético no coincide con el orden de los roles.
        $inactivo = $this->usuario('aaa_lider', 3, ['nombre_completo' => 'AAA Líder', 'activo' => 0]);
        $this->get(self::URL.'/usuarios')->assertOk()->assertSee('Inactivo')
            ->assertViewHas('usuarios', fn ($u) => $u->pluck('rol_id')->all() === [1, 2, 3, 3]);
        $inactivo->update(['rol_id' => 2]);
        $this->get(self::URL.'/usuarios')->assertViewHas('usuarios', fn ($u) => $u->pluck('rol_id')->all() === [1, 2, 2, 3]);
    }
}
