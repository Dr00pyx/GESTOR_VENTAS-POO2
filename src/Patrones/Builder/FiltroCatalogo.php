<?php
declare(strict_types=1);

namespace App\Patrones\Builder;

/**
 * Objeto inmutable con los criterios de consulta del catálogo construidos mediante FiltroCatalogoBuilder.
 */
final class FiltroCatalogo
{
    public function __construct(
        public readonly int $categoriaId = 0,
        public readonly int $marcaId = 0,
        public readonly string $filtro = '',
        public readonly string $busqueda = '',
        public readonly string $orden = 'reciente',
        public readonly bool $soloConStock = true,
        public readonly bool $soloActivos = true,
        public readonly ?int $limite = null
    ) {
    }
}
