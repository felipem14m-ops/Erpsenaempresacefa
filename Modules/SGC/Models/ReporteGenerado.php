<?php

declare(strict_types=1);

namespace Modules\SGC\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ReporteGenerado — Modelo inmutable
 * Representa el registro de auditoría de cada exportación de reporte.
 * Por diseño: sin updated_at, sin update, sin delete.
 * El modelo bloquea cualquier intento de modificar o eliminar un registro.
 */
final class ReporteGenerado extends Model
{
    protected $table = 'reportes_generados';

    /** Sin updated_at por diseño (registro inmutable). */
    public $timestamps = false;

    /**
     * created_at se gestiona manualmente al crear.
     */
    const CREATED_AT = 'created_at';

    protected $fillable = [
        'tipo',
        'formato',
        'filtros',
        'hash_sha256',
        'codigo_verificacion',
        'generado_por',
        'resultado',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'filtros'    => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Bloquea el update: el registro es inmutable.
     * @throws \LogicException
     */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            throw new \LogicException('ReporteGenerado es inmutable: no se puede actualizar.');
        }

        $this->created_at = now();

        return parent::save($options);
    }

    /**
     * Bloquea el delete: el registro es inmutable.
     * @throws \LogicException
     */
    public function delete(): ?bool
    {
        throw new \LogicException('ReporteGenerado es inmutable: no se puede eliminar.');
    }

    /**
     * Método de fábrica estático para crear el registro (única operación permitida).
     *
     * @param  array<string, mixed> $filtros
     */
    public static function crear(
        string $tipo,
        string $formato,
        array $filtros,
        string $hash,
        string $codigo,
        int $generadoPor,
        string $resultado = 'exitoso',
    ): self {
        $modelo = new self([
            'tipo'                => $tipo,
            'formato'             => $formato,
            'filtros'             => $filtros,
            'hash_sha256'         => $hash,
            'codigo_verificacion' => $codigo,
            'generado_por'        => $generadoPor,
            'resultado'           => $resultado,
        ]);

        $modelo->save();

        return $modelo;
    }

    /** Relación con el usuario generador. */
    public function generador(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'generado_por');
    }
}
