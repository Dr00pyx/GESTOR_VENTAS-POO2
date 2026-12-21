<?php
declare(strict_types=1);

namespace App\Repositorios;

use App\Dominio\Entidades\RegistroAuditoria;
use App\Excepciones\EntidadNoEncontradaException;

final class AuditoriaRepository extends RepositorioBase
{
    public function registrar(RegistroAuditoria $registro): int
    {
        $this->prepararYEjecutar(
            'INSERT INTO auditoria (usuario_id, entidad, entidad_id, accion, detalle, ip_origen)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                $registro->getUsuarioId(),
                $registro->getEntidad(),
                $registro->getEntidadId(),
                $registro->getAccion(),
                $registro->getDetalle(),
                $registro->getIpOrigen(),
            ]
        );
        $id = $this->ultimoId();
        $registro->asignarId($id);
        return $id;
    }

    /** @return list<RegistroAuditoria> */
    public function obtenerRecientes(int $limite = 100): array
    {
        $filas = $this->consultarTodas(
            'SELECT a.*, u.nombre_completo AS usuario_nombre
             FROM auditoria a
             LEFT JOIN usuarios u ON a.usuario_id = u.id
             ORDER BY a.id DESC
             LIMIT ' . max(1, (int)$limite)
        );
        return array_map([RegistroAuditoria::class, 'desdeArreglo'], $filas);
    }

    public function obtenerPorId(int $id): RegistroAuditoria
    {
        $fila = $this->consultarFila('SELECT * FROM auditoria WHERE id = ?', [$id]);
        if ($fila === null) {
            throw new EntidadNoEncontradaException('Auditoría', $id);
        }
        return RegistroAuditoria::desdeArreglo($fila);
    }

    /** @return list<RegistroAuditoria> */
    public function obtenerTodos(): array
    {
        return $this->obtenerRecientes(200);
    }
}
