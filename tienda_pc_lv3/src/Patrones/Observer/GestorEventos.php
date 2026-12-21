<?php
declare(strict_types=1);

namespace App\Patrones\Observer;

/**
 * Patrón Observer (Sujeto / Publicador Central): distribuye eventos de dominio a todos los observadores suscritos.
 */
final class GestorEventos implements SujetoInterface
{
    /** @var list<ObservadorInterface> */
    private array $observadores = [];

    public function adjuntar(ObservadorInterface $observador): void
    {
        foreach ($this->observadores as $existente) {
            if ($existente === $observador) {
                return;
            }
        }
        $this->observadores[] = $observador;
    }

    public function desadjuntar(ObservadorInterface $observador): void
    {
        $this->observadores = array_values(array_filter(
            $this->observadores,
            static fn(ObservadorInterface $obs): bool => $obs !== $observador
        ));
    }

    public function notificar(EventoDominioInterface $evento): void
    {
        $nombreEvento = $evento->obtenerNombre();
        foreach ($this->observadores as $observador) {
            $suscritos = $observador->eventosSuscritos();
            if (in_array('*', $suscritos, true) || in_array($nombreEvento, $suscritos, true)) {
                $observador->actualizar($evento);
            }
        }
    }

    /** @return list<string> */
    public function obtenerObservadoresActivos(): array
    {
        return array_map(static fn(ObservadorInterface $o): string => get_class($o), $this->observadores);
    }
}
