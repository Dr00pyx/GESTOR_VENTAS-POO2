<?php
declare(strict_types=1);

namespace App\Patrones\Observer;

interface ObservadorInterface
{
    /** @return list<string> Lista de nombres de eventos o ['*'] para todos */
    public function eventosSuscritos(): array;

    public function actualizar(EventoDominioInterface $evento): void;
}
