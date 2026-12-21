<?php
declare(strict_types=1);

namespace App\Enums;

enum RolUsuario: int
{
    case Administrador = 1;
    case Vendedor      = 2;
    case Cliente       = 3;

    public function esStaff(): bool
    {
        return $this === self::Administrador || $this === self::Vendedor;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Vendedor      => 'Vendedor',
            self::Cliente       => 'Cliente',
        };
    }
}
