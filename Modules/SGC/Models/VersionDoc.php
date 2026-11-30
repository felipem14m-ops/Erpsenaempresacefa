<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use App\Models\User;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\SGC\Enums\EstadoDocumento;

class VersionDoc extends Model
{
    protected $table = 'versiones_doc';

    public $timestamps = false;

    protected $fillable = [
        'documento_id',
        'numero_version',
        'descripcion_cambio',
        'archivo_ruta',
        'archivo_nombre',
        'archivo_tamano_kb',
        'archivo_formato',
        'estado',
        'publicado_por',
        'fecha_publicacion',
        'fecha_obsolescencia',
        'creado_por',
        'creado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_publicacion' => 'datetime',
            'fecha_obsolescencia' => 'datetime',
            'creado_en' => 'datetime',
            'estado' => EstadoDocumento::class,
        ];
    }

    /**
     * Accesor para la etiqueta legible del estado de la versión.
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

    /**
     * Categorías usadas por el filtro del historial. Por defecto se deducen de la descripción.
     *
     * @return list<string>
     */
    public function categoriasCambio(?string $texto = null): array
    {
        $texto = Str::lower(Str::ascii($texto ?? (string) $this->descripcion_cambio));
        $esInicial = in_array((string) $this->numero_version, ['1', '1.0'], true);

        return array_keys(array_filter([
            'inicial' => $esInicial || Str::contains($texto, ['inicial', 'creacion']),
            'contenido' => Str::contains($texto, ['contenido', 'actualizacion']),
            'estado' => Str::contains($texto, ['estado', 'vigente', 'obsoleto']),
            'correccion' => Str::contains($texto, 'correccion'),
        ]));
    }

    public function documento()
    {
        return $this->belongsTo(Documento::class, 'documento_id');
    }

    public function publicador()
    {
        return $this->belongsTo(User::class, 'publicado_por');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /**
     * Filtros comunes de la pantalla y la exportación, para que ambas devuelvan los mismos registros.
     *
     * @param  array<string, mixed>  $filtros
     */
    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        $search = trim((string) ($filtros['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('numero_version', 'LIKE', "%{$search}%")
                    ->orWhere('descripcion_cambio', 'LIKE', "%{$search}%")
                    ->orWhere('archivo_nombre', 'LIKE', "%{$search}%")
                    ->orWhereHas('documento', function (Builder $d) use ($search) {
                        $d->where('codigo', 'LIKE', "%{$search}%")
                            ->orWhere('nombre', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('publicador', function (Builder $u) use ($search) {
                        $u->where('nombre_completo', 'LIKE', "%{$search}%")
                            ->orWhere('nombre_usuario', 'LIKE', "%{$search}%");
                    });
            });
        }

        $estado = $filtros['estado'] ?? null;
        if (! empty($estado) && $estado !== 'all') {
            $query->where('estado', $estado);
        }

        foreach (['proceso_id', 'area_id', 'tipo_doc_id'] as $campo) {
            $valor = $filtros[$campo] ?? null;
            if (! empty($valor) && $valor !== 'all') {
                $query->whereHas('documento', fn (Builder $d) => $d->where($campo, $valor));
            }
        }

        if (! empty($filtros['fecha'])) {
            try {
                $query->whereDate('creado_en', Carbon::parse($filtros['fecha'])->toDateString());
            } catch (InvalidFormatException) {
                // Una fecha con formato no válido se ignora.
            }
        }

        return $query;
    }

    public function scopeVigente($query)
    {
        return $query->where('estado', EstadoDocumento::VIGENTE->value);
    }

    public function scopeObsoleto($query)
    {
        return $query->where('estado', EstadoDocumento::OBSOLETO->value);
    }

    public function scopeBorrador($query)
    {
        return $query->where('estado', EstadoDocumento::BORRADOR->value);
    }
}
