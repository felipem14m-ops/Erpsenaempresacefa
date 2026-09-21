<?php

namespace Modules\SGC\Services;

use App\Models\User;
use App\Models\Notificacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\VersionDoc;
use Modules\SGC\Models\ListadoMaestro;
use Modules\SGC\Models\HistorialEstado;
use Modules\SGC\Models\Bitacora;
use Modules\SGC\Events\SolicitudRespondida;

class ResolutorSolicitudService
{
    /**
     * Aprueba formalmente una solicitud documental aplicando las reglas de negocio
     * correspondientes según su tipo (creación, modificación, eliminación).
     *
     * Toda la operación se realiza dentro de una única transacción de base de datos.
     *
     * @param Solicitud $solicitud
     * @param User $aprobador
     * @param string|null $observaciones
     * @return void
     *
     * @throws \DomainException Si la solicitud ya fue resuelta previamente.
     * @throws \RuntimeException Si faltan datos consistentes para aplicar el cambio.
     * @throws \Throwable Si ocurre cualquier error inesperado (provoca rollback total).
     */
    public function aprobar(Solicitud $solicitud, User $aprobador, ?string $observaciones = null): void
    {
        // 1. Validar que la solicitud esté en estado pendiente ('radicada' o 'en_revision')
        if (!in_array($solicitud->estado, ['radicada', 'en_revision'])) {
            throw new \DomainException(
                "La solicitud N° {$solicitud->numero} ya fue resuelta anteriormente con estado '{$solicitud->estado}' y no puede ser aprobada de nuevo."
            );
        }

        // Cargar relaciones necesarias
        $solicitud->loadMissing(['documento', 'proceso', 'area', 'tipoDoc', 'solicitante']);

        DB::transaction(function () use ($solicitud, $aprobador, $observaciones) {
            $estadoAnterior = $solicitud->estado;
            $tipoNormalizado = $this->normalizarTipo($solicitud->tipo);
            $datosResumen = [];

            // 2. Ejecutar lógica específica según el tipo de solicitud
            switch ($tipoNormalizado) {
                case 'creacion':
                    $documento = $this->procesarAprobacionCreacion($solicitud, $aprobador);
                    $datosResumen = [
                        'documento_id' => $documento->id,
                        'codigo'       => $documento->codigo,
                        'nombre'       => $documento->nombre,
                        'version'      => '1.0',
                    ];
                    break;

                case 'modificacion':
                    $nuevaVersion = $this->procesarAprobacionModificacion($solicitud, $aprobador);
                    $datosResumen = [
                        'documento_id' => $solicitud->documento_id,
                        'codigo'       => $solicitud->documento?->codigo,
                        'version'      => $nuevaVersion->numero_version,
                        'version_id'   => $nuevaVersion->id,
                    ];
                    break;

                case 'eliminacion':
                    $this->procesarAprobacionEliminacion($solicitud, $aprobador);
                    $datosResumen = [
                        'documento_id' => $solicitud->documento_id,
                        'codigo'       => $solicitud->documento?->codigo,
                        'estado_final' => 'obsoleto',
                    ];
                    break;

                default:
                    throw new \InvalidArgumentException(
                        "Tipo de solicitud no soportado o inválido: '{$solicitud->tipo}'."
                    );
            }

            // 3. Actualizar la Solicitud formalmente
            $solicitud->estado = 'aprobada';
            $solicitud->fecha_resolucion = now();
            $solicitud->asignado_a = $aprobador->id;
            if ($observaciones !== null && trim($observaciones) !== '') {
                $solicitud->observaciones_resp = trim($observaciones);
            } elseif (empty($solicitud->observaciones_resp)) {
                $solicitud->observaciones_resp = 'Solicitud aprobada y validada técnicamente para su inclusión en el Listado Maestro.';
            }
            $solicitud->save();

            // 4. Registro en Bitácora de Auditoría
            $accionBitacora = 'aprobar_solicitud_' . $tipoNormalizado;
            $nombreAprobador = $aprobador->full_name;
            $rolAprobador = $aprobador->primary_role;

            Bitacora::registrar(
                $accionBitacora,
                "Solicitud N° {$solicitud->numero} ({$solicitud->tipo}) aprobada por {$nombreAprobador} ({$rolAprobador}) y publicada en el Listado Maestro.",
                'solicitudes',
                $solicitud->id,
                ['estado' => $estadoAnterior],
                array_merge($datosResumen, [
                    'estado'             => 'aprobada',
                    'observaciones_resp' => $solicitud->observaciones_resp,
                    'aprobado_por'       => $aprobador->id,
                ]),
                'exitoso',
                'SGC',
                $aprobador->id
            );
        });

        // 5. Disparar evento de solicitud respondida fuera y después de la transacción confirmada
        event(new SolicitudRespondida($solicitud, $aprobador));
    }

