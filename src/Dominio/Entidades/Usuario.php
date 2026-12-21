<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Enums\RolUsuario;

final class Usuario extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $usuario,
        private string $nombreCompleto,
        private ?string $correo,
        private ?string $telefono,
        private string $passwordHash,
        private RolUsuario $rol,
        private bool $activo = true
    ) {
        parent::__construct($id);
    }

    public static function desdeArreglo(array $fila): self
    {
        $rolId = (int)($fila['rol_id'] ?? 3);
        $rol = RolUsuario::tryFrom($rolId) ?? RolUsuario::Cliente;

        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['usuario'],
            (string)$fila['nombre_completo'],
            $fila['correo'] ?? null,
            $fila['telefono'] ?? null,
            (string)$fila['password'],
            $rol,
            (bool)($fila['activo'] ?? true)
        );
    }

    public function verificarClave(string $clavePlana): bool
    {
        if (str_starts_with($this->passwordHash, 'SEED_SHA256:')) {
            $esperado = substr($this->passwordHash, strlen('SEED_SHA256:'));
            return hash_equals($esperado, hash('sha256', $clavePlana));
        }
        return password_verify($clavePlana, $this->passwordHash);
    }

    public function necesitaRehash(): bool
    {
        if (str_starts_with($this->passwordHash, 'SEED_SHA256:')) {
            return true;
        }
        return password_needs_rehash($this->passwordHash, PASSWORD_DEFAULT);
    }

    public function actualizarHash(string $nuevoHash): void
    {
        $this->passwordHash = $nuevoHash;
    }

    public function getUsuario(): string { return $this->usuario; }
    public function getNombreCompleto(): string { return $this->nombreCompleto; }
    public function getCorreo(): ?string { return $this->correo; }
    public function getTelefono(): ?string { return $this->telefono; }
    public function getRol(): RolUsuario { return $this->rol; }
    public function estaActivo(): bool { return $this->activo; }
    public function esStaff(): bool { return $this->rol->esStaff(); }
}
