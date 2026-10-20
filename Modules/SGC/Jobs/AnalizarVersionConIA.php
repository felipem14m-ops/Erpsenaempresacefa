<?php

declare(strict_types=1);

namespace Modules\SGC\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\SGC\Contracts\AsistenteIA;
use Modules\SGC\Models\VersionDoc;
use Throwable;

final class AnalizarVersionConIA implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $versionDocId
    ) {}

    public function handle(?AsistenteIA $asistente = null): void
    {
        try {
            $version = VersionDoc::find($this->versionDocId);
            if (! $version) {
                return;
            }

            if ($asistente !== null) {
                $asistente->analizar($version);
            } else {
                Log::info("[SGC IA] Asistente IA no configurado o en modo stub para versión ID {$this->versionDocId}.");
            }
        } catch (Throwable $e) {
            // El flujo documental NUNCA se bloquea ante caídas o indisponibilidad de IA
            Log::warning("[SGC IA] No fue posible generar el análisis automático del documento para versión ID {$this->versionDocId}: {$e->getMessage()}");
        }
    }
}