    /**
     * Rechaza formalmente una solicitud documental con observaciones registradas.
     * No modifica la estructura de documentos ni versiones_doc.
     *
     * @param Solicitud $solicitud
     * @param User $resolutor
     * @param string $observaciones
     * @return void
     *
     * @throws \DomainException Si la solicitud ya fue resuelta previamente.
     * @throws \Throwable Si ocurre un error en la transacción.
     */
    public function rechazar(Solicitud $solicitud, User $resolutor, string $observaciones): void
    {
        if (!in_array($solicitud->estado, ['radicada', 'en_revision'])) {
            throw new \DomainException(
                "La solicitud N° {$solicitud->numero} ya fue resuelta anteriormente con estado '{$solicitud->estado}' y no puede ser rechazada de nuevo."
            );
        }

        DB::transaction(function () use ($solicitud, $resolutor, $observaciones) {
            $estadoAnterior = $solicitud->estado;
            $tipoNormalizado = $this->normalizarTipo($solicitud->tipo);

            // 1. Actualizar estado de la solicitud
            $solicitud->estado = 'rechazada';
            $solicitud->observaciones_resp = trim($observaciones);
            $solicitud->fecha_resolucion = now();
            $solicitud->asignado_a = $resolutor->id;
            $solicitud->save();

            // 2. Registro en Bitácora de Auditoría
            $accionBitacora = 'rechazar_solicitud_' . $tipoNormalizado;
            $nombreResolutor = $resolutor->full_name;
            $rolResolutor = $resolutor->primary_role;

            Bitacora::registrar(
                $accionBitacora,
                "Solicitud N° {$solicitud->numero} ({$solicitud->tipo}) rechazada por {$nombreResolutor} ({$rolResolutor}).",
                'solicitudes',
                $solicitud->id,
                ['estado' => $estadoAnterior],
                [
                    'estado'             => 'rechazada',
                    'observaciones_resp' => $solicitud->observaciones_resp,
                    'rechazado_por'      => $resolutor->id,
                ],
                'exitoso',
                'SGC',
                $resolutor->id
            );
        });

        // 3. Disparar evento de solicitud respondida fuera y después de la transacción confirmada
        event(new SolicitudRespondida($solicitud, $resolutor));
    }

