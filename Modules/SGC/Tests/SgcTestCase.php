<?php

namespace Modules\SGC\Tests;

use App\Models\Notificacion;
use App\Models\Permiso;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\SGC\Models\Area;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Proceso;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\TipoDocumento;
use Modules\SGC\Models\VersionDoc;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

/**
 * Datos comunes de los casos CP_SGC_01 a CP_SGC_12.
 */
abstract class SgcTestCase extends TestCase
{
    use RefreshDatabase;

    protected const CLAVE = 'Sgc2026*';

    protected User $admin;

    protected User $calidad;

    protected User $lider;

    protected Proceso $proceso;

    protected Area $area;

    protected TipoDocumento $tipo;

    private int $consecutivo = 0;

    /** Impide que RefreshDatabase borre una base de datos real. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $conexion = $app['config']->get('database.default');
        $base = $app['config']->get("database.connections.{$conexion}.database");

        if ($conexion !== 'sqlite' || $base !== ':memory:') {
            throw new RuntimeException("Pruebas detenidas: se esperaba SQLite en memoria y se encontró {$conexion}/{$base}.");
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->seed(RolesSeeder::class);
        $lider = ['crear_solicitud', 'consultar_solicitud', 'consultar_documento'];
        $calidad = ['aprobar_solicitud', 'rechazar_solicitud', 'consultar_solicitud', 'consultar_documento',
            'crear_documento', 'editar_documento', 'gestionar_versiones', 'ver_reportes'];
        $soloAdmin = ['gestionar_roles_permisos', 'gestionar_usuarios', 'gestionar_estructura_documental', 'ver_trazabilidad'];

        foreach (array_unique([...$lider, ...$calidad, ...$soloAdmin]) as $accion) {
            $permiso = Permiso::create(['modulo' => 'SGC', 'accion' => $accion]);
            $permiso->roles()->attach(1);
            if (in_array($accion, $calidad, true)) {
                $permiso->roles()->attach(2);
            }
            if (in_array($accion, $lider, true)) {
                $permiso->roles()->attach(3);
            }
        }

        $this->admin = $this->usuario('admin_sgc', 1);
        $this->calidad = $this->usuario('calidad_sgc', 2);
        $this->lider = $this->usuario('lider_pecuaria', 3, ['correo' => 'lider.pecuaria@sena.edu.co']);

        $this->proceso = Proceso::create(['codigo' => 'PRO', 'nombre' => 'Producción', 'activo' => 1]);
        $this->area = $this->nuevaArea('PEC', 'Pecuaria');
        $this->tipo = TipoDocumento::create(['codigo' => 'GUI', 'nombre' => 'Guía', 'activo' => 1]);
    }

    protected function usuario(string $nombre, int $rol, array $extra = []): User
    {
        return User::create($extra + [
            'nombre_completo' => "Usuario {$nombre}", 'nombre_usuario' => $nombre,
            'correo' => "{$nombre}@sena.edu.co", 'password_hash' => bcrypt(self::CLAVE),
            'rol_id' => $rol, 'activo' => 1, 'intentos_fallidos' => 0,
        ]);
    }

    protected function nuevaArea(string $codigo, string $nombre, int $activo = 1): Area
    {
        return Area::create(['codigo' => $codigo, 'nombre' => $nombre, 'proceso_id' => $this->proceso->id, 'activo' => $activo]);
    }

    protected function documento(string $codigo = 'PRO-PEC-GUI-001', string $estado = 'vigente', array $extra = []): Documento
    {
        return Documento::create($extra + [
            'codigo' => $codigo, 'nombre' => 'Guía de manejo de bovinos', 'proceso_id' => $this->proceso->id,
            'area_id' => $this->area->id, 'tipo_doc_id' => $this->tipo->id, 'responsable_id' => $this->lider->id,
            'estado' => $estado, 'fecha_elaboracion' => '2026-01-10', 'creado_por' => $this->calidad->id,
        ]);
    }

    protected function version(Documento $doc, string $numero = '1.0', string $estado = 'vigente', ?string $contenido = null): VersionDoc
    {
        $ruta = "sgc/documentos/{$doc->id}_{$numero}.pdf";
        Storage::disk('public')->put($ruta, $contenido ?? $this->pdf("Contenido {$numero}"));

        return VersionDoc::create([
            'documento_id' => $doc->id, 'numero_version' => $numero, 'descripcion_cambio' => "Cambio {$numero}",
            'archivo_ruta' => $ruta, 'archivo_nombre' => 'archivo.pdf', 'archivo_formato' => 'pdf',
            'estado' => $estado, 'creado_por' => $this->calidad->id, 'creado_en' => now(),
            'fecha_publicacion' => $estado === 'vigente' ? now() : null,
        ]);
    }

    protected function solicitud(array $extra = []): Solicitud
    {
        return Solicitud::create($extra + [
            'numero' => sprintf('SOL-PRUEBA-%04d', ++$this->consecutivo), 'tipo' => 'creacion', 'estado' => 'radicada',
            'nombre_propuesto' => 'Formato de prueba', 'proceso_id' => $this->proceso->id, 'area_id' => $this->area->id,
            'tipo_doc_id' => $this->tipo->id, 'justificacion' => 'Justificación suficiente',
            'solicitado_por' => $this->lider->id, 'fecha_radicacion' => now(),
        ]);
    }

    protected function notificacion(User $usuario): Notificacion
    {
        return Notificacion::create(['usuario_id' => $usuario->id, 'modulo' => 'SGC', 'tipo' => 'solicitud_radicada',
            'titulo' => 'Aviso', 'mensaje' => "Aviso de {$usuario->nombre_usuario}", 'leida' => false]);
    }

    protected function pdf(string $texto = 'Prueba'): string
    {
        return Pdf::loadHTML("<p>{$texto}</p>")->output();
    }

    protected function archivo(string $nombre = 'guia.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, str_ends_with($nombre, '.pdf') ? $this->pdf() : 'contenido');
    }

    /** Abre el contenido de un .xlsx descargado y devuelve su hoja. */
    protected function hojaExcel(string $contenido): Worksheet
    {
        $ruta = tempnam(sys_get_temp_dir(), 'sgc');
        file_put_contents($ruta, $contenido);

        try {
            return IOFactory::load($ruta)->getActiveSheet();
        } finally {
            unlink($ruta);
        }
    }

    protected function entrar(string $identificador, string $clave = self::CLAVE)
    {
        return $this->from('/login')->post('/login', ['correo' => $identificador, 'password' => $clave]);
    }

    protected function assertBitacora(string $accion, array $extra = []): void
    {
        $this->assertDatabaseHas('bitacora', ['accion' => $accion] + $extra);
    }

    /** El PDF entregado debe ser válido, estar cifrado y no ser el original sin controles. */
    protected function assertPdfControlado($respuesta, string $original): void
    {
        $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
        $base = $respuesta->baseResponse;
        $contenido = $base instanceof BinaryFileResponse
            ? file_get_contents($base->getFile()->getPathname())
            : $respuesta->getContent();
        $this->assertStringStartsWith('%PDF', $contenido);
        $this->assertTrue($original !== $contenido, 'Se entregó el PDF original, sin marca COPIA CONTROLADA, hash ni protección.');
        $this->assertTrue(str_contains($contenido, '/Encrypt'), 'El PDF entregado no está protegido.');
    }

    protected function permisoId(string $accion): int
    {
        return (int) DB::table('permisos')->where(['modulo' => 'SGC', 'accion' => $accion])->value('id');
    }
}
