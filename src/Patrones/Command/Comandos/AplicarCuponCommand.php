<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Dominio\Entidades\Promocion;
use App\Excepciones\CuponInvalidoException;
use App\Patrones\Command\ComandoAbstracto;
use App\Repositorios\PromocionRepository;

final class AplicarCuponCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly PromocionRepository $promocionRepo,
        private readonly string $codigoCupon,
        private readonly float $subtotalActual
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if (trim($this->codigoCupon) === '') {
            throw new CuponInvalidoException('Ingresa un código de cupón (Ej: CYBER10, SETUP15 o RYZEN8).');
        }
    }

    protected function procesar(): Promocion
    {
        $promo = $this->promocionRepo->buscarPorCodigo($this->codigoCupon);
        if ($promo === null) {
            unset($_SESSION['cupon']);
            throw new CuponInvalidoException('Cupón inválido o inexistente. Prueba con CYBER10.');
        }

        $promo->validarAplicabilidad($this->subtotalActual);
        $_SESSION['cupon'] = [
            'id'                   => $promo->getId(),
            'titulo'               => $promo->getTitulo(),
            'codigo_cupon'         => $promo->getCodigoCupon(),
            'porcentaje_descuento' => $promo->getPorcentajeDescuento(),
            'monto_minimo'         => $promo->getMontoMinimo(),
        ];

        return $promo;
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Aplicar cupón "%s"', strtoupper(trim($this->codigoCupon)));
    }
}