    /**
     * Procesa la aprobación de una solicitud de tipo 'creacion'.
     *
     * - Genera el código único documental institucional.
     * - Crea el registro oficial en 'documentos' con estado 'vigente'.
     * - Crea la versión inicial '1.0' en 'versiones_doc'.
     * - Registra en 'listado_maestro' (activo = 1).
     * - Inserta en 'historial_estados' (estado_anterior = null, estado_nuevo = 'vigente').
     * - Asocia 'solicitud.documento_id' con el nuevo documento.
     *
     * @param Solicitud $solicitud
     * @param User $aprobador
     * @return Documento
     */
    protected function procesarAprobacionCreacion(Solicitud $solicitud, User $aprobador): Documento
    {
        // 1. Generar código documental oficial estandarizado
        $codigoDoc = $this->generarCodigoDocumento($solicitud);

        // 2. Crear documento vigente
        $documento = Documento::create([
            'codigo'                 => $codigoDoc,
            'nombre'                 => $solicitud->nombre_propuesto ?: "Documento Oficial {$codigoDoc}",
            'descripcion'            => $solicitud->justificacion,
            'proceso_id'             => $solicitud->proceso_id,
            'area_id'                => $solicitud->area_id,
            'tipo_doc_id'            => $solicitud->tipo_doc_id ?: 1,
            'responsable_id'         => $solicitud->solicitado_por ?: $aprobador->id,
            'estado'                 => 'vigente',
            'fecha_elaboracion'      => now()->toDateString(),
            'fecha_proxima_revision' => now()->addYear()->toDateString(),
            'fecha_publicacion'      => now(),
            'creado_por'             => $solicitud->solicitado_por ?: $aprobador->id,
            'creado_en'              => now(),
            'actualizado_en'         => now(),
        ]);

        // Metadatos del archivo adjunto
        $adjuntoRuta = $solicitud->adjunto_ruta ?: 'sgc/documentos/default.pdf';
        $archivoNombre = $solicitud->adjunto_ruta
            ? basename($solicitud->adjunto_ruta)
            : "documento_{$codigoDoc}_v1_0.pdf";
        $archivoTamanoKb = ($solicitud->adjunto_ruta && Storage::disk('public')->exists($solicitud->adjunto_ruta))
            ? round(Storage::disk('public')->size($solicitud->adjunto_ruta) / 1024)
            : 125;
        $archivoFormato = $solicitud->adjunto_ruta
            ? strtolower(pathinfo($solicitud->adjunto_ruta, PATHINFO_EXTENSION))
            : 'pdf';

        // 3. Crear primera versión oficial V1.0 en versiones_doc
        $versionDoc = VersionDoc::create([
            'documento_id'        => $documento->id,
            'numero_version'      => '1.0',
            'descripcion_cambio'  => $solicitud->justificacion ?: 'Emisión inicial del documento oficial aprobado.',
            'archivo_ruta'        => $adjuntoRuta,
            'archivo_nombre'      => $archivoNombre,
            'archivo_tamano_kb'   => $archivoTamanoKb,
            'archivo_formato'     => $archivoFormato,
            'estado'              => 'vigente',
            'publicado_por'       => $aprobador->id,
            'fecha_publicacion'   => now(),
            'creado_por'          => $solicitud->solicitado_por ?: $aprobador->id,
            'creado_en'           => now(),
        ]);

        // 4. Registrar en el Listado Maestro oficial (activo = 1)
        ListadoMaestro::updateOrCreate(
            ['documento_id' => $documento->id],
            [
                'version_id'    => $versionDoc->id,
                'proceso_id'    => $documento->proceso_id,
                'publicado_por' => $aprobador->id,
                'fecha_pub'     => now(),
                'activo'        => 1,
            ]
        );

        // 5. Registrar en Historial de Estados (Emisión inicial)
        HistorialEstado::create([
            'documento_id'    => $documento->id,
            'version_id'      => $versionDoc->id,
            'estado_anterior' => null,
            'estado_nuevo'    => 'vigente',
            'observaciones'   => 'Emisión inicial aprobada mediante solicitud N° ' . $solicitud->numero,
            'cambiado_por'    => $aprobador->id,
            'cambiado_en'     => now(),
        ]);

        // 6. Vincular solicitud con el nuevo documento creado para trazabilidad
        $solicitud->documento_id = $documento->id;
        $solicitud->save();

        return $documento;
    }

