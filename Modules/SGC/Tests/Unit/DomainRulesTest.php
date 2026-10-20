<?php

declare(strict_types=1);

namespace Modules\SGC\Tests\Unit;

use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Exceptions\DocumentoConSolicitudActiva;
use Modules\SGC\Exceptions\FalloPublicacion;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Exceptions\TransicionNoPermitida;
use Modules\SGC\Models\Documento;
use Modules\SGC\View\Components\BadgeEstado;
use PHPUnit\Framework\TestCase;

class DomainRulesTest extends TestCase
{
    public function test_estado_solicitud_transiciones_permitidas(): void
    {
        $radicada = EstadoSolicitud::RADICADA;
        $this->assertTrue($radicada->puedeTransicionarA(EstadoSolicitud::EN_REVISION));
        $this->assertTrue($radicada->puedeTransicionarA(EstadoSolicitud::APROBADA));
        $this->assertTrue($radicada->puedeTransicionarA(EstadoSolicitud::RECHAZADA));
        $this->assertTrue($radicada->esActiva());
        $this->assertFalse($radicada->esTerminal());

        $enRevision = EstadoSolicitud::EN_REVISION;
        $this->assertTrue($enRevision->puedeTransicionarA(EstadoSolicitud::APROBADA));
        $this->assertTrue($enRevision->puedeTransicionarA(EstadoSolicitud::RECHAZADA));
        $this->assertFalse($enRevision->puedeTransicionarA(EstadoSolicitud::RADICADA));
        $this->assertTrue($enRevision->esActiva());
        $this->assertFalse($enRevision->esTerminal());

        $aprobada = EstadoSolicitud::APROBADA;
        $this->assertFalse($aprobada->puedeTransicionarA(EstadoSolicitud::EN_REVISION));
        $this->assertFalse($aprobada->puedeTransicionarA(EstadoSolicitud::RECHAZADA));
        $this->assertTrue($aprobada->esTerminal());
        $this->assertFalse($aprobada->esActiva());

        $rechazada = EstadoSolicitud::RECHAZADA;
        $this->assertFalse($rechazada->puedeTransicionarA(EstadoSolicitud::APROBADA));
        $this->assertTrue($rechazada->esTerminal());
        $this->assertFalse($rechazada->esActiva());
    }

    public function test_estado_solicitud_try_from_lenient_normaliza_pendiente(): void
    {
        $this->assertEquals(EstadoSolicitud::RADICADA, EstadoSolicitud::tryFromLenient('pendiente'));
        $this->assertEquals(EstadoSolicitud::RADICADA, EstadoSolicitud::tryFromLenient('radicada'));
        $this->assertEquals(EstadoSolicitud::EN_REVISION, EstadoSolicitud::tryFromLenient('en_revision'));
        $this->assertEquals(EstadoSolicitud::EN_REVISION, EstadoSolicitud::tryFromLenient('en revisión'));
    }

    public function test_estado_documento_transiciones(): void
    {
        $borrador = EstadoDocumento::BORRADOR;
        $this->assertTrue($borrador->puedeTransicionarA(EstadoDocumento::EN_REVISION));
        $this->assertTrue($borrador->puedeTransicionarA(EstadoDocumento::VIGENTE));
        $this->assertFalse($borrador->puedeTransicionarA(EstadoDocumento::OBSOLETO));

        $vigente = EstadoDocumento::VIGENTE;
        $this->assertTrue($vigente->puedeTransicionarA(EstadoDocumento::OBSOLETO));
        $this->assertFalse($vigente->puedeTransicionarA(EstadoDocumento::BORRADOR));
    }

    public function test_tipo_solicitud_try_from_lenient_con_tildes(): void
    {
        $this->assertEquals(TipoSolicitud::CREACION, TipoSolicitud::tryFromLenient('Creación'));
        $this->assertEquals(TipoSolicitud::MODIFICACION, TipoSolicitud::tryFromLenient('Modificación'));
        $this->assertEquals(TipoSolicitud::ELIMINACION, TipoSolicitud::tryFromLenient('Eliminación'));
    }

    public function test_excepciones_de_dominio_mensajes(): void
    {
        $exTransicion = TransicionNoPermitida::deEstado('aprobada', 'en_revision');
        $this->assertStringContainsString('No se puede saltar estados del flujo documental', $exTransicion->getMessage());

        $exActiva = DocumentoConSolicitudActiva::crear('DOC-001', 'SOL-2026-0001');
        $this->assertStringContainsString('Ya existe una solicitud en trámite sobre este documento', $exActiva->getMessage());

        $exResuelta = SolicitudYaResuelta::crear('SOL-2026-0001', 'aprobada');
        $this->assertStringContainsString('Esta solicitud ya fue resuelta y no puede modificarse', $exResuelta->getMessage());

        $exFallo = FalloPublicacion::conCausa('Fallo al escribir');
        $this->assertStringContainsString('Fallo al escribir', $exFallo->getMessage());
    }

