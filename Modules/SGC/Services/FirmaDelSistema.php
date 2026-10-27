<?php

declare(strict_types=1);

namespace Modules\SGC\Services;

use Illuminate\Support\Str;

/**
 * FirmaDelSistema
 * Genera el sello de integridad para reportes de auditoría.
 *
 * LIMITACIÓN HONESTA (documentada en SGC_REPORTES_CAMBIOS.md):
 * Este sello NO es una firma electrónica certificada. Es un hash SHA-256
 * del contenido del reporte más un código de verificación derivado de HMAC-SHA256.
 * Las restricciones de permisos del PDF son una barrera de uso, NO una garantía
 * criptográfica de inalterabilidad. La integridad verificable la da el hash +
 * código de verificación registrados en reportes_generados.
 */
final class FirmaDelSistema
{
    /**
     * Calcula el hash SHA-256 del contenido del reporte.
     *
     * @param  array<string, mixed> $contenido Datos del reporte (filtros + filas + indicadores)
     */
    public function calcularHash(array $contenido): string
    {
        return hash('sha256', json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * Genera un código de verificación corto y legible (12 chars) derivado
     * de HMAC-SHA256 con la clave de la aplicación o la variable de entorno
     * dedicada SGC_FIRMA_KEY. El código va impreso en el pie del PDF de auditoría.
     */
    public function calcularCodigoVerificacion(string $hash): string
    {
        $clave = config('sgc.reportes.firma_key', config('app.key', 'fallback-key'));

        // Si la clave tiene el prefijo "base64:" de Laravel, la decodificamos
        if (str_starts_with((string) $clave, 'base64:')) {
            $clave = base64_decode(substr((string) $clave, 7));
        }

        $hmac = hash_hmac('sha256', $hash, (string) $clave);

        // Tomamos los primeros 16 caracteres del hex y los formateamos como XXXX-XXXX-XXXX
        $raw  = strtoupper(substr($hmac, 0, 12));

        return sprintf('%s-%s-%s', substr($raw, 0, 4), substr($raw, 4, 4), substr($raw, 8, 4));
    }

    /**
     * Texto del pie del PDF de auditoría con el sello completo.
     */
    public function textoPieFirma(string $hash, string $codigo, string $usuario, string $fechaHora): string
    {
        return implode(' | ', [
            "Generado por: {$usuario}",
            "Fecha: {$fechaHora}",
            "Cód. Verificación: {$codigo}",
            "SHA-256: " . strtoupper(substr($hash, 0, 16)) . '…',
        ]);
    }
}
