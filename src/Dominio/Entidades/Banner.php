<?php
declare(strict_types=1);

namespace App\Dominio\Entidades;

use App\Excepciones\ValidacionException;

final class Banner extends EntidadBase
{
    public function __construct(
        ?int $id,
        private string $posicion,
        private ?string $etiqueta,
        private string $titulo,
        private ?string $subtitulo,
        private ?float $precioDestacado,
        private string $imagen,
        private string $enlace = 'productos.php',
        private int $orden = 1,
        private bool $activo = true
    ) {
        parent::__construct($id);
        if (!in_array($posicion, ['slider_principal', 'combo_doble'], true)) {
            throw new ValidacionException('Posición de banner no válida.');
        }
        if (trim($titulo) === '') {
            throw new ValidacionException('El título del banner no puede estar vacío.');
        }
    }

    public static function desdeArreglo(array $fila): self
    {
        return new self(
            isset($fila['id']) ? (int)$fila['id'] : null,
            (string)$fila['posicion'],
            $fila['etiqueta'] ?? null,
            (string)$fila['titulo'],
            $fila['subtitulo'] ?? null,
            isset($fila['precio_destacado']) && $fila['precio_destacado'] !== null ? (float)$fila['precio_destacado'] : null,
            (string)$fila['imagen'],
            (string)($fila['enlace'] ?? 'productos.php'),
            (int)($fila['orden'] ?? 1),
            (bool)($fila['activo'] ?? true)
        );
    }

    public function getPosicion(): string { return $this->posicion; }
    public function getEtiqueta(): ?string { return $this->etiqueta; }
    public function getTitulo(): string { return $this->titulo; }
    public function getSubtitulo(): ?string { return $this->subtitulo; }
    public function getPrecioDestacado(): ?float { return $this->precioDestacado; }
    public function getImagen(): string { return $this->imagen; }
    public function getEnlace(): string { return $this->enlace; }
    public function getOrden(): int { return $this->orden; }
    public function estaActivo(): bool { return $this->activo; }
}
