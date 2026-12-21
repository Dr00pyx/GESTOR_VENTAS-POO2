<?php
require_once __DIR__ . '/config/db.php';

$datos       = contenedor()->tiendaController()->catalogo();
$productos   = $datos['productos'];
$titulo      = $datos['titulo'];
$marcas      = $datos['marcas'];
$categoriaId = $datos['categoriaId'];
$marcaId     = $datos['marcaId'];
$filtro      = $datos['filtro'];
$busqueda    = $datos['busqueda'];
$orden       = $datos['orden'];
$moneda      = $datos['moneda'];

include __DIR__ . '/includes/header.php';
?>

<main class="container pagina-normal">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="index.php#pantalla2" class="text-decoration-none small text-secondary">
                <i class="bi bi-arrow-left me-1"></i>Volver a Categorías
            </a>
            <h2 class="fw-bold mb-0 mt-1"><?= esc($titulo) ?></h2>
            <small class="text-muted"><?= count($productos) ?> componente(s) disponible(s)</small>
        </div>

        <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
            <?php if ($categoriaId): ?><input type="hidden" name="categoria" value="<?= $categoriaId ?>"><?php endif; ?>
            <?php if ($filtro): ?><input type="hidden" name="filtro" value="<?= esc($filtro) ?>"><?php endif; ?>
            <?php if ($busqueda): ?><input type="hidden" name="q" value="<?= esc($busqueda) ?>"><?php endif; ?>

            <select name="marca" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                <option value="0">Todas las marcas</option>
                <?php foreach ($marcas as $m): ?>
                    <option value="<?= (int)$m->getId() ?>" <?= $marcaId === (int)$m->getId() ? 'selected' : '' ?>>
                        <?= esc($m->getNombre()) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="orden" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()">
                <option value="reciente" <?= $orden === 'reciente' ? 'selected' : '' ?>>Ordenar por: Disponibilidad</option>
                <option value="precio_asc" <?= $orden === 'precio_asc' ? 'selected' : '' ?>>Precio: Menor a Mayor</option>
                <option value="precio_desc" <?= $orden === 'precio_desc' ? 'selected' : '' ?>>Precio: Mayor a Menor</option>
                <option value="mas_vendido" <?= $orden === 'mas_vendido' ? 'selected' : '' ?>>Más Vendidos</option>
                <option value="stock_desc" <?= $orden === 'stock_desc' ? 'selected' : '' ?>>Mayor Stock</option>
            </select>
        </form>
    </div>

    <!-- Banner de beneficio por volumen (Strategy) -->
    <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-4 small">
        <span><i class="bi bi-lightning-charge-fill text-warning me-1"></i><strong>Beneficio Arma tu PC:</strong> Llevando 5 o más componentes obtienes <strong>5% de descuento mayorista</strong> automático (o aplica cupones como <code>CYBER10</code>).</span>
        <a href="carrito.php" class="text-decoration-none fw-semibold">Ir al carrito →</a>
    </div>

    <?php if (empty($productos)): ?>
        <div class="alert alert-light border text-center py-5">
            <i class="bi bi-search fs-1 text-muted d-block mb-2"></i>
            No se encontraron componentes con ese filtro. <a href="productos.php">Ver todo el catálogo</a>.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($productos as $p):
                $tieneOferta = $p->tieneOferta();
                $precioFinal = $p->obtenerPrecioFinal();
                $stockTexto  = $p->getStock() > 10 ? '> 10' : (string)$p->getStock();
                $codigoVisible = $p->getCodigoBarras() ? substr($p->getCodigoBarras(), -6) : $p->getSku();
            ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="prod-card">
                        <a href="producto.php?id=<?= (int)$p->getId() ?>" class="prod-img-wrap text-decoration-none">
                            <?php if ($tieneOferta): ?>
                                <span class="badge bg-danger position-absolute top-0 start-0">-<?= $p->obtenerPorcentajeDescuento() ?>% OFERTA</span>
                            <?php elseif ($p->esNuevo()): ?>
                                <span class="badge bg-primary position-absolute top-0 start-0">NUEVO</span>
                            <?php endif; ?>
                            <img src="<?= esc($p->getImagen()) ?>" alt="<?= esc($p->getNombre()) ?>">
                        </a>

                        <div class="prod-title">
                            <a href="producto.php?id=<?= (int)$p->getId() ?>" class="text-decoration-none text-dark">
                                <?= esc($p->getNombre()) ?>
                            </a>
                            <div class="small text-muted fw-normal mt-1" style="font-size:0.75rem;">
                                <?= esc($p->getMarcaNombre()) ?> • <?= esc($p->getColor()) ?>
                            </div>
                        </div>

                        <div class="prod-price">
                            <?php if ($tieneOferta): ?>
                                <small class="text-muted text-decoration-line-through d-block fs-6 fw-normal">
                                    <?= esc($moneda) ?> <?= number_format($p->getPrecio(), 2) ?>
                                </small>
                            <?php endif; ?>
                            <?= esc($moneda) ?> <?= number_format($precioFinal, 2) ?>
                        </div>

                        <div class="prod-meta-row">
                            <div class="meta-box-code" title="<?= esc($p->getCodigoBarras() ?? $p->getSku()) ?>">
                                Cód: <?= esc($codigoVisible) ?>
                            </div>
                            <div class="meta-box-stock">
                                Stock: <?= esc($stockTexto) ?>
                            </div>
                        </div>

                        <button type="button"
                                class="btn-agregar-azul btn-agregar-carrito mt-auto"
                                data-id="<?= (int)$p->getId() ?>"
                                <?= $p->getStock() <= 0 ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : '' ?>>
                            <i class="bi bi-cart-plus-fill me-1"></i>
                            <?= $p->getStock() > 0 ? 'Agregar' : 'Sin Stock' ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
