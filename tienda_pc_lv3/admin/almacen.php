<?php
include __DIR__ . '/includes/admin_header.php';

$datos     = $adminCtrl->almacen();
$productos = $datos['productos'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-semibold text-white mb-0">Almacén Disponible</h3>
        <small class="text-secondary">Solo componentes con stock físico mayor a 0</small>
    </div>
    <a href="stock.php" class="btn btn-sm btn-acero">Ajustar Stock (+ / -)</a>
</div>

<div class="card-dark p-3">
    <?php if (empty($productos)): ?>
        <div class="text-center py-5 text-secondary">
            <i class="bi bi-box-seam fs-1 d-block mb-2"></i>
            El almacén está en 0. Usa <strong>Control Stock</strong> o el <strong>Escáner</strong> para ingresar unidades.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover align-middle mb-0 small">
                <thead>
                    <tr class="text-secondary">
                        <th>Foto</th>
                        <th>Categoría</th>
                        <th>Producto</th>
                        <th>Código Barras</th>
                        <th>Precio</th>
                        <th>Disponible</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p):
                        $srcImg = str_starts_with($p->getImagen(), 'http') ? $p->getImagen() : '../' . $p->getImagen();
                    ?>
                        <tr>
                            <td><img src="<?= esc($srcImg) ?>" width="46" height="46" class="rounded object-fit-cover"></td>
                            <td class="text-secondary"><?= esc($p->getCategoriaNombre()) ?></td>
                            <td>
                                <strong class="text-white d-block"><?= esc($p->getNombre()) ?></strong>
                                <small class="text-secondary"><?= esc($p->getMarcaNombre()) ?> • <?= esc($p->getColor()) ?></small>
                            </td>
                            <td class="font-monospace text-secondary"><?= esc($p->getCodigoBarras() ?? $p->getSku()) ?></td>
                            <td>
                                <?php if ($p->tieneOferta()): ?>
                                    <span class="text-decoration-line-through text-secondary me-1"><?= esc($moneda) ?> <?= number_format($p->getPrecio(), 2) ?></span>
                                    <strong class="text-white"><?= esc($moneda) ?> <?= number_format($p->obtenerPrecioFinal(), 2) ?></strong>
                                <?php else: ?>
                                    <?= esc($moneda) ?> <?= number_format($p->getPrecio(), 2) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $p->estaStockBajo() ? 'bg-warning text-dark' : 'bg-success bg-opacity-75' ?> fs-6">
                                    <?= $p->getStock() ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
