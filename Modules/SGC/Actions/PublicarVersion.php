<?php

declare(strict_types=1);

namespace Modules\SGC\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\HistorialEstado;
use Modules\SGC\Models\ListadoMaestro;
use Modules\SGC\Models\VersionDoc;

class PublicarVersion
{
    /**
     * Publica una versión específica de un documento haciéndola vigente de forma atómica.
     * Marca todas las demás versiones vigentes anteriores como obsoletas simultáneamente.
     */
    public function execute(
        Documento $documento,
        VersionDoc $nuevaVersion,
        User $publicador,
        ?string $observaciones = null
    ): VersionDoc {
        return DB::transaction(function () use ($documento, $nuevaVersion, $publicador, $observaciones) {
            $docBloqueado = Documento::where('id', $documento->id)->lockForUpdate()->firstOrFail();

            // 1. Marcar versiones anteriores vigentes como obsoletas
            VersionDoc::where('documento_id', $docBloqueado->id)
                ->where('id', '!=', $nuevaVersion->id)
                ->where('estado', EstadoDocumento::VIGENTE->value)
                ->lockForUpdate()
                ->update([
                    'estado' => EstadoDocumento::OBSOLETO->value,
                    'fecha_obsolescencia' => now(),
                ]);

            // 2. Publicar y hacer vigente la nueva versión
            $nuevaVersionBloqueada = VersionDoc::where('id', $nuevaVersion->id)->lockForUpdate()->firstOrFail();
            $nuevaVersionBloqueada->update([
                'estado' => EstadoDocumento::VIGENTE->value,
                'publicado_por' => $publicador->id,
                'fecha_publicacion' => now(),
            ]);

            // 3. Documento se asegura en estado Vigente
            $estadoAnteriorDoc = $docBloqueado->estado instanceof EstadoDocumento
                ? $docBloqueado->estado->value
                : (string) $docBloqueado->estado;

            $docBloqueado->update([
                'estado' => EstadoDocumento::VIGENTE->value,
                'fecha_publicacion' => $docBloqueado->fecha_publicacion ?? now(),
                'actualizado_en' => now(),
            ]);

            // 4. Actualizar Listado Maestro (activo = 1)
            ListadoMaestro::updateOrCreate(
                ['documento_id' => $docBloqueado->id],
                [
                    'version_id' => $nuevaVersionBloqueada->id,
                    'proceso_id' => $docBloqueado->proceso_id,
                    'publicado_por' => $publicador->id,
                    'fecha_pub' => now(),
                    'activo' => 1,
                ]
            );

            // 5. Historial de estados del documento
            HistorialEstado::create([
                'documento_id' => $docBloqueado->id,
                'version_id' => $nuevaVersionBloqueada->id,
                'estado_anterior' => $estadoAnteriorDoc,
                'estado_nuevo' => EstadoDocumento::VIGENTE->value,
                'observaciones' => $observaciones ?? "Publicación formal de la versión {$nuevaVersionBloqueada->numero_version}.",
                'cambiado_por' => $publicador->id,
                'cambiado_en' => now(),
            ]);

            // 6. Registro en Bitácora
            Bitacora::registrar(
                'publicar_version',
                "Versión {$nuevaVersionBloqueada->numero_version} del documento {$docBloqueado->codigo} publicada por {$publicador->full_name}.",
                'documentos',
                $docBloqueado->id,
                ['estado' => $estadoAnteriorDoc],
                [
                    'version_id' => $nuevaVersionBloqueada->id,
                    'numero_version' => $nuevaVersionBloqueada->numero_version,
                    'estado' => EstadoDocumento::VIGENTE->value,
                ],
                'exitoso',
                'SGC',
                $publicador->id
            );

            return $nuevaVersionBloqueada;
        });

        // Pre-calentar caché de PDF si el archivo es Word (.docx / .doc)
        try {
            if (!empty($nuevaVersion->archivo_ruta)) {
                foreach (['local', 'public'] as $disk) {
                    if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($nuevaVersion->archivo_ruta)) {
                        $ext = strtolower(pathinfo($nuevaVersion->archivo_ruta, PATHINFO_EXTENSION));
                        if (in_array($ext, ['docx', 'doc'])) {
                            app(\Modules\SGC\Services\WordToPdfConverterService::class)->convertWordToPdf(
                                \Illuminate\Support\Facades\Storage::disk($disk)->path($nuevaVersion->archivo_ruta)
                            );
                        }
                        break;
                    }
                }
            }
        } catch (\Throwable) {
            // No bloquear la publicación si la pre-conversión tarda o falla
        }

        return $versionPublicada;
    }
}
