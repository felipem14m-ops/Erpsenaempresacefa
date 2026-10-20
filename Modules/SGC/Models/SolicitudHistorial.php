<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class SolicitudHistorial extends Model
{
    protected $table = 'solicitud_historial';

    public $timestamps = false;

    protected $fillable = [
        'solicitud_id',
        'estado_anterior',
        'estado_nuevo',
        'cambiado_por',
        'observaciones',
        'creado_en',
    ];

    protected function casts(): array
    {
        return [
            'creado_en' => 'datetime',
        ];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class, 'solicitud_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cambiado_por');
    }
}