    /**
     * Procesa la aprobación de una solicitud de tipo 'modificacion'.
     *
     * - Localiza la versión vigente actual.
     * - Pasa la versión anterior a 'obsoleto'.
     * - Calcula el siguiente número de versión (ej: '1.0' -> '2.0').
     * - Crea la nueva versión vigente en 'versiones_doc'.
     * - Actualiza 'listado_maestro' apuntando a la nueva versión.
     * - Actualiza 'documentos.actualizado_en' (documento se mantiene 'vigente').
     * - Inserta en 'historial_estados'.
     *
     * @param Solicitud $solicitud
     * @param User $aprobador
     * @return VersionDoc
     *
     * @throws \RuntimeException Si el documento o su versión vigente no existen.
     */
    protected function procesarAprobacionModificacion(Solicitud $solicitud, User $aprobador): VersionDoc
    {
        $documento = $solicitud->documento ?: Documento::find($solicitud->documento_id);

        if (!$documento) {
            throw new \RuntimeException(
                "La solicitud N° {$solicitud->numero} de modificación no tiene un documento asociado válido."
            );
        }

        // 1. Buscar la versión actualmente vigente
        $versionVigente = $documento->getVersionVigente();

        if (!$versionVigente) {
            // Fallback de contingencia: buscar la última versión registrada
            $versionVigente = $documento->versiones()->where('estado', '!=', 'obsoleto')->first()
                ?? $documento->versiones()->first();
        }

        if (!$versionVigente) {
            throw new \RuntimeException(
                "No se encontró ninguna versión previa para el documento {$documento->codigo} ({$documento->nombre}). No es posible procesar la modificación."
            );
        }

        // 2. Marcar versión anterior como 'obsoleto' con fecha de obsolescencia
        $versionVigente->update([
            'estado'              => 'obsoleto',
            'fecha_obsolescencia' => now(),
        ]);

        // Asegurar que no queden otras versiones en estado vigente para este documento
        VersionDoc::where('documento_id', $documento->id)
            ->where('id', '!=', $versionVigente->id)
            ->where('estado', 'vigente')
            ->update([
                'estado'              => 'obsoleto',
                'fecha_obsolescencia' => now(),
            ]);

        // 3. Calcular la siguiente versión mayor ('1.0' -> '2.0')
        $siguienteVersion = $this->calcularSiguienteNumeroVersion($documento, $versionVigente);

        // Metadatos del archivo
        $adjuntoRuta = $solicitud->adjunto_ruta ?: $versionVigente->archivo_ruta;
        $cleanCodigo = preg_replace('/[^a-zA-Z0-9_-]/', '_', $documento->codigo);
        $archivoNombre = $solicitud->adjunto_ruta
            ? basename($solicitud->adjunto_ruta)
            : ("documento_{$cleanCodigo}_v" . str_replace('.', '_', $siguienteVersion) . '.pdf');
        $archivoTamanoKb = ($solicitud->adjunto_ruta && Storage::disk('public')->exists($solicitud->adjunto_ruta))
            ? round(Storage::disk('public')->size($solicitud->adjunto_ruta) / 1024)
            : ($versionVigente->archivo_tamano_kb ?? 150);
        $archivoFormato = $solicitud->adjunto_ruta
            ? strtolower(pathinfo($solicitud->adjunto_ruta, PATHINFO_EXTENSION))
            : ($versionVigente->archivo_formato ?? 'pdf');

        // 4. Crear la nueva versión oficial vigente
        $descripcionCambio = $solicitud->descripcion_cambio
            ?: ($solicitud->justificacion ?: "Modificación oficial V{$siguienteVersion} aprobada mediante solicitud N° {$solicitud->numero}.");

        $nuevaVersion = VersionDoc::create([
            'documento_id'        => $documento->id,
            'numero_version'      => $siguienteVersion,
            'descripcion_cambio'  => $descripcionCambio,
            'archivo_ruta'        => $adjuntoRuta,
            'archivo_nombre'      => $archivoNombre,
            'archivo_tamano_kb'   => $archivoTamanoKb,
            'archivo_formato'     => $archivoFormato,
            'estado'              => 'vigente',
            'publicado_por'       => $aprobador->id,
            'fecha_publicacion'   => now(),
            'creado_por'          => $solicitud->solicitado_por ?: $aprobador->id,
            'creado_en'           => now(),
        ]);

        // 5. Actualizar el Listado Maestro con la nueva versión
        ListadoMaestro::updateOrCreate(
            ['documento_id' => $documento->id],
            [
                'version_id'    => $nuevaVersion->id,
                'proceso_id'    => $documento->proceso_id,
                'publicado_por' => $aprobador->id,
                'fecha_pub'     => now(),
                'activo'        => 1,
            ]
        );

        // 6. Actualizar metadatos del documento (sigue vigente)
        $documento->update([
            'estado'                 => 'vigente',
            'fecha_proxima_revision' => now()->addYear()->toDateString(),
            'actualizado_en'         => now(),
        ]);

        // 7. Registrar en Historial de Estados
        HistorialEstado::create([
            'documento_id'    => $documento->id,
            'version_id'      => $nuevaVersion->id,
            'estado_anterior' => 'vigente',
            'estado_nuevo'    => 'vigente',
            'observaciones'   => $solicitud->descripcion_cambio ?: ("Modificación de versión V{$siguienteVersion} aprobada mediante solicitud N° {$solicitud->numero}"),
            'cambiado_por'    => $aprobador->id,
            'cambiado_en'     => now(),
        ]);

        return $nuevaVersion;
    }

