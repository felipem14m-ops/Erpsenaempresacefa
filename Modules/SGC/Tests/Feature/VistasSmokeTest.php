<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\VersionDoc;
use Tests\TestCase;

class VistasSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Documento $documentoVigente;

    protected function setUp(): void
    {
        parent::setUp();

        $rolAdminId = DB::table('roles')->insertGetId([
            'nombre' => 'Administrador SGC',
            'slug' => 'administrador_sgc',
            'descripcion' => 'Administrador general',
            'creado_en' => now(),
        ]);

        $permAdmin = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'gestionar_roles_permisos', 'descripcion' => 'Admin']);
        $permDocs = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'consultar_documento', 'descripcion' => 'Consultar Docs']);
        $permVersiones = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'gestionar_versiones', 'descripcion' => 'Versiones']);

        DB::table('rol_permisos')->insert([
            ['rol_id' => $rolAdminId, 'permiso_id' => $permAdmin],
            ['rol_id' => $rolAdminId, 'permiso_id' => $permDocs],
            ['rol_id' => $rolAdminId, 'permiso_id' => $permVersiones],
        ]);

        $this->admin = User::create([
            'rol_id' => $rolAdminId,
            'nombre_completo' => 'Administrador SGC',
            'nombre_usuario' => 'admin_sgc',
            'correo' => 'admin_sgc@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $proceso = Proceso::create([
            'codigo' => 'GE',
            'nombre' => 'Gestión Estratégica',
            'descripcion' => 'Proceso estratégico',
            'activo' => 1,
        ]);

        $area = Area::create([
            'codigo' => 'DIR',
            'nombre' => 'Dirección General',
            'proceso_id' => $proceso->id,
            'activo' => 1,
        ]);

        $tipoDoc = TipoDocumento::create([
            'codigo' => 'MAN',
            'nombre' => 'Manual',
            'descripcion' => 'Manual institucional',
            'activo' => 1,
        ]);

        $this->documentoVigente = Documento::create([
            'codigo' => 'MAN-GE-01',
            'nombre' => 'Manual de Calidad Institucional',
            'proceso_id' => $proceso->id,
            'area_id' => $area->id,
            'tipo_doc_id' => $tipoDoc->id,
            'responsable_id' => $this->admin->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->toDateString(),
            'fecha_publicacion' => now(),
            'creado_por' => $this->admin->id,
        ]);

        VersionDoc::create([
            'documento_id' => $this->documentoVigente->id,
            'numero_version' => '1.0',
            'descripcion_cambio' => 'Versión inicial aprobada',
            'archivo_ruta' => 'sgc/documentos/dummy.pdf',
            'archivo_nombre' => 'dummy.pdf',
            'archivo_tamano_kb' => 100,
            'archivo_formato' => 'pdf',
            'estado' => EstadoDocumento::VIGENTE->value,
            'creado_por' => $this->admin->id,
        ]);
    }

    public function test_vista_publica_welcome_renderiza_sin_errores(): void
    {
        $response = $this->get('/sgc');

        $response->assertStatus(200);
        $response->assertSee('Manual de Calidad Institucional');
        $response->assertSee('MAN-GE-01');
    }

    public function test_vista_gestion_documentos_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/documentos');

        $response->assertStatus(200);
        $response->assertSee('MAN-GE-01');
    }

    public function test_vista_historial_versiones_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/versiones/historial/' . $this->documentoVigente->id);

        $response->assertStatus(200);
        $response->assertSee('MAN-GE-01');
        $response->assertSee('Vigente');
    }

    public function test_vista_listado_versiones_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/versiones');

        $response->assertStatus(200);
        $response->assertSee('MAN-GE-01');
    }

    public function test_dashboard_admin_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Bienvenido, Administrador SGC');
        $response->assertSee('Documentos Vigentes');
    }

    public function test_dashboard_resp_calidad_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/resp-calidad/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Bienvenido, Administrador SGC');
        $response->assertSee('Solicitudes Pendientes');
    }

    public function test_dashboard_lider_area_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/lider-area/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Bienvenido, Administrador SGC');
        $response->assertSee('Mis Solicitudes Radicadas');
    }

    public function test_vista_documentos_vigentes_lider_renderiza_sin_errores(): void
    {
        $response = $this->actingAs($this->admin)->get('/sgc/documentos-vigentes');

        $response->assertStatus(200);
        $response->assertSee('MAN-GE-01');
    }
}
