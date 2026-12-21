<?php
declare(strict_types=1);

namespace App\Patrones\Observer;

interface SujetoInterface
{
    public function adjuntar(ObservadorInterface $observador): void;

    public function desadjuntar(ObservadorInterface $observador): void;

    public function notificar(EventoDominioInterface $evento): void;
}
