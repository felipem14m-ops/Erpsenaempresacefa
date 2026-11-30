<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Modules\SGC\Enums\EstadoDocumento;
use Modules\SGC\Exceptions\TransicionNoPermitida;

class Documento extends Model
{
    protected $table = 'documentos';

    const CREATED_AT = 'creado_en';

    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'proceso_id',
        'area_id',
        'tipo_doc_id',
        'responsable_id',
        'estado',
        'fecha_elaboracion',
        'fecha_proxima_revision',
        'fecha_publicacion',
        'fecha_obsolescencia',
        'creado_por',
        'creado_en',
        'actualizado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_elaboracion' => 'date',
            'fecha_proxima_revision' => 'date',
            'fecha_publicacion' => 'datetime',
            'fecha_obsolescencia' => 'datetime',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
            'estado' => EstadoDocumento::class,
        ];
    }

    public function proceso()
    {
        return $this->belongsTo(Proceso::class, 'proceso_id');
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function tipoDoc()
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_doc_id');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function versiones()
    {
        return $this->hasMany(VersionDoc::class, 'documento_id')->orderBy('id', 'desc');
    }

    public function versionActual()
    {
        return $this->hasOne(VersionDoc::class, 'documento_id')->latestOfMany('id');
    }

    /**
     * Relación con la versión actualmente vigente del documento.
     */
    public function versionVigente()
    {
        return $this->hasOne(VersionDoc::class, 'documento_id')
            ->ofMany(['id' => 'max'], function ($query) {
                $query->where('estado', EstadoDocumento::VIGENTE->value);
            });
    }

    /**
     * Retorna la versión actualmente vigente del documento o null si no tiene ninguna.
     */
    public function getVersionVigente(): ?VersionDoc
    {
        return $this->versiones()
            ->where('estado', EstadoDocumento::VIGENTE->value)
            ->orderBy('id', 'desc')
            ->first();
    }

    /**
     * Deja en memoria solo las versiones vigentes y obsoletas, sin modificar la base de datos.
     * La versión actual pasa a ser la vigente, para no mostrar ni descargar un borrador.
     */
    public function ocultarVersionesNoPublicadas(): static
    {
        $this->loadMissing(['versiones', 'versionVigente']);

        $publicadas = $this->versiones
            ->whereIn('estado', [EstadoDocumento::VIGENTE, EstadoDocumento::OBSOLETO])
            ->values();

        return $this->setRelation('versiones', $publicadas)
            ->setRelation('versionActual', $this->versionVigente);
    }

    public function scopeVigente($query)
    {
        return $query->where('estado', EstadoDocumento::VIGENTE->value);
    }

    public function scopeObsoleto($query)
    {
        return $query->where('estado', EstadoDocumento::OBSOLETO->value);
    }

    /**
     * Aplica los filtros de los listados; los valores vacíos o "all" se ignoran.
     *
     * @param  array<string, mixed>  $filtros
     */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $search = $filtros['search'] ?? null;

        if (! empty($search)) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('codigo', 'LIKE', "%{$search}%")
                    ->orWhere('nombre', 'LIKE', "%{$search}%")
                    ->orWhere('descripcion', 'LIKE', "%{$search}%");
            });
        }

        foreach (['proceso_id', 'area_id', 'tipo_doc_id', 'estado'] as $campo) {
            $valor = $filtros[$campo] ?? null;
            if (! empty($valor) && $valor !== 'all') {
                $query->where($campo, $valor);
            }
        }

        return $query;
    }

    public function historialEstados()
    {
        return $this->hasMany(HistorialEstado::class, 'documento_id')->orderBy('id', 'desc');
    }

    public function listadoMaestro()
    {
        return $this->hasOne(ListadoMaestro::class, 'documento_id');
    }

    public function frecuentes()
    {
        return $this->hasMany(DocumentoFrecuente::class, 'documento_id');
    }

    public function alertasRevision()
    {
        return $this->hasMany(AlertaRevision::class, 'documento_id');
    }

    public function solicitudes()
    {
        return $this->hasMany(Solicitud::class, 'documento_id');
    }

    /**
     * Relación con la solicitud activa en trámite (radicada o en revisión) que bloquea el documento.
     */
    public function tramitePendiente()
    {
        return $this->hasOne(Solicitud::class, 'documento_id')
            ->whereIn('estado', ['radicada', 'en_revision'])
            ->latest('id');
    }

    /**
     * Determina si el documento se encuentra bloqueado temporalmente por tener una solicitud en trámite.
     */
    public function estaBloqueadoPorTramite(): bool
    {
        return $this->tramitePendiente()->exists();
    }

    /**
     * Accesor para la etiqueta legible del estado del documento.
     */
    protected function estadoLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->estado instanceof EstadoDocumento
                ? $this->estado->etiqueta()
                : EstadoDocumento::etiquetaDefault()
        );
    }

    /**
     * Versión que se muestra al público: solo la vigente, nunca un borrador.
     */
    protected function versionPublica(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->versionVigente
                ? 'V.'.ltrim(trim((string) $this->versionVigente->numero_version), 'vV.')
                : 'Sin versión'
        );
    }

    /**
     * Accesor para la clase CSS del badge de estado.
     */
    protected function estadoBadgeClass(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->estado instanceof EstadoDocumento
                ? $this->estado->badgeClass()
                : EstadoDocumento::badgeClassDefault()
        );
    }

    /**
     * Accesor para el icono del badge de estado.
     */
    protected function estadoIcono(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->estado instanceof EstadoDocumento
                ? $this->estado->icono()
                : EstadoDocumento::iconoDefault()
        );
    }

    public function esVigente(): bool
    {
        return $this->estado === EstadoDocumento::VIGENTE;
    }

    public function esObsoleto(): bool
    {
        return $this->estado === EstadoDocumento::OBSOLETO;
    }

    public function esBorrador(): bool
    {
        return $this->estado === EstadoDocumento::BORRADOR;
    }

    public function esEnRevision(): bool
    {
        return $this->estado === EstadoDocumento::EN_REVISION;
    }

    /**
     * Método de intención para marcar el documento como obsoleto.
     */
    public function marcarObsoleto(User $actor, ?string $motivo = null): void
    {
        $actual = $this->estado instanceof EstadoDocumento
            ? $this->estado
            : EstadoDocumento::tryFromLenient((string) $this->estado);

        if (! $actual || ! $actual->puedeTransicionarA(EstadoDocumento::OBSOLETO)) {
            throw TransicionNoPermitida::deEstado($actual?->value ?? 'desconocido', EstadoDocumento::OBSOLETO->value);
        }

        $estadoAnterior = $actual->value;
        $this->estado = EstadoDocumento::OBSOLETO;
        $this->fecha_obsolescencia = now();
        $this->save();

        // Actualizar versiones vigentes a obsoletas
        $this->versiones()
            ->where('estado', EstadoDocumento::VIGENTE->value)
            ->update([
                'estado' => EstadoDocumento::OBSOLETO->value,
                'fecha_obsolescencia' => now(),
            ]);

        // Desactivar del listado maestro
        $this->listadoMaestro()?->update(['activo' => 0]);

        // Registrar historial
        HistorialEstado::create([
            'documento_id' => $this->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => EstadoDocumento::OBSOLETO->value,
            'observaciones' => $motivo ?: 'Documento retirado y marcado formalmente como obsoleto.',
            'cambiado_por' => $actor->id,
            'cambiado_en' => now(),
        ]);
    }
}
