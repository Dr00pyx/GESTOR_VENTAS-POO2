<?php
declare(strict_types=1);

namespace App\Traits;

/**
 * Comportamiento compartido para generar metadatos de auditoría de entidades y comandos.
 */
trait AuditableTrait
{
    protected function construirResumenAuditoria(string $accion, array $datos = []): string
    {
        $pares = [];
        foreach ($datos as $clave => $valor) {
            if (is_scalar($valor) || $valor === null) {
                $pares[] = $clave . '=' . (string)($valor ?? 'null');
            }
        }
        return trim($accion . (empty($pares) ? '' : ' [' . implode(', ', $pares) . ']'));
    }
}
