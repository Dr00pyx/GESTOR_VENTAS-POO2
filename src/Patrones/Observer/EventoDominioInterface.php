<?php
declare(strict_types=1);

namespace App\Patrones\Observer;

interface EventoDominioInterface
{
    public function obtenerNombre(): string;
    public function obtenerEntidad(): string;
    public function obtenerEntidadId(): ?int;
    /** @return array<string, mixed> */
    public function obtenerDatos(): array;
    public function obtenerUsuarioId(): ?int;
    public function obtenerFecha(): \DateTimeImmutable;
    public function obtenerResumen(): string;
}
