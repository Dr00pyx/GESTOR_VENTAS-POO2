<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Excepciones\CuponInvalidoException;

final class Promocion extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $titulo,
        private ?string $codigoCupon,
        private int $porcentajeDescuento,
        private float $montoMinimo,
        private string $fechaInicio,
        private string $fechaFin,
        private bool $activo = true
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['titulo'],
            $fila['codigo_cupon'] ?? null,
            (int)$fila['porcentaje_descuento'],
            (float)($fila['monto_minimo'] ?? 0.0),
            (string)$fila['fecha_inicio'],
            (string)$fila['fecha_fin'],
            (bool)($fila['activo'] ?? true)
        );
    }

    public function validarAplicabilidad(float $subtotal): void
    {
        if (!$this->activo) {
            throw new CuponInvalidoException('Este cupón ya no se encuentra activo.');
        }

        $hoy = date('Y-m-d');
        if ($hoy < $this->fechaInicio || $hoy > $this->fechaFin) {
            throw new CuponInvalidoException(
                sprintf('El cupón %s venció o aún no está vigente (%s al %s).', $this->codigoCupon ?? '', $this->fechaInicio, $this->fechaFin)
            );
        }

        if ($subtotal < $this->montoMinimo) {
            throw new CuponInvalidoException(
                sprintf('El cupón %s requiere una compra mínima de S/ %.2f.', $this->codigoCupon ?? '', $this->montoMinimo)
            );
        }
    }

    public function getTitulo(): string { return $this->titulo; }
    public function getCodigoCupon(): ?string { return $this->codigoCupon; }
    public function getPorcentajeDescuento(): int { return $this->porcentajeDescuento; }
    public function getMontoMinimo(): float { return $this->montoMinimo; }
    public function getFechaInicio(): string { return $this->fechaInicio; }
    public function getFechaFin(): string { return $this->fechaFin; }
    public function estaActivo(): bool { return $this->activo; }
}
