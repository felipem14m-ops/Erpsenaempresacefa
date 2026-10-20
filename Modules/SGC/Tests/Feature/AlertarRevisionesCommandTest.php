<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;
use Tests\TestCase;

class AlertarRevisionesCommandTest extends TestCase
{
    use RefreshDatabase;

    protected User $revisor;

    protected Documento $documentoProximo;

    protected Documento $documentoLejano;

    protected function setUp(): void
    {
        parent::setUp();

        // Rol Revisor
        $rolRevisorId = DB::table('roles')->insertGetId([
            'nombre' => 'Responsable de Calidad',
            'slug' => 'responsable_calidad',
            'descripcion' => 'Revisor SGC',
            'creado_en' => now(),
        ]);

        $permisoAprobar = DB::table('permisos')->insertGetId([
            'modulo' => 'SGC',
            'accion' => 'aprobar_solicitud',
            'descripcion' => 'Aprobar',
        ]);

        DB::table('rol_permisos')->insert([
            'rol_id' => $rolRevisorId,
            'permiso_id' => $permisoAprobar,
        ]);

        $this->revisor = User::create([
            'rol_id' => $rolRevisorId,
            'nombre_completo' => 'Revisor Calidad',
            'nombre_usuario' => 'revisor_sgc',
            'correo' => 'revisor@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $proceso = Proceso::create([
            'codigo' => 'DIR',
            'nombre' => 'Dirección',
            'activo' => 1,
        ]);

        $area = Area::create([
            'codigo' => 'DIR-G',
            'nombre' => 'Dirección General',
            'proceso_id' => $proceso->id,
            'activo' => 1,
        ]);

        $tipoDoc = TipoDocumento::create([
            'codigo' => 'POL',
            'nombre' => 'Política',
            'activo' => 1,
        ]);

        // Documento con revisión dentro de 15 días (<= 30 días)
        $this->documentoProximo = Documento::create([
            'codigo' => 'POL-DIR-001',
            'nombre' => 'Política de Calidad Institucional',
            'proceso_id' => $proceso->id,
            'area_id' => $area->id,
            'tipo_doc_id' => $tipoDoc->id,
            'responsable_id' => $this->revisor->id,
            'creado_por' => $this->revisor->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->subYear()->toDateString(),
            'fecha_publicacion' => now()->subYear(),
            'fecha_proxima_revision' => now()->addDays(15)->toDateString(),
            'creado_en' => now()->subYear(),
        ]);

        // Documento con revisión lejana (a 90 días)
        $this->documentoLejano = Documento::create([
            'codigo' => 'POL-DIR-002',
            'nombre' => 'Política Ambiental',
            'proceso_id' => $proceso->id,
            'area_id' => $area->id,
            'tipo_doc_id' => $tipoDoc->id,
            'responsable_id' => $this->revisor->id,
            'creado_por' => $this->revisor->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->toDateString(),
            'fecha_publicacion' => now(),
            'fecha_proxima_revision' => now()->addDays(90)->toDateString(),
            'creado_en' => now(),
        ]);
    }

    public function test_comando_genera_alerta_para_documento_proximo_y_es_idempotente(): void
    {
        // 1. Ejecutar el comando por primera vez
        $this->artisan('sgc:alertar-revisiones')
            ->expectsOutputToContain('Nuevas alertas generadas: 1')
            ->assertExitCode(0);

        // Verificar que se creó la alerta para el revisor respecto al documento próximo
        $this->assertDatabaseHas('notificaciones', [
            'usuario_id' => $this->revisor->id,
            'modulo' => 'SGC',
            'tipo' => TipoNotificacionSgc::ALERTA_REVISION->value,
            'entidad' => 'documentos',
            'entidad_id' => $this->documentoProximo->id,
            'leida' => 0,
        ]);

        // Verificar que NO se creó alerta para el documento lejano
        $this->assertDatabaseMissing('notificaciones', [
            'modulo' => 'SGC',
            'tipo' => TipoNotificacionSgc::ALERTA_REVISION->value,
            'entidad_id' => $this->documentoLejano->id,
        ]);

        // 2. Ejecutar el comando por segunda vez (comprobar idempotencia)
        $this->artisan('sgc:alertar-revisiones')
            ->expectsOutputToContain('Nuevas alertas generadas: 0')
            ->assertExitCode(0);

        // El conteo de alertas en la BD sigue siendo 1, sin duplicados
        $conteo = DB::table('notificaciones')
            ->where('modulo', 'SGC')
            ->where('tipo', TipoNotificacionSgc::ALERTA_REVISION->value)
            ->where('entidad_id', $this->documentoProximo->id)
            ->count();

        $this->assertEquals(1, $conteo);
    }
}
