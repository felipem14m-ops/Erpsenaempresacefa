<?php

namespace Modules\SGC\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Tests\SgcTestCase;

class CP09UsuariosTest extends SgcTestCase
{
    private const UNICO = 'Ya existe un Responsable de Calidad activo. Desactívalo antes de asignar este rol a otro usuario.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin);
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['nombre_completo' => 'María Fernanda López', 'nombre_usuario' => 'lider_agricola',
            'correo' => 'lider.agricola@sena.edu.co', 'rol_id' => 3, 'password' => self::CLAVE, 'activo' => 1];
    }

    public function test_cp_usu_01_listado(): void
    {
        foreach (range(1, 12) as $i) {
            $this->usuario("pecuaria_{$i}", 3);
        }
        $this->get('/sgc/usuarios')->assertOk()->assertViewHas('users', fn ($u) => $u->count() === 10 && $u->total() === 15);
        $this->get('/sgc/usuarios?search=pecuaria&rol_id=3&page=2')
            ->assertViewHas('users', fn ($u) => $u->total() === 13 && $u->count() === 3 && str_contains($u->url(1), 'search=pecuaria'));
    }

    public function test_cp_usu_02_registrar(): void
    {
        $d = $this->datos();
        unset($d['activo']);
        $this->post('/sgc/usuarios', $d)->assertSessionHas('success', 'Usuario registrado exitosamente en el módulo SGC.');
        $u = User::where('nombre_usuario', 'lider_agricola')->firstOrFail();
        $this->assertTrue($u->activo);
        $this->assertNotSame(self::CLAVE, $u->password_hash);
        $this->assertBitacora('Creación', ['entidad' => 'usuarios', 'entidad_id' => $u->id]);
        $this->post('/logout');
        $this->entrar('lider_agricola');
        $this->assertAuthenticatedAs($u);
    }

    public function test_cp_usu_03_validaciones(): void
    {
        $this->usuario('lider_agricola', 3, ['correo' => 'lider.agricola@sena.edu.co']);
        $this->post('/sgc/usuarios', [])->assertSessionHasErrors([
            'nombre_completo' => 'El nombre completo es obligatorio.', 'nombre_usuario' => 'El nombre de usuario es obligatorio.',
            'correo' => 'El correo electrónico institucional es obligatorio.', 'rol_id' => 'Debe seleccionar un rol para el usuario.',
            'password' => 'La contraseña es obligatoria.']);
        $this->post('/sgc/usuarios', $this->datos(['correo' => 'correo_invalido']))
            ->assertSessionHasErrors(['correo' => 'Debe ingresar un correo electrónico válido.']);
        $this->post('/sgc/usuarios', $this->datos(['password' => '1234']))->assertSessionHasErrors([
            'nombre_usuario' => 'El nombre de usuario ya se encuentra registrado.',
            'correo' => 'El correo electrónico ya está registrado en el sistema.',
            'password' => 'La contraseña debe tener al menos 8 caracteres.'])->assertSessionHasInput('nombre_completo', 'María Fernanda López');
        $this->assertDatabaseCount('usuarios', 4);
    }

    public function test_cp_usu_04_editar(): void
    {
        $u = $this->usuario('lider_agricola', 3, ['correo' => 'lider.agricola@sena.edu.co']);
        $url = "/sgc/usuarios/{$u->id}";
        $d = $this->datos(['nombre_completo' => 'María Fernanda López Ruiz']);
        $this->put($url, ['password' => ''] + $d)->assertSessionHas('success', 'Usuario actualizado exitosamente.');
        $this->assertTrue(Hash::check(self::CLAVE, $u->fresh()->password_hash));
        $b = Bitacora::where('accion', 'Modificación')->firstOrFail();
        $this->assertSame('Usuario lider_agricola', $b->datos_anteriores['nombre']);
        $this->assertSame('María Fernanda López Ruiz', $b->datos_nuevos['nombre']);
        $this->put($url, ['correo' => 'lider.pecuaria@sena.edu.co'] + $d)
            ->assertSessionHasErrors(['correo' => 'El correo electrónico ya está registrado por otro usuario.']);
        $this->put($url, ['password' => '12345'] + $d)
            ->assertSessionHasErrors(['password' => 'Si ingresa una nueva contraseña, debe tener al menos 8 caracteres.']);
        $this->put($url, ['password' => 'Nueva2026*'] + $d);
        $this->assertTrue(Hash::check('Nueva2026*', $u->fresh()->password_hash));
    }

    public function test_cp_usu_05_estado(): void
    {
        $url = "/sgc/usuarios/{$this->lider->id}/toggle-status";
        $this->post($url)->assertSessionHas('success', "El usuario {$this->lider->nombre_completo} ha sido desactivado.");
        $this->post('/logout');
        $this->entrar('lider_pecuaria')->assertSessionHasErrors('correo');
        $this->actingAs($this->admin)->post($url)
            ->assertSessionHas('success', "El usuario {$this->lider->nombre_completo} ha sido activado.");
        $this->assertSame(2, Bitacora::where('accion', 'Modificación')->where('entidad_id', $this->lider->id)->count());
        $this->post('/logout');
        $this->entrar('lider_pecuaria');
        $this->assertAuthenticatedAs($this->lider);
    }

    public function test_cp_usu_06_eliminar(): void
    {
        $this->delete("/sgc/usuarios/{$this->admin->id}")
            ->assertSessionHas('error', 'No puede eliminar su propia cuenta de usuario en sesión activa.');
        $this->solicitud();
        $this->delete("/sgc/usuarios/{$this->lider->id}")->assertSessionHas('warning');
        $this->assertFalse($this->lider->fresh()->activo);
        $t = $this->usuario('usuario_temporal', 3);
        $this->delete("/sgc/usuarios/{$t->id}")->assertSessionHas('success', "Usuario '{$t->nombre_completo}' eliminado correctamente.");
        $this->assertModelMissing($t);
        foreach ([$this->admin, $this->lider, $t] as $u) {
            $this->assertDatabaseHas('bitacora', ['entidad' => 'usuarios', 'entidad_id' => $u->id]);
        }
    }

    public function test_cp_usu_07_unico_responsable_activo(): void
    {
        $suplente = $this->datos(['nombre_usuario' => 'calidad_suplente', 'correo' => 'calidad.suplente@sena.edu.co', 'rol_id' => 2]);
        $this->post('/sgc/usuarios', $suplente)->assertSessionHasErrors(['rol_id' => self::UNICO]);
        $edicion = ['nombre_completo' => 'X', 'nombre_usuario' => 'lider_pecuaria', 'correo' => 'lider.pecuaria@sena.edu.co', 'rol_id' => 2, 'activo' => 1];
        $this->put("/sgc/usuarios/{$this->lider->id}", $edicion)->assertSessionHasErrors(['rol_id' => self::UNICO]);

        // El responsable vigente sí puede editar su propia cuenta.
        $this->put("/sgc/usuarios/{$this->calidad->id}", ['nombre_usuario' => 'calidad_sgc', 'correo' => $this->calidad->correo] + $edicion)
            ->assertSessionHas('success', 'Usuario actualizado exitosamente.');
        $this->post("/sgc/usuarios/{$this->calidad->id}/toggle-status");
        $this->post('/sgc/usuarios', $suplente)->assertSessionHas('success');
        $this->post("/sgc/usuarios/{$this->calidad->id}/toggle-status")->assertSessionHas('error', self::UNICO);
        $this->assertFalse($this->calidad->fresh()->activo);
    }
}
