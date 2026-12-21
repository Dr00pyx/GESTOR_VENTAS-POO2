<?php
declare(strict_types=1);

namespace App\Core;

use App\Excepciones\BaseDeDatosException;
use PDO;
use PDOException;

/**
 * Patrón Singleton: garantiza una única conexión PDO y gestión segura de transacciones.
 */
final class ConexionBD
{
    private static ?self $instancia = null;
    private PDO $pdo;

    private function __construct()
    {
        $host    = EnvLoader::obtener('DB_HOST', '127.0.0.1');
        $puerto  = EnvLoader::obtener('DB_PORT', '3306');
        $nombre  = EnvLoader::obtener('DB_NAME', 'tienda_pc_db');
        $usuario = EnvLoader::obtener('DB_USER', 'root');
        $clave   = EnvLoader::obtener('DB_PASS', '');
        $charset = EnvLoader::obtener('DB_CHARSET', 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $puerto, $nombre, $charset);

        try {
            $this->pdo = new PDO($dsn, $usuario, $clave, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new BaseDeDatosException(
                sprintf('No se pudo conectar con la base de datos "%s". Verifica el servidor MySQL/MariaDB y el archivo .env.', $nombre),
                ['host' => $host, 'puerto' => $puerto, 'base_datos' => $nombre],
                $e
            );
        }
    }

    private function __clone()
    {
    }

    public function __wakeup(): never
    {
        throw new \LogicException('No se permite deserializar una instancia Singleton de ConexionBD.');
    }

    public static function obtenerInstancia(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    public function obtenerConexion(): PDO
    {
        return $this->pdo;
    }

    public function iniciarTransaccion(): void
    {
        try {
            if (!$this->pdo->inTransaction()) {
                $this->pdo->beginTransaction();
            }
        } catch (PDOException $e) {
            throw new BaseDeDatosException('No se pudo iniciar la transacción en base de datos.', [], $e);
        }
    }

    public function confirmarTransaccion(): void
    {
        try {
            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }
        } catch (PDOException $e) {
            throw new BaseDeDatosException('No se pudo confirmar la transacción en base de datos.', [], $e);
        }
    }

    public function revertirTransaccion(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function enTransaccion(): bool
    {
        return $this->pdo->inTransaction();
    }

    /**
     * Ejecuta una operación atómica garantizando commit o rollback ante cualquier excepción.
     *
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public function ejecutarEnTransaccion(callable $operacion): mixed
    {
        $transaccionExterna = $this->enTransaccion();
        if (!$transaccionExterna) {
            $this->iniciarTransaccion();
        }

        try {
            $resultado = $operacion();
            if (!$transaccionExterna) {
                $this->confirmarTransaccion();
            }
            return $resultado;
        } catch (\Throwable $e) {
            if (!$transaccionExterna) {
                $this->revertirTransaccion();
            }
            throw $e;
        }
    }
}
