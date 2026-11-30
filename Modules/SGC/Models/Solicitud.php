<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SGC\Enums\EstadoSolicitud;
use Modules\SGC\Enums\TipoSolicitud;
use Modules\SGC\Exceptions\SolicitudYaResuelta;
use Modules\SGC\Exceptions\TransicionNoPermitida;

class Solicitud extends Model
{
    protected $table = 'solicitudes';

    const CREATED_AT = 'creado_en';

    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'numero',
        'tipo',
        'estado',
        'documento_id',
        'nombre_propuesto',
        'proceso_id',
        'area_id',
        'tipo_doc_id',
        'justificacion',
        'descripcion_cambio',
        'adjunto_ruta',
        'adjunto_hash',
        'adjunto_nombre',
        'solicitado_por',
        'resuelta_por',
        'observaciones_resp',
        'fecha_radicacion',
        'fecha_resolucion',
        'creado_en',
        'actualizado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_radicacion' => 'datetime',
            'fecha_resolucion' => 'datetime',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
            'estado' => EstadoSolicitud::class,
            'tipo' => TipoSolicitud::class,
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'documento_id');
    }

    public function proceso(): BelongsTo
    {
        return $this->belongsTo(Proceso::class, 'proceso_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function tipoDoc(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_doc_id');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }

    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelta_por');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(SolicitudHistorial::class, 'solicitud_id')->orderBy('id', 'asc');
    }

    /**
     * Scope para filtrar únicamente solicitudes activas ('radicada' o 'en_revision').
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', [
            EstadoSolicitud::RADICADA->value,
            EstadoSolicitud::EN_REVISION->value,
        ]);
    }

    /**
     * Aplica los filtros de las bandejas; los valores vacíos o "all" se ignoran.
     *
     * @param  array<string, mixed>  $filtros
     */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $tipo = $filtros['tipo'] ?? null;
        if (filled($tipo) && $tipo !== 'all' && ($tipoEnum = TipoSolicitud::tryFromLenient($tipo))) {
            $query->where('tipo', $tipoEnum->value);
        }

        foreach (['estado', 'proceso_id', 'area_id'] as $campo) {
            $valor = $filtros[$campo] ?? null;
            if (filled($valor) && $valor !== 'all') {
                $query->where($campo, $valor);
            }
        }

        return $query;
    }

    /**
     * Scope para filtrar solicitudes pendientes de dictamen.
     */
    public function scopePendientes(Builder $query): Builder
    {
        return $this->scopeActivas($query);
    }

    public function estaActiva(): bool
    {
        $estado = $this->estado instanceof EstadoSolicitud ? $this->estado : EstadoSolicitud::tryFrom((string) $this->estado);

        return $estado !== null && $estado->esActiva();
    }

    public function estaResuelta(): bool
    {
        $estado = $this->estado instanceof EstadoSolicitud ? $this->estado : EstadoSolicitud::tryFrom((string) $this->estado);

        return $estado !== null && $estado->esTerminal();
    }

    public function esCreacion(): bool
    {
        return $this->tipo === TipoSolicitud::CREACION;
    }

    public function esModificacion(): bool
    {
        return $this->tipo === TipoSolicitud::MODIFICACION;
    }

    public function esEliminacion(): bool
    {
        return $this->tipo === TipoSolicitud::ELIMINACION;
    }

    public function esRadicada(): bool
    {
        return $this->estado === EstadoSolicitud::RADICADA;
    }

    public function esEnRevision(): bool
    {
        return $this->estado === EstadoSolicitud::EN_REVISION;
    }

    public function esAprobada(): bool
    {
        return $this->estado === EstadoSolicitud::APROBADA;
    }

    public function esRechazada(): bool
    {
        return $this->estado === EstadoSolicitud::RECHAZADA;
    }

    /**
     * Método de intención para transicionar a 'en_revision'.
     */
    public function transicionarA(EstadoSolicitud $nuevoEstado, User $actor, ?string $observaciones = null): void
    {
        $actual = $this->estado instanceof EstadoSolicitud
            ? $this->estado
            : EstadoSolicitud::from((string) $this->estado);

        if ($actual->esTerminal()) {
            throw SolicitudYaResuelta::crear($this->numero, $actual->value);
        }

        if (! $actual->puedeTransicionarA($nuevoEstado)) {
            throw TransicionNoPermitida::deEstado($actual->value, $nuevoEstado->value);
        }

        $estadoAnterior = $actual->value;
        $this->estado = $nuevoEstado;

        if ($nuevoEstado->esTerminal()) {
            $this->resuelta_por = $actor->id;
            $this->fecha_resolucion = now();
        }

        if ($observaciones !== null && trim($observaciones) !== '') {
            $this->observaciones_resp = trim($observaciones);
        }

        $this->save();

        // Registrar en historial
        SolicitudHistorial::create([
            'solicitud_id' => $this->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $nuevoEstado->value,
            'cambiado_por' => $actor->id,
            'observaciones' => $observaciones,
            'creado_en' => now(),
        ]);
    }
}
