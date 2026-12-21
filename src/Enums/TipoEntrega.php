<?php
declare(strict_types=1);

namespace App\Enums;

enum TipoEntrega: string
{
    case RecojoTienda   = 'recojo_tienda';
    case EnvioDomicilio = 'envio_domicilio';

    public function etiqueta(): string
    {
        return match ($this) {
            self::RecojoTienda   => 'Recojo en Tienda',
            self::EnvioDomicilio => 'Envío a Domicilio / Agencia',
        };
    }
}
