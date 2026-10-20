<?php

declare(strict_types=1);

namespace Modules\SGC\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Contracts\ResolvedorRevisores;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Enums\TipoNotificacionSgc;
use Modules\SGC\Models\Documento;

final class AlertarRevisionesCommand extends Command
{
    protected $signature = 'sgc:alertar-revisiones';

    protected $description = 'Genera alertas idempotentes para documentos vigentes cuya fecha de revisión sea en 30 días o menos.';

    public function handle(ResolvedorRevisores $resolvedor, Notificador $notificador): int
    {
        $limite = now()->addDays(30)->toDateString();

        $documentosPorRevisar = Documento::with('versionVigente')
            ->where('estado', EstadoDocumento::VIGENTE->value)
            ->whereNotNull('fecha_proxima_revision')
            ->where('fecha_proxima_revision', '<=', $limite)
            ->get();

        if ($documentosPorRevisar->isEmpty()) {
            $this->info('No hay documentos próximos a revisión en los próximos 30 días.');

            return self::SUCCESS;
        }

        $revisores = $resolvedor->obtenerRevisores();
        $revisoresIds = $revisores->pluck('id')->all();

        if (empty($revisoresIds)) {
            $this->warn('No se encontraron revisores activos para notificar.');

            return self::SUCCESS;
        }

        $alertasGeneradas = 0;

        foreach ($documentosPorRevisar as $doc) {
            // Idempotencia: Verificar si ya existe una alerta activa (no leída) para este documento
            $existeAlertaActiva = DB::table('notificaciones')
                ->where('modulo', 'SGC')
                ->where('tipo', TipoNotificacionSgc::ALERTA_REVISION->value)
                ->where('entidad', 'documentos')
                ->where('entidad_id', $doc->id)
                ->where('leida', 0)
                ->exists();

            if ($existeAlertaActiva) {
                continue;
            }

            $version = $doc->versionVigente?->numero_version ?? '1.0';
            $fechaLimite = $doc->fecha_proxima_revision?->format('d/m/Y') ?? 'Próximamente';

            $titulo = "Documento por vencer ({$doc->codigo})";
            $mensaje = "El documento {$doc->codigo} - {$doc->nombre} (Versión actual: {$version}) requiere revisión antes del {$fechaLimite}.";

            $notificador->notificarUsuarios(
                $revisoresIds,
                TipoNotificacionSgc::ALERTA_REVISION,
                $titulo,
                $mensaje,
                'documentos',
                $doc->id
            );

            $alertasGeneradas++;
        }

        $this->info("Alertas procesadas exitosamente. Nuevas alertas generadas: {$alertasGeneradas}.");

        return self::SUCCESS;
    }
}
