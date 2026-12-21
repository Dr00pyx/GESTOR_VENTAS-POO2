<?php
declare(strict_types=1);

namespace App\Patrones\Command;

use App\Traits\AuditableTrait;

abstract class ComandoAbstracto implements ComandoInterface
{
    use AuditableTrait;

    public function obtenerNombre(): string
    {
        $partes = explode('\\', static::class);
        return end($partes) ?: static::class;
    }

    /** Template Method opcional para validación previa antes de ejecutar */
    protected function validarAntesDeEjecutar(): void
    {
    }

    abstract protected function procesar(): mixed;

    final public function ejecutar(): mixed
    {
        $this->validarAntesDeEjecutar();
        return $this->procesar();
    }
}
