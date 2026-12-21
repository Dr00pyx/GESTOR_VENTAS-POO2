<?php
declare(strict_types=1);

namespace App\Patrones\Command;

/**
 * Extensión del patrón Command para operaciones reversibles (soporte Deshacer / Undo con Memento escalar).
 */
interface ComandoReversibleInterface extends ComandoInterface
{
    public function deshacer(): mixed;

    /** @return array<string, scalar|null> */
    public function exportarMemento(): array;
}
