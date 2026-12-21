<?php
declare(strict_types=1);

namespace App\Patrones\Command;

use App\Excepciones\ValidacionException;

/**
 * Patrón Command (Invoker): ejecuta comandos, registra historial y permite deshacer operaciones reversibles
 * sin serializar dependencias PDO en sesión (usando Memento de estado escalar).
 */
final class InvocadorComandos
{
    private const CLAVE_SESION_HISTORIAL = '_historial_comandos';
    private const CLAVE_SESION_DESHACER  = '_ultimo_comando_memento';

    /** @var callable(string, array): ComandoReversibleInterface|null */
    private $rehidratador;

    /** @param callable(string, array): ComandoReversibleInterface|null $rehidratador */
    public function __construct(?callable $rehidratador = null)
    {
        $this->rehidratador = $rehidratador;
    }

    public function definirRehidratador(callable $rehidratador): void
    {
        $this->rehidratador = $rehidratador;
    }

    public function ejecutar(ComandoInterface $comando): mixed
    {
        $resultado = $comando->ejecutar();
        $this->registrarEnHistorial($comando, 'ejecutado');

        if ($comando instanceof ComandoReversibleInterface) {
            $_SESSION[self::CLAVE_SESION_DESHACER] = [
                'clase'       => get_class($comando),
                'memento'     => $comando->exportarMemento(),
                'descripcion' => $comando->obtenerDescripcion(),
            ];
        }

        return $resultado;
    }

    public function puedeDeshacer(): bool
    {
        return !empty($_SESSION[self::CLAVE_SESION_DESHACER]['clase']);
    }

    public function descripcionUltimoDeshacer(): ?string
    {
        $desc = $_SESSION[self::CLAVE_SESION_DESHACER]['descripcion'] ?? null;
        return is_string($desc) ? $desc : null;
    }

    public function deshacerUltimo(): mixed
    {
        $datos = $_SESSION[self::CLAVE_SESION_DESHACER] ?? null;
        if (!is_array($datos) || empty($datos['clase']) || !is_array($datos['memento'] ?? null)) {
            throw new ValidacionException('No hay ninguna operación reciente disponible para deshacer.');
        }

        if ($this->rehidratador === null) {
            throw new ValidacionException('No se ha configurado el reconstructor de comandos reversibles.');
        }

        $comando = ($this->rehidratador)((string)$datos['clase'], $datos['memento']);
        $resultado = $comando->deshacer();
        $this->registrarEnHistorial($comando, 'deshecho');
        unset($_SESSION[self::CLAVE_SESION_DESHACER]);

        return $resultado;
    }

    /** @return list<array{comando: string, descripcion: string, estado: string, hora: string}> */
    public function obtenerHistorial(): array
    {
        $historial = $_SESSION[self::CLAVE_SESION_HISTORIAL] ?? [];
        return is_array($historial) ? $historial : [];
    }

    private function registrarEnHistorial(ComandoInterface $comando, string $estado): void
    {
        $historial = $this->obtenerHistorial();
        array_unshift($historial, [
            'comando'     => $comando->obtenerNombre(),
            'descripcion' => $comando->obtenerDescripcion(),
            'estado'      => $estado,
            'hora'        => date('H:i:s'),
        ]);
        $_SESSION[self::CLAVE_SESION_HISTORIAL] = array_slice($historial, 0, 15);
    }
}
