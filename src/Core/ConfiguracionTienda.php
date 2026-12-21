<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositorios\ConfiguracionRepository;

/**
 * Patrón Singleton: caché centralizado de configuración comercial de la tienda.
 */
final class ConfiguracionTienda
{
    private static ?self $instancia = null;

    /** @var array<string, string> */
    private array $valores = [];

    private function __construct()
    {
        try {
            $repo = new ConfiguracionRepository(ConexionBD::obtenerInstancia());
            $this->valores = $repo->obtenerTodas();
        } catch (\Throwable) {
            // Respaldo seguro si la BD aún no se inicializa o hay error de conexión
            $this->valores = [];
        }
    }

    private function __clone()
    {
    }

    public function __wakeup(): never
    {
        throw new \LogicException('No se permite deserializar ConfiguracionTienda.');
    }

    public static function obtenerInstancia(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    public function obtener(string $clave, string $default = ''): string
    {
        return $this->valores[$clave] ?? $default;
    }

    public function obtenerFloat(string $clave, float $default = 0.0): float
    {
        $valor = $this->valores[$clave] ?? null;
        return is_numeric($valor) ? (float)$valor : $default;
    }

    public function obtenerInt(string $clave, int $default = 0): int
    {
        $valor = $this->valores[$clave] ?? null;
        return is_numeric($valor) ? (int)$valor : $default;
    }

    public function recargar(): void
    {
        $repo = new ConfiguracionRepository(ConexionBD::obtenerInstancia());
        $this->valores = $repo->obtenerTodas();
    }
}
