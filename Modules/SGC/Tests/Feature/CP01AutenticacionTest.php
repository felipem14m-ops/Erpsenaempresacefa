<?php

namespace Modules\SGC\Tests\Feature;

use Modules\SGC\Tests\SgcTestCase;

class CP01AutenticacionTest extends SgcTestCase
{
    public function test_cp_aut_01_inicio_de_sesion_por_rol(): void
    {
        foreach ([['admin_sgc', 'admin'], ['calidad_sgc', 'resp-calidad'], ['lider.pecuaria@sena.edu.co', 'lider-area']] as [$id, $tablero]) {
            $this->entrar($id)->assertRedirect('/sgc/dashboard')->assertSessionHas('success');
            $this->get('/sgc/dashboard')->assertRedirect("/sgc/{$tablero}/dashboard");
            $nombre = auth()->user()->full_name;
            $this->get("/sgc/{$tablero}/dashboard")->assertOk()->assertSee("¡Bienvenido(a), {$nombre}!");
            $this->get('/login')->assertRedirect()->assertSessionHas('info', "Ya has iniciado sesión como {$nombre}");
            $this->post('/logout');
        }
        $this->assertNotNull($this->admin->fresh()->ultimo_acceso);
        $this->assertSame(0, $this->admin->fresh()->intentos_fallidos);
        foreach ([$this->admin, $this->calidad, $this->lider] as $u) {
            $this->assertBitacora('login_exitoso', ['usuario_id' => $u->id]);
        }
    }

    public function test_cp_aut_02_credenciales_invalidas(): void
    {
        $this->entrar('', '')->assertSessionHasErrors([
            'correo' => 'Debes ingresar tu correo electrónico o nombre de usuario.',
            'password' => 'Debes ingresar tu contraseña.']);
        $mensaje = ['correo' => 'Las credenciales ingresadas no coinciden con nuestros registros.'];
        $this->entrar('usuario_inexistente')->assertSessionHasErrors($mensaje)->assertSessionHasInput('correo', 'usuario_inexistente');
        $this->entrar('admin_sgc', 'ClaveErrada1')->assertSessionHasErrors($mensaje);
        $this->assertSame(1, $this->admin->fresh()->intentos_fallidos);
        $this->assertBitacora('login_fallido', ['resultado' => 'fallido']);
        $this->assertGuest();
    }

    public function test_cp_aut_03_bloqueo_tras_cinco_intentos(): void
    {
        $this->freezeSecond();
        $u = $this->usuario('lider_pruebas', 3);
        for ($i = 0; $i < 4; $i++) {
            $this->entrar('lider_pruebas', 'Error123');
        }
        $this->assertSame(4, $u->fresh()->intentos_fallidos);
        $this->assertNull($u->fresh()->bloqueado_hasta);
        $this->entrar('lider_pruebas', 'Error123');
        $this->assertTrue($u->fresh()->bloqueado_hasta->equalTo(now()->addMinutes(15)));
        $this->assertBitacora('login_bloqueado');
        $this->entrar('lider_pruebas')->assertSessionHasErrors(['correo' => 'Tu cuenta está temporalmente bloqueada por seguridad debido a múltiples intentos fallidos. Intenta nuevamente en 15 minuto(s).']);
        $this->assertGuest();
        $this->travel(16)->minutes();
        $this->entrar('lider_pruebas');
        $this->assertAuthenticatedAs($u);
        $this->assertSame(0, $u->fresh()->intentos_fallidos);
    }

    public function test_cp_aut_04_usuario_inactivo(): void
    {
        $u = $this->usuario('usuario_inactivo', 3, ['activo' => 0]);
        $this->entrar('usuario_inactivo')->assertRedirect('/login')
            ->assertSessionHasErrors(['correo' => 'Tu cuenta se encuentra desactivada en el sistema. Contacta al administrador institucional.']);
        $this->assertGuest();
        $this->assertStringContainsString('/login', $this->get('/sgc/dashboard')->headers->get('Location'));
        $this->assertBitacora('login_inactivo', ['resultado' => 'fallido']);
        $this->actingAs($this->admin)->post("/sgc/usuarios/{$u->id}/toggle-status");
        $this->post('/logout');
        $this->entrar('usuario_inactivo');
        $this->assertAuthenticatedAs($u);
    }

    public function test_cp_aut_05_cierre_de_sesion(): void
    {
        $this->entrar('admin_sgc');
        $sesion = session()->getId();
        $this->post('/logout')->assertRedirect('/login')->assertSessionHas('info', 'Has cerrado sesión exitosamente.');
        $this->assertGuest();
        $this->assertNotSame($sesion, session()->getId());
        $this->get('/sgc/usuarios')->assertSessionHas('warning', 'Debes iniciar sesión para acceder al módulo solicitado.');
        $this->assertBitacora('logout', ['usuario_id' => $this->admin->id]);
        $this->entrar('admin_sgc');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_cp_aut_06_registro_publico_deshabilitado(): void
    {
        $mensaje = 'El registro público está deshabilitado. Solicite su cuenta al Administrador del Sistema.';
        $this->get('/register')->assertRedirect('/login')->assertSessionHas('info', $mensaje);
        $this->post('/register', ['nombre' => 'Prueba', 'correo' => 'prueba@correo.com', 'password' => self::CLAVE])
            ->assertRedirect('/login')->assertSessionHas('info', $mensaje);
        $this->assertDatabaseCount('usuarios', 3);
        $this->entrar('prueba@correo.com')->assertSessionHasErrors(['correo' => 'Las credenciales ingresadas no coinciden con nuestros registros.']);
    }

    public function test_cp_aut_07_rutas_protegidas(): void
    {
        $r = $this->get('/sgc/usuarios')->assertSessionHas('warning', 'Debes iniciar sesión para acceder al módulo solicitado.');
        $this->assertStringEndsWith('/login?redirect=/sgc/usuarios', urldecode($r->headers->get('Location')));
        foreach (['usuarios', 'roles-permisos', 'trazabilidad', 'estructura-documental'] as $ruta) {
            $this->actingAs($this->lider)->get("/sgc/{$ruta}")->assertRedirect('/sgc/dashboard');
            $this->get('/sgc/dashboard')->assertRedirect('/sgc/lider-area/dashboard');
            $this->get('/sgc/lider-area/dashboard')->assertOk()
                ->assertSee('Acceso Denegado: Tu rol (Líder de Área) no cuenta con los permisos necesarios para acceder a esta sección del SGC.')
                ->assertDontSee('href="'.url("/sgc/{$ruta}").'"', false);
            $this->actingAs($this->admin)->get("/sgc/{$ruta}")->assertOk();
        }
    }
}
