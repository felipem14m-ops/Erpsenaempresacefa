<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Actions\AprobarSolicitud;
use Modules\SGC\Actions\PublicarVersion;
use Modules\SGC\Actions\RadicarSolicitud;
use Modules\SGC\Actions\RechazarSolicitud;
use Modules\SGC\DTOs\AprobarSolicitudDTO;
use Modules\SGC\DTOs\RadicarSolicitudDTO;
use Modules\SGC\DTOs\RechazarSolicitudDTO;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Events\FalloPublicacion;
use Modules\SGC\Events\SolicitudRadicada;
use Modules\SGC\Events\SolicitudRespondida;
use Modules\SGC\Exceptions\DocumentoConSolicitudActiva;
use Modules\SGC\Exceptions\FalloPublicacion as FalloPublicacionException;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\VersionDoc;
use Tests\TestCase;

class SolicitudesFlujoTest extends TestCase
{
    use RefreshDatabase;

    protected User $liderA;

    protected User $liderB;

    protected User $revisor;

    protected User $admin;

    protected Proceso $proceso;

    protected Area $area;

    protected TipoDocumento $tipoDoc;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        // Configurar roles y permisos en BD para pruebas
        // ID 1 es el rol reservado institucionalmente para Super Administrador
        DB::table('roles')->insert([
            'id' => 1,
            'nombre' => 'Super Administrador',
            'slug' => 'super_administrador',
            'descripcion' => 'Super Administrador institucional ERP',
            'creado_en' => now(),
        ]);

        $rolLiderId = DB::table('roles')->insertGetId([
            'nombre' => 'Líder de Área',
            'slug' => 'lider_area',
            'descripcion' => 'Líder de Proceso / Área',
            'creado_en' => now(),
        ]);

        $rolRevisorId = DB::table('roles')->insertGetId([
            'nombre' => 'Responsable de Calidad',
            'slug' => 'responsable_calidad',
            'descripcion' => 'Responsable de Calidad SGC',
            'creado_en' => now(),
        ]);

        $rolAdminId = DB::table('roles')->insertGetId([
            'nombre' => 'Administrador SGC',
            'slug' => 'administrador_sgc',
            'descripcion' => 'Administrador general',
            'creado_en' => now(),
        ]);

