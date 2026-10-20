<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Feature;

use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Tests\TestCase;

class NotificacionesCampanitaTest extends TestCase
{
    use RefreshDatabase;

    protected User $usuarioA;

    protected User $usuarioB;

    protected function setUp(): void
    {
        parent::setUp();

        $rolId = DB::table('roles')->insertGetId([
            'nombre' => 'Rol Test SGC',
            'slug' => 'rol_test_sgc',
            'descripcion' => 'Rol para pruebas',
            'creado_en' => now(),
        ]);

        $permisoId = DB::table('permisos')->insertGetId([
            'modulo' => 'SGC',
            'accion' => 'consultar_documento',
            'descripcion' => 'Acceso SGC',
        ]);

        DB::table('rol_permisos')->insert([
            'rol_id' => $rolId,
            'permiso_id' => $permisoId,
        ]);

        $this->usuarioA = User::create([
            'rol_id' => $rolId,
            'nombre_completo' => 'Usuario A',
            'nombre_usuario' => 'usuario_a',
            'correo' => 'a@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $this->usuarioB = User::create([
            'rol_id' => $rolId,
            'nombre_completo' => 'Usuario B',
            'nombre_usuario' => 'usuario_b',
            'correo' => 'b@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);
    }

    public function test_notificador_crea_notificacion_con_modulo_sgc(): void
    {
        $notificador = app(Notificador::class);
        $notificacion = $notificador->enviar(
            usuario: $this->usuarioA,
            tipo: TipoNotificacionSgc::SOLICITUD_RADICADA,
            titulo: 'Nueva Solicitud',
            mensaje: 'Se ha radicado SOL-2026-0001',
            entidad: 'solicitudes',
            entidadId: 1
        );

        $this->assertDatabaseHas('notificaciones', [
            'id' => $notificacion->id,
            'usuario_id' => $this->usuarioA->id,
            'modulo' => 'SGC',
            'tipo' => TipoNotificacionSgc::SOLICITUD_RADICADA->value,
            'titulo' => 'Nueva Solicitud',
            'leida' => 0,
        ]);
    }

    public function test_resumen_endpoint_devuelve_contador_y_ultimas_notificaciones(): void
    {
        $notificador = app(Notificador::class);

        // Crear 3 notificaciones para A
        for ($i = 1; $i <= 3; $i++) {
            $notificador->enviar(
                usuario: $this->usuarioA,
                tipo: TipoNotificacionSgc::SOLICITUD_RADICADA,
                titulo: "Notificación {$i}",
                mensaje: "Mensaje {$i}",
                entidad: 'solicitudes',
                entidadId: $i
            );
        }

        // Crear 1 notificación de otro módulo para A (no debe contarse en SGC)
        Notificacion::create([
            'usuario_id' => $this->usuarioA->id,
            'modulo' => 'SST',
            'tipo' => 'alerta',
            'titulo' => 'Alerta SST',
            'mensaje' => 'Mensaje SST',
            'leida' => 0,
        ]);

        $response = $this->actingAs($this->usuarioA)->getJson(route('sgc.notificaciones.resumen'));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'total_no_leidas' => 3,
            ]);

        $this->assertCount(3, $response->json('notificaciones'));
    }

    public function test_marcar_como_leida_funciona_para_propietario(): void
    {
        $notificador = app(Notificador::class);
        $notif = $notificador->enviar(
            usuario: $this->usuarioA,
            tipo: TipoNotificacionSgc::SOLICITUD_EN_REVISION,
            titulo: 'En revisión',
            mensaje: 'Su solicitud está en revisión',
            entidad: 'solicitudes',
            entidadId: 1
        );

        $response = $this->actingAs($this->usuarioA)->postJson(route('sgc.notificaciones.leer', $notif->id));

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertEquals(1, (int) $notif->fresh()->leida);
        $this->assertNotNull($notif->fresh()->leida_en);
    }

    public function test_usuario_no_puede_marcar_notificacion_de_otro_usuario(): void
    {
        $notificador = app(Notificador::class);
        $notif = $notificador->enviar(
            usuario: $this->usuarioB,
            tipo: TipoNotificacionSgc::SOLICITUD_EN_REVISION,
            titulo: 'Privada B',
            mensaje: 'Mensaje para B',
            entidad: 'solicitudes',
            entidadId: 1
        );

        // Usuario A intenta marcar como leída la notificación de B
        $response = $this->actingAs($this->usuarioA)->postJson(route('sgc.notificaciones.leer', $notif->id));

        $response->assertStatus(403);
        $this->assertEquals(0, (int) $notif->fresh()->leida);
    }

    public function test_marcar_todas_como_leidas(): void
    {
        $notificador = app(Notificador::class);
        $notificador->enviar($this->usuarioA, TipoNotificacionSgc::SOLICITUD_RADICADA, 'N1', 'M1');
        $notificador->enviar($this->usuarioA, TipoNotificacionSgc::SOLICITUD_RADICADA, 'N2', 'M2');

        $response = $this->actingAs($this->usuarioA)->postJson(route('sgc.notificaciones.leer-todas'));

        $response->assertOk()->assertJson(['success' => true]);

        $noLeidas = Notificacion::delModulo('SGC')->deUsuario($this->usuarioA->id)->noLeidas()->count();
        $this->assertEquals(0, $noLeidas);
    }
}
