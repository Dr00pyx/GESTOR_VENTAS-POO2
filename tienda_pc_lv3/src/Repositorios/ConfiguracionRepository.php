<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Core\ConexionBD;
use App\Excepciones\EntidadNoEncontradaException;

final class ConfiguracionRepository extends RepositorioBase
{
    public function __construct(ConexionBD $conexion)
    {
        parent::__construct($conexion);
    }

    /** @return array<string, string> */
    public function obtenerTodas(): array
    {
        $filas = $this->consultarTodas('SELECT clave, valor FROM configuracion');
        $mapa = [];
        foreach ($filas as $fila) {
            $mapa[(string)$fila['clave']] = (string)$fila['valor'];
        }
        return $mapa;
    }

    public function obtenerPorId(int $id): object
    {
        throw new EntidadNoEncontradaException('Configuración', $id);
    }

    public function obtenerTodos(): array
    {
        return [];
    }

    public function guardarValor(string $clave, string $valor): void
    {
        $this->prepararYEjecutar(
            'INSERT INTO configuracion (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
            [$clave, $valor]
        );
    }
}
