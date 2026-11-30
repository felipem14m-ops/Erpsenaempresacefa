<?php

namespace Modules\SGC\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $table = 'areas';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'proceso_id',
        'activo',
        'creado_en',
        'imagen',
    ];

    protected $appends = [
        'imagen_url',
    ];

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * getImagenUrlAttribute
     * Devuelve la URL pública de la imagen del área.
     * Si el área no tiene imagen asignada, retorna null para que el frontend
     * muestre el placeholder correspondiente.
     */
    public function getImagenUrlAttribute(): ?string
    {
        if (empty($this->imagen)) {
            return null;
        }

        return asset('storage/'.$this->imagen);
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function proceso()
    {
        return $this->belongsTo(Proceso::class, 'proceso_id');
    }

    public function documentos()
    {
        return $this->hasMany(Documento::class, 'area_id');
    }
}
