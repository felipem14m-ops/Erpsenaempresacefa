<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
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
