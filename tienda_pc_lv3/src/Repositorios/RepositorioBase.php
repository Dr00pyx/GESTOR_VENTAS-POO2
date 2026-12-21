<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Core\ConexionBD;
use App\Excepciones\BaseDeDatosException;
use PDO;
use PDOException;
use PDOStatement;

/**
 * Patrón Repository (Base Abstracta): encapsula el acceso PDO y traduce PDOException a BaseDeDatosException.
 */
abstract class RepositorioBase implements RepositorioInterface
{
    protected PDO $pdo;

    public function __construct(
        protected readonly ConexionBD $conexion
    ) {
        $this->pdo = $conexion->obtenerConexion();
    }

    protected function prepararYEjecutar(string $sql, array $parametros = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($parametros);
            return $stmt;
        } catch (PDOException $e) {
            throw new BaseDeDatosException(
                'Error al ejecutar la operación en la base de datos.',
                ['sql_estado' => $e->getCode(), 'detalle_tecnico' => $e->getMessage()],
                $e
            );
        }
    }

    protected function consultarFila(string $sql, array $parametros = []): ?array
    {
        $fila = $this->prepararYEjecutar($sql, $parametros)->fetch();
        return $fila === false ? null : $fila;
    }

    /** @return list<array<string, mixed>> */
    protected function consultarTodas(string $sql, array $parametros = []): array
    {
        return $this->prepararYEjecutar($sql, $parametros)->fetchAll();
    }

    protected function consultarEscalar(string $sql, array $parametros = []): mixed
    {
        return $this->prepararYEjecutar($sql, $parametros)->fetchColumn();
    }

    protected function ultimoId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }
}
