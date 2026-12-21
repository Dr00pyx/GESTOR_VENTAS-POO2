<?php
declare(strict_types=1);

namespace App\Enums;

/**
 * Enum tipado con máquina de estados permitida para los pedidos.
 */
enum EstadoPedido: string
{
    case Pendiente   = 'pendiente';
    case Pagado      = 'pagado';
    case Ensamblando = 'ensamblando';
    case Enviado     = 'enviado';
    case Entregado   = 'entregado';
    case Cancelado   = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente   => 'Pendiente',
            self::Pagado      => 'Pagado',
            self::Ensamblando => 'En Ensamblaje',
            self::Enviado     => 'Enviado',
            self::Entregado   => 'Entregado',
            self::Cancelado   => 'Cancelado',
        };
    }

    public function claseBadge(): string
    {
        return match ($this) {
            self::Pendiente   => 'bg-warning text-dark',
            self::Pagado      => 'bg-info text-dark',
            self::Ensamblando => 'bg-primary',
            self::Enviado     => 'bg-secondary',
            self::Entregado   => 'bg-success',
            self::Cancelado   => 'bg-danger',
        };
    }

    /** @return list<self> */
    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Pendiente   => [self::Pagado, self::Ensamblando, self::Cancelado],
            self::Pagado      => [self::Ensamblando, self::Enviado, self::Entregado, self::Cancelado],
            self::Ensamblando => [self::Enviado, self::Entregado, self::Cancelado],
            self::Enviado     => [self::Entregado],
            self::Entregado   => [],
            self::Cancelado   => [],
        };
    }

    public function puedeTransicionarA(self $destino): bool
    {
        if ($this === $destino) {
            return true;
        }
        return in_array($destino, $this->transicionesPermitidas(), true);
    }
}