        // Permisos SGC
        $permCrearSol = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'crear_solicitud', 'descripcion' => 'Radicar']);
        $permAprobarSol = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'aprobar_solicitud', 'descripcion' => 'Aprobar']);
        $permRechazarSol = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'rechazar_solicitud', 'descripcion' => 'Rechazar']);
        $permAdmin = DB::table('permisos')->insertGetId(['modulo' => 'SGC', 'accion' => 'gestionar_roles_permisos', 'descripcion' => 'Admin']);

        // Asignar permisos a roles
        DB::table('rol_permisos')->insert([
            ['rol_id' => $rolLiderId, 'permiso_id' => $permCrearSol],
            ['rol_id' => $rolRevisorId, 'permiso_id' => $permAprobarSol],
            ['rol_id' => $rolRevisorId, 'permiso_id' => $permRechazarSol],
            ['rol_id' => $rolAdminId, 'permiso_id' => $permAdmin],
            ['rol_id' => $rolAdminId, 'permiso_id' => $permAprobarSol],
            ['rol_id' => $rolAdminId, 'permiso_id' => $permRechazarSol],
        ]);

        // Crear usuarios
        $this->liderA = User::create([
            'rol_id' => $rolLiderId,
            'nombre_completo' => 'Líder Área A',
            'nombre_usuario' => 'lider_a',
            'correo' => 'lider_a@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $this->liderB = User::create([
            'rol_id' => $rolLiderId,
            'nombre_completo' => 'Líder Área B',
            'nombre_usuario' => 'lider_b',
            'correo' => 'lider_b@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $this->revisor = User::create([
            'rol_id' => $rolRevisorId,
            'nombre_completo' => 'Responsable Calidad',
            'nombre_usuario' => 'resp_calidad',
            'correo' => 'calidad@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        $this->admin = User::create([
            'rol_id' => $rolAdminId,
            'nombre_completo' => 'Admin General',
            'nombre_usuario' => 'admin_sgc',
            'correo' => 'admin@sena.edu.co',
            'password_hash' => bcrypt('12345678'),
            'activo' => 1,
        ]);

        // Catálogos
        $this->proceso = Proceso::create([
            'codigo' => 'GFP',
            'nombre' => 'Gestión de la Formación Profesional',
            'descripcion' => 'Proceso de formación',
            'activo' => 1,
        ]);

        $this->area = Area::create([
            'codigo' => 'BIO',
            'nombre' => 'Biotecnología',
            'proceso_id' => $this->proceso->id,
            'activo' => 1,
        ]);

        $this->tipoDoc = TipoDocumento::create([
            'codigo' => 'MAN',
            'nombre' => 'Manual',
            'descripcion' => 'Manual institucional',
            'activo' => 1,
        ]);
    }

    public function test_01_lider_radica_solicitud_creacion_sin_asignado_a_y_genera_consecutivo(): void
    {
        Event::fake([SolicitudRadicada::class]);

        $archivo = UploadedFile::fake()->create('borrador.pdf', 500, 'application/pdf');

        $dto = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::CREACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Justificación técnica válida con más de diez caracteres.',
            nombrePropuesto: 'Manual de Procedimientos BIO',
            procesoId: $this->proceso->id,
            areaId: $this->area->id,
            tipoDocId: $this->tipoDoc->id,
            archivo: $archivo
        );

        $action = app(RadicarSolicitud::class);
        $solicitud = $action->execute($dto, $this->liderA);

        $this->assertNotNull($solicitud->id);
        $this->assertMatchesRegularExpression('/^SOL-\d{4}-\d{4}$/', $solicitud->numero);
        $this->assertEquals(EstadoSolicitud::RADICADA, $solicitud->estado);
        $this->assertEquals($this->liderA->id, $solicitud->solicitado_por);
        $this->assertNull($solicitud->resuelta_por);
        $this->assertNotNull($solicitud->adjunto_hash);

        // Verificar que no existe atributo ni columna asignado_a
        $this->assertFalse(array_key_exists('asignado_a', $solicitud->toArray()));

        // Verificar documento en borrador y versión inicial
        $this->assertNotNull($solicitud->documento_id);
        $doc = Documento::find($solicitud->documento_id);
        $this->assertEquals(EstadoDocumento::BORRADOR, $doc->estado);

        $version = VersionDoc::where('documento_id', $doc->id)->first();
        $this->assertNotNull($version);
        $this->assertEquals('1.0', $version->numero_version);
        $this->assertEquals(EstadoDocumento::BORRADOR, $version->estado);

        // Verificar bitácora
        $this->assertTrue(Bitacora::where('entidad', 'solicitudes')->where('entidad_id', $solicitud->id)->exists());

        // Evento post-commit
        Event::assertDispatched(SolicitudRadicada::class);
    }

    public function test_02_segunda_solicitud_activa_sobre_mismo_documento_es_rechazada(): void
    {
        // Crear documento vigente existente
        $doc = Documento::create([
            'codigo' => 'GFP-BIO-MAN-001',
            'nombre' => 'Manual Existente',
            'descripcion' => 'Existente',
            'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id,
            'tipo_doc_id' => $this->tipoDoc->id,
            'responsable_id' => $this->liderA->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->toDateString(),
            'creado_por' => $this->liderA->id,
        ]);

        VersionDoc::create([
            'documento_id' => $doc->id,
            'numero_version' => '1.0',
            'descripcion_cambio' => 'Inicial',
            'archivo_ruta' => 'sgc/solicitudes/existente.pdf',
            'archivo_nombre' => 'existente.pdf',
            'estado' => EstadoDocumento::VIGENTE,
            'creado_por' => $this->liderA->id,
        ]);

        $action = app(RadicarSolicitud::class);

        // Primera solicitud sobre el documento
        $dto1 = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::MODIFICACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Primera solicitud de modificación.',
            documentoId: $doc->id,
            descripcionCambio: 'Cambio de capítulo 1'
        );
        $sol1 = $action->execute($dto1, $this->liderA);
        $this->assertNotNull($sol1->id);

        // Segunda solicitud concurrente sobre el mismo documento -> debe fallar con DocumentoConSolicitudActiva
        $this->expectException(DocumentoConSolicitudActiva::class);
        $dto2 = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::MODIFICACION,
            solicitadoPor: $this->liderB->id,
            justificacion: 'Segunda solicitud sobre mismo documento.',
            documentoId: $doc->id
        );
        $action->execute($dto2, $this->liderB);
    }

    public function test_03_privacidad_lider_a_no_puede_resolver_ni_ver_solicitud_lider_b(): void
    {
        $action = app(RadicarSolicitud::class);
        $dto = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::CREACION,
            solicitadoPor: $this->liderB->id,
            justificacion: 'Solicitud confidencial del Líder B.',
            nombrePropuesto: 'Doc B',
            procesoId: $this->proceso->id,
            areaId: $this->area->id,
            tipoDocId: $this->tipoDoc->id
        );
        $solicitudB = $action->execute($dto, $this->liderB);

        // Líder A intenta ver la solicitud del Líder B
        $this->assertFalse(Gate::forUser($this->liderA)->allows('view', $solicitudB));

        // Líder B sí puede ver su propia solicitud
        $this->assertTrue(Gate::forUser($this->liderB)->allows('view', $solicitudB));

        // Revisor y Admin pueden ver cualquier solicitud
        $this->assertTrue(Gate::forUser($this->revisor)->allows('view', $solicitudB));
        $this->assertTrue(Gate::forUser($this->admin)->allows('view', $solicitudB));

        // Ningún líder puede resolver
        $this->assertFalse(Gate::forUser($this->liderA)->allows('resolver', $solicitudB));
        $this->assertFalse(Gate::forUser($this->liderB)->allows('resolver', $solicitudB));

        // Revisor sí puede resolver
        $this->assertTrue(Gate::forUser($this->revisor)->allows('resolver', $solicitudB));
    }

    public function test_04_aprobar_creacion_publica_version_y_documento_atomicamente(): void
    {
        Event::fake([SolicitudRespondida::class]);

        $radicarAction = app(RadicarSolicitud::class);
        $aprobarAction = app(AprobarSolicitud::class);

        $dto = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::CREACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Creación de nuevo manual de biotecnología.',
            nombrePropuesto: 'Manual BIO Oficial',
            procesoId: $this->proceso->id,
            areaId: $this->area->id,
            tipoDocId: $this->tipoDoc->id,
            archivo: UploadedFile::fake()->create('manual.pdf', 300, 'application/pdf')
        );
        $solicitud = $radicarAction->execute($dto, $this->liderA);

        // Aprobar la solicitud
        $dtoAprobar = new AprobarSolicitudDTO($this->revisor->id, 'Aprobado formalmente.');
        $solicitudAprobada = $aprobarAction->execute($solicitud, $dtoAprobar, $this->revisor);

        $this->assertEquals(EstadoSolicitud::APROBADA, $solicitudAprobada->estado);
        $this->assertEquals($this->revisor->id, $solicitudAprobada->resuelta_por);
        $this->assertNotNull($solicitudAprobada->fecha_resolucion);

        // Documento y versión deben estar vigentes
        $doc = Documento::find($solicitudAprobada->documento_id);
        $this->assertEquals(EstadoDocumento::VIGENTE, $doc->estado);

        $version = VersionDoc::where('documento_id', $doc->id)->first();
        $this->assertEquals(EstadoDocumento::VIGENTE, $version->estado);

        // Listado Maestro debe estar activo = 1
        $this->assertDatabaseHas('listado_maestro', [
            'documento_id' => $doc->id,
            'version_id' => $version->id,
            'activo' => 1,
        ]);

        Event::assertDispatched(SolicitudRespondida::class);
    }

    public function test_05_aprobar_modificacion_pasa_version_anterior_a_obsoleta_y_nueva_a_vigente(): void
    {
        // 1. Crear documento vigente inicial
        $doc = Documento::create([
            'codigo' => 'GFP-BIO-MAN-002',
            'nombre' => 'Manual Modificable',
            'descripcion' => 'Doc existente',
            'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id,
            'tipo_doc_id' => $this->tipoDoc->id,
            'responsable_id' => $this->liderA->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->toDateString(),
            'creado_por' => $this->liderA->id,
        ]);

        $v1 = VersionDoc::create([
            'documento_id' => $doc->id,
            'numero_version' => '1.0',
            'descripcion_cambio' => 'Versión inicial',
            'archivo_ruta' => 'sgc/solicitudes/v1.pdf',
            'archivo_nombre' => 'v1.pdf',
            'estado' => EstadoDocumento::VIGENTE,
            'creado_por' => $this->liderA->id,
        ]);

        // 2. Radicar modificación con archivo nuevo
        $radicarAction = app(RadicarSolicitud::class);
        $dtoRadicar = new RadicarSolicitudDTO(
            tipo: TipoSolicitud::MODIFICACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Actualización técnica anual.',
            documentoId: $doc->id,
            descripcionCambio: 'Actualizado sección 2',
            archivo: UploadedFile::fake()->create('v2.pdf', 400, 'application/pdf')
        );
        $solicitud = $radicarAction->execute($dtoRadicar, $this->liderA);

        // 3. Aprobar modificación
        $aprobarAction = app(AprobarSolicitud::class);
        $aprobarAction->execute($solicitud, new AprobarSolicitudDTO($this->revisor->id, 'Modificación aprobada'), $this->revisor);

        // 4. Verificaciones
        $v1->refresh();
        $this->assertEquals(EstadoDocumento::OBSOLETO, $v1->estado);
        $this->assertNotNull($v1->fecha_obsolescencia);

        $v2 = VersionDoc::where('documento_id', $doc->id)->where('numero_version', '2.0')->first();
        $this->assertNotNull($v2);
        $this->assertEquals(EstadoDocumento::VIGENTE, $v2->estado);
        $this->assertEquals($this->revisor->id, $v2->publicado_por);

        // Solo debe haber UNA versión vigente para este documento
        $versionesVigentesCount = VersionDoc::where('documento_id', $doc->id)
            ->where('estado', EstadoDocumento::VIGENTE->value)
            ->count();
        $this->assertEquals(1, $versionesVigentesCount);
    }

    public function test_06_rechazar_solicitud_exige_observaciones_y_mantiene_version_vigente(): void
    {
        $doc = Documento::create([
            'codigo' => 'GFP-BIO-MAN-003',
            'nombre' => 'Manual Prueba Rechazo',
            'descripcion' => 'Doc existente',
            'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id,
            'tipo_doc_id' => $this->tipoDoc->id,
            'responsable_id' => $this->liderA->id,
            'estado' => EstadoDocumento::VIGENTE,
            'fecha_elaboracion' => now()->toDateString(),
            'creado_por' => $this->liderA->id,
        ]);

        $v1 = VersionDoc::create([
            'documento_id' => $doc->id,
            'numero_version' => '1.0',
            'descripcion_cambio' => 'Versión inicial',
            'archivo_ruta' => 'sgc/solicitudes/v1.pdf',
            'archivo_nombre' => 'v1.pdf',
            'estado' => EstadoDocumento::VIGENTE,
            'creado_por' => $this->liderA->id,
        ]);

        $radicarAction = app(RadicarSolicitud::class);
        $solicitud = $radicarAction->execute(new RadicarSolicitudDTO(
            tipo: TipoSolicitud::MODIFICACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Solicitud con errores.',
            documentoId: $doc->id,
            archivo: UploadedFile::fake()->create('v2_err.pdf', 200, 'application/pdf')
        ), $this->liderA);

        $rechazarAction = app(RechazarSolicitud::class);

        // Rechazo sin observaciones mínimas (< 10 chars) debe lanzar InvalidArgumentException
        try {
            $rechazarAction->execute($solicitud, new RechazarSolicitudDTO($this->revisor->id, 'Corto'), $this->revisor);
            $this->fail('Debió lanzar excepción por observaciones cortas');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('10 caracteres', $e->getMessage());
        }

        // Rechazo correcto
        $rechazarAction->execute($solicitud, new RechazarSolicitudDTO($this->revisor->id, 'Rechazado porque no cumple con la estructura requerida.'), $this->revisor);

        $solicitud->refresh();
        $this->assertEquals(EstadoSolicitud::RECHAZADA, $solicitud->estado);
        $this->assertEquals($this->revisor->id, $solicitud->resuelta_por);

        // La versión 1.0 vigente debe permanecer VIGENTE e intacta
        $v1->refresh();
        $this->assertEquals(EstadoDocumento::VIGENTE, $v1->estado);
    }

    public function test_07_solicitud_ya_resuelta_no_puede_volver_a_resolverse(): void
    {
        $radicarAction = app(RadicarSolicitud::class);
        $solicitud = $radicarAction->execute(new RadicarSolicitudDTO(
            tipo: TipoSolicitud::CREACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Creación para probar inmutabilidad.',
            nombrePropuesto: 'Doc Test Inmutable',
            procesoId: $this->proceso->id,
            areaId: $this->area->id,
            tipoDocId: $this->tipoDoc->id
        ), $this->liderA);

        $aprobarAction = app(AprobarSolicitud::class);
        $aprobarAction->execute($solicitud, new AprobarSolicitudDTO($this->revisor->id, 'Aprobada primera vez'), $this->revisor);

        // Intentar resolver de nuevo debe lanzar SolicitudYaResuelta
        $this->expectException(SolicitudYaResuelta::class);
        $aprobarAction->execute($solicitud, new AprobarSolicitudDTO($this->revisor->id, 'Intento duplicado'), $this->revisor);
    }

    public function test_08_atomicidad_en_fallo_de_publicacion_hace_rollback_total(): void
    {
        $archivo = UploadedFile::fake()->create('doc_prueba.pdf', 200, 'application/pdf');

        $radicarAction = app(RadicarSolicitud::class);
        $solicitud = $radicarAction->execute(new RadicarSolicitudDTO(
            tipo: TipoSolicitud::CREACION,
            solicitadoPor: $this->liderA->id,
            justificacion: 'Solicitud para prueba de atomicidad.',
            nombrePropuesto: 'Doc Atomicidad',
            procesoId: $this->proceso->id,
            areaId: $this->area->id,
            tipoDocId: $this->tipoDoc->id,
            archivo: $archivo
        ), $this->liderA);

        // Simulamos un fallo inyectando un mock en PublicarVersion que lanza excepción
        $publicarMock = $this->createMock(PublicarVersion::class);
        $publicarMock->method('execute')->willThrowException(new \RuntimeException('Fallo forzado en disco de almacenamiento'));

        Event::fake([FalloPublicacion::class]);

        $aprobarAction = new AprobarSolicitud($publicarMock);

        try {
            $aprobarAction->execute($solicitud, new AprobarSolicitudDTO($this->revisor->id), $this->revisor);
            $this->fail('Debió lanzar FalloPublicacionException');
        } catch (FalloPublicacionException $e) {
            $this->assertStringContainsString('La transacción fue revertida en su totalidad', $e->getMessage());
        }

        // Comprobar rollback completo: la solicitud NO debe estar aprobada
        $solicitud->refresh();
        $this->assertEquals(EstadoSolicitud::RADICADA, $solicitud->estado);
        $this->assertNull($solicitud->resuelta_por);

        // Evento FalloPublicacion debe haberse disparado para notificar al administrador
        Event::assertDispatched(FalloPublicacion::class);
    }
}
