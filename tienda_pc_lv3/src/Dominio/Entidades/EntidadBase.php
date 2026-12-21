<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

/**
 * Clase base abstracta para todas las entidades del dominio.
 */
abstract class EntidadBase
{
    public function __construct(
        protected ?int $id = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function asignarId(int $id): void
    {
        $this->id = $id;
    }

    public function esNuevoRegistro(): bool
    {
        return $this->id === null || $this->id <= 0;
    }
}
