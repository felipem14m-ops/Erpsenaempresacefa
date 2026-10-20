<?php

declare(strict_types=1);

namespace Modules\SGC\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;

final class MarcarDocumentoObsoleto
{
    /**
     * Marca un documento vigente como obsoleto formalmente y lo retira del listado maestro activo.
     */
    public function execute(Documento $documento, User $actor, ?string $motivo = null): Documento
    {
        return DB::transaction(function () use ($documento, $actor, $motivo) {
            $docBloqueado = Documento::where('id', $documento->id)->lockForUpdate()->firstOrFail();

            if ($docBloqueado->estaBloqueadoPorTramite()) {
                $tramite = $docBloqueado->tramitePendiente;
                throw new \DomainException("No se puede marcar como obsoleto el documento '{$docBloqueado->codigo}' porque tiene la solicitud N° {$tramite?->numero} en trámite activo.");
            }

            $docBloqueado->marcarObsoleto($actor, $motivo);

            Bitacora::registrar(
                'marcar_documento_obsoleto',
                "Documento {$docBloqueado->codigo} marcado como obsoleto por {$actor->full_name}.",
                'documentos',
                $docBloqueado->id,
                ['estado' => 'vigente'],
                ['estado' => 'obsoleto', 'motivo' => $motivo],
                'exitoso',
                'SGC',
                $actor->id
            );

            return $docBloqueado;
        });
    }
}
