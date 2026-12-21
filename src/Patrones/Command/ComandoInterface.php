<?php
declare(strict_types=1);

namespace App\Patrones\Command;

/**
 * Patrón Command (Interfaz): encapsula una operación de negocio como un objeto ejecutable.
 */
interface ComandoInterface
{
    public function ejecutar(): mixed;

    public function obtenerNombre(): string;

    public function obtenerDescripcion(): string;
}
