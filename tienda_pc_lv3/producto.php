<?php
require_once __DIR__ . '/config/db.php';

$datos    = contenedor()->tiendaController()->detalleProducto();
$producto = $datos['producto'];
$error    = $datos['error'];
$moneda   = $datos['moneda'];

include __DIR__ . '/includes/header.php';
?>

<main class="container pagina-normal">
    <div class="mb-3">
        <a href="productos.php" class="text-decoration-none small text-secondary">
            <i class="bi bi-arrow-left me-1"></i>Volver al Catálogo
        </a>
    </div>

    <?php if ($error !== null || $producto === null): ?>
        <div class="alert alert-warning p-4 text-center">
            <i class="bi bi-exclamation-triangle fs-2 d-block mb-2"></i>
            <?= esc($error ?? 'Producto no disponible.') ?>
            <div class="mt-3"><a href="productos.php" class="btn btn-dark btn-sm">Explorar catálogo</a></div>
        </div>
    <?php else: ?>
        <div class="card border shadow-sm p-4">
            <div class="row g-4 align-items-center">
                <div class="col-md-5 text-center">
                    <div class="bg-light rounded p-4 position-relative">
                        <?php if ($producto->tieneOferta()): ?>
                            <span class="badge bg-danger position-absolute top-0 start-0 m-3 fs-6">
                                -<?= $producto->obtenerPorcentajeDescuento() ?>% OFF
                            </span>
                        <?php elseif ($producto->esNuevo()): ?>
                            <span class="badge bg-primary position-absolute top-0 start-0 m-3 fs-6">NUEVO</span>
                        <?php endif; ?>
                        <img src="<?= esc($producto->getImagen()) ?>" alt="<?= esc($producto->getNombre()) ?>" class="img-fluid rounded" style="max-height:340px; object-fit:contain;">
                    </div>
                </div>

                <div class="col-md-7">
                    <span class="badge bg-secondary mb-2"><?= esc($producto->getCategoriaNombre()) ?> • <?= esc($producto->getMarcaNombre()) ?></span>
                    <h2 class="fw-bold mb-2"><?= esc($producto->getNombre()) ?></h2>
                    <p class="text-muted mb-3"><?= esc($producto->getEspecificaciones() ?? 'Hardware original con garantía oficial.') ?></p>

                    <div class="mb-4">
                        <?php if ($producto->tieneOferta()): ?>
                            <span class="text-muted text-decoration-line-through fs-5 me-2">
                                <?= esc($moneda) ?> <?= number_format($producto->getPrecio(), 2) ?>
                            </span>
                        <?php endif; ?>
                        <span class="display-6 fw-bold" style="color:#e11d2a;">
                            <?= esc($moneda) ?> <?= number_format($producto->obtenerPrecioFinal(), 2) ?>
                        </span>
                    </div>

                    <div class="row g-2 small mb-4">
                        <div class="col-sm-6"><strong>SKU:</strong> <span class="font-monospace"><?= esc($producto->getSku()) ?></span></div>
                        <div class="col-sm-6"><strong>Cód. Barras:</strong> <span class="font-monospace"><?= esc($producto->getCodigoBarras() ?? 'N/A') ?></span></div>
                        <div class="col-sm-6"><strong>Modelo:</strong> <?= esc($producto->getModelo() ?? 'Estándar') ?></div>
                        <div class="col-sm-6"><strong>Color:</strong> <?= esc($producto->getColor()) ?></div>
                        <div class="col-sm-6"><strong>Enfriamiento:</strong> <?= esc($producto->getVentiladores() ?? 'Estándar') ?></div>
                        <div class="col-sm-6">
                            <strong>Disponibilidad:</strong>
                            <span class="badge <?= $producto->getStock() > 0 ? 'bg-success' : 'bg-danger' ?>">
                                <?= $producto->getStock() > 0 ? $producto->getStock() . ' unidades' : 'Agotado' ?>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3">
                        <button type="button"
                                class="btn-agregar-azul btn-agregar-carrito px-4 py-2 w-auto"
                                data-id="<?= (int)$producto->getId() ?>"
                                <?= $producto->getStock() <= 0 ? 'disabled style="opacity:0.5;"' : '' ?>>
                            <i class="bi bi-cart-plus-fill me-2"></i>Agregar al Carrito
                        </button>
                        <a href="carrito.php" class="btn btn-outline-dark px-4 py-2">Ir a Pagar</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
