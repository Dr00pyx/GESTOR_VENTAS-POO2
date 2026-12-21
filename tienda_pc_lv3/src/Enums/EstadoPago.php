<?php
declare(strict_types=1);

namespace App\Enums;

enum EstadoPago: string
{
    case Pendiente  = 'pendiente';
    case Verificado = 'verificado';
    case Rechazado  = 'rechazado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente  => 'Por Verificar',
            self::Verificado => 'Verificado',
            self::Rechazado  => 'Rechazado',
        };
    }

    public function claseBadge(): string
    {
        return match ($this) {
            self::Pendiente  => 'bg-warning text-dark',
            self::Verificado => 'bg-success',
            self::Rechazado  => 'bg-danger',
        };
    }
}