    public function test_metodos_presentacion_tipo_solicitud(): void
    {
        $this->assertEquals('Creación', TipoSolicitud::CREACION->etiqueta());
        $this->assertEquals('fas fa-plus-circle', TipoSolicitud::CREACION->icono());
        $this->assertStringContainsString('bg-primary-subtle', TipoSolicitud::CREACION->badgeClass());
        $this->assertStringContainsString('background-color: #dbeafe', TipoSolicitud::CREACION->badgeStyle());

        $this->assertEquals('Modificación', TipoSolicitud::MODIFICACION->etiqueta());
        $this->assertEquals('fas fa-pen-to-square', TipoSolicitud::MODIFICACION->icono());
        $this->assertStringContainsString('background-color: #fef3c7', TipoSolicitud::MODIFICACION->badgeStyle());

        $this->assertEquals('Eliminación', TipoSolicitud::ELIMINACION->etiqueta());
        $this->assertEquals('fas fa-trash-can', TipoSolicitud::ELIMINACION->icono());
        $this->assertStringContainsString('background-color: #fee2e2', TipoSolicitud::ELIMINACION->badgeStyle());
    }

    public function test_metodos_presentacion_estado_solicitud(): void
    {
        $this->assertEquals('Radicada', EstadoSolicitud::RADICADA->etiqueta());
        $this->assertEquals('fas fa-clock', EstadoSolicitud::RADICADA->icono());

        $this->assertEquals('Rechazada', EstadoSolicitud::RECHAZADA->etiqueta());
        $this->assertEquals('Con Observaciones', EstadoSolicitud::RECHAZADA->etiquetaLider());
        $this->assertEquals('fas fa-circle-xmark', EstadoSolicitud::RECHAZADA->icono());
        $this->assertStringContainsString('bg-danger-subtle', EstadoSolicitud::RECHAZADA->badgeClass());
    }

    public function test_metodos_presentacion_estado_documento(): void
    {
        // Casos conocidos
        $this->assertEquals('Borrador', EstadoDocumento::BORRADOR->etiqueta());
        $this->assertStringContainsString('badge-sgc-borrador', EstadoDocumento::BORRADOR->badgeClass());
        $this->assertEquals('fas fa-pen-ruler', EstadoDocumento::BORRADOR->icono());

        $this->assertEquals('Vigente', EstadoDocumento::VIGENTE->etiqueta());
        $this->assertStringContainsString('badge-sgc-vigente', EstadoDocumento::VIGENTE->badgeClass());
        $this->assertEquals('fas fa-circle-check', EstadoDocumento::VIGENTE->icono());

        $this->assertEquals('En Revisión', EstadoDocumento::EN_REVISION->etiqueta());
        $this->assertEquals('Obsoleto', EstadoDocumento::OBSOLETO->etiqueta());

        // Valores neutros por defecto
        $this->assertEquals('Sin estado', EstadoDocumento::etiquetaDefault());
        $this->assertStringContainsString('badge-sgc-sin-estado', EstadoDocumento::badgeClassDefault());
        $this->assertEquals('fas fa-circle-question', EstadoDocumento::iconoDefault());

        // Resolutores estáticos seguros con null o strings
        $this->assertEquals('Sin estado', EstadoDocumento::resolverEtiqueta(null));
        $this->assertStringContainsString('badge-sgc-sin-estado', EstadoDocumento::resolverBadgeClass(null));
        $this->assertEquals('fas fa-circle-question', EstadoDocumento::resolverIcono(null));

        $this->assertEquals('Vigente', EstadoDocumento::resolverEtiqueta('vigente'));
        $this->assertEquals('Sin estado', EstadoDocumento::resolverEtiqueta('invalido'));
    }

    public function test_componente_badge_estado_resolucion(): void
    {
        // Con Enum
        $compVigente = new BadgeEstado(EstadoDocumento::VIGENTE, '2.1');
        $this->assertEquals('Vigente', $compVigente->etiqueta);
        $this->assertEquals('2.1', $compVigente->version);
        $this->assertStringContainsString('badge-sgc-vigente', $compVigente->badgeClass);

        // Con String
        $compBorrador = new BadgeEstado('borrador');
        $this->assertEquals('Borrador', $compBorrador->etiqueta);
        $this->assertNull($compBorrador->version);

        // Con valor null o desconocido (debe ser neutro "Sin estado")
        $compNull = new BadgeEstado(null);
        $this->assertEquals('Sin estado', $compNull->etiqueta);
        $this->assertStringContainsString('badge-sgc-sin-estado', $compNull->badgeClass);

        $compInvalido = new BadgeEstado('estado_inexistente');
        $this->assertEquals('Sin estado', $compInvalido->etiqueta);
        $this->assertStringContainsString('badge-sgc-sin-estado', $compInvalido->badgeClass);
    }

    public function test_accesores_modelo_documento_estado(): void
    {
        $doc = new Documento();
        $doc->estado = EstadoDocumento::VIGENTE;

        $this->assertEquals('Vigente', $doc->estado_label);
        $this->assertStringContainsString('badge-sgc-vigente', $doc->estado_badge_class);
        $this->assertEquals('fas fa-circle-check', $doc->estado_icono);

        // Modelo sin estado
        $docVacio = new Documento();
        $this->assertEquals('Sin estado', $docVacio->estado_label);
        $this->assertStringContainsString('badge-sgc-sin-estado', $docVacio->estado_badge_class);
        $this->assertEquals('fas fa-circle-question', $docVacio->estado_icono);
    }
}