    /**
     * Procesa la aprobación de una solicitud de tipo 'eliminacion'.
     *
     * REGLA DE NEGOCIO: NUNCA se hace DELETE físico de documentos ni versiones.
     * - Marca documento como 'obsoleto' con fecha_obsolescencia = now().
     * - Marca la versión vigente actual como 'obsoleto' con fecha_obsolescencia = now().
     * - Actualiza listado_maestro.activo = 0 (preservando el registro).
     * - Inserta en historial_estados (estado_anterior = 'vigente', estado_nuevo = 'obsoleto').
     *
     * @param Solicitud $solicitud
     * @param User $aprobador
     * @return void
     *
     * @throws \RuntimeException Si el documento no existe.
     */
    protected function procesarAprobacionEliminacion(Solicitud $solicitud, User $aprobador): void
    {
        $documento = $solicitud->documento ?: Documento::find($solicitud->documento_id);

        if (!$documento) {
            throw new \RuntimeException(
                "La solicitud N° {$solicitud->numero} de eliminación no tiene un documento asociado válido."
            );
        }

        $versionVigente = $documento->getVersionVigente();

        // 1. Actualizar documento a obsoleto
        $documento->update([
            'estado'              => 'obsoleto',
            'fecha_obsolescencia' => now(),
            'actualizado_en'      => now(),
        ]);

        // 2. Actualizar todas las versiones activas/vigentes a obsoleto
        VersionDoc::where('documento_id', $documento->id)
            ->where('estado', '!=', 'obsoleto')
            ->update([
                'estado'              => 'obsoleto',
                'fecha_obsolescencia' => now(),
            ]);

        // 3. Desactivar en Listado Maestro (activo = 0, SIN eliminar la fila)
        ListadoMaestro::where('documento_id', $documento->id)->update([
            'activo' => 0,
        ]);

        // 4. Registrar en Historial de Estados
        HistorialEstado::create([
            'documento_id'    => $documento->id,
            'version_id'      => $versionVigente?->id,
            'estado_anterior' => 'vigente',
            'estado_nuevo'    => 'obsoleto',
            'observaciones'   => $solicitud->justificacion ?: ("Documento pasado a estado obsoleto por eliminación aprobada mediante solicitud N° {$solicitud->numero}."),
            'cambiado_por'    => $aprobador->id,
            'cambiado_en'     => now(),
        ]);
    }

    /**
     * Genera un código institucional único para un nuevo documento.
     * Patrón: {tipo_doc.codigo}-{area.codigo}-{correlativo_3_digitos}
     *
     * @param Solicitud $solicitud
     * @return string
     */
    public function generarCodigoDocumento(Solicitud $solicitud): string
    {
        $tipoPrefix = strtoupper($solicitud->tipoDoc?->codigo ?? 'PR');
        $areaPrefix = strtoupper($solicitud->area?->codigo ?? 'AG');

        $consecutivo = Documento::where('proceso_id', $solicitud->proceso_id)->count() + 1;
        $codigoDoc = sprintf('%s-%s-%03d', $tipoPrefix, $areaPrefix, $consecutivo);

        while (Documento::where('codigo', $codigoDoc)->exists()) {
            $consecutivo++;
            $codigoDoc = sprintf('%s-%s-%03d', $tipoPrefix, $areaPrefix, $consecutivo);
        }

        return $codigoDoc;
    }

    /**
     * Calcula el siguiente número de versión mayor en formato institucional ('1.0' -> '2.0').
     *
     * @param Documento $documento
     * @param VersionDoc|null $versionVigente
     * @return string
     */
    public function calcularSiguienteNumeroVersion(Documento $documento, ?VersionDoc $versionVigente = null): string
    {
        $currentVersion = $versionVigente?->numero_version
            ?? $documento->versiones()->max('numero_version')
            ?? '1.0';

        if (preg_match('/^(\d+)(\.(\d+))?/', trim($currentVersion), $matches)) {
            $major = (int)$matches[1];
            $nextMajor = $major + 1;
            return sprintf('%d.0', $nextMajor);
        }

        return '2.0';
    }

    /**
     * Normaliza el texto de tipo de solicitud (ej: 'Creación' -> 'creacion').
     *
     * @param string|null $tipo
     * @return string
     */
    protected function normalizarTipo(?string $tipo): string
    {
        $clean = Str::ascii(mb_strtolower(trim($tipo ?? '')));
        return preg_replace('/[^a-z0-9]/', '', $clean);
    }
}
