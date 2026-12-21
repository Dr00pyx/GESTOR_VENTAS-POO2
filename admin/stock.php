<?php
include __DIR__ . '/includes/admin_header.php';

$datos = $adminCtrl->stock();
$categorias          = $datos['categorias'];
$catActiva           = $datos['catActiva'];
$productos           = $datos['productos'];
$puedeDeshacer       = $datos['puedeDeshacer'];
$descripcionDeshacer = $datos['descripcionDeshacer'];
$flashes             = $datos['flashes'];
$error               = $datos['error'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-semibold text-white mb-0">Control de Stock (Patrón Command + Deshacer)</h3>
        <small class="text-secondary">Agrega o quita unidades del almacén; cada ajuste dispara KardexInventarioObserver</small>
    </div>

    <?php if ($puedeDeshacer): ?>
        <form method="POST">
            <?= csrf_campo() ?>
            <input type="hidden" name="deshacer" value="1">
            <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Deshacer: <?= esc($descripcionDeshacer ?? 'Último ajuste') ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= esc($f['tipo']) ?> py-2 small"><?= esc($f['mensaje']) ?></div>
<?php endforeach; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($categorias as $c): ?>
        <a href="stock.php?cat=<?= (int)$c->getId() ?>" class="btn btn-sm <?= $catActiva === (int)$c->getId() ? 'btn-acero' : 'btn-outline-secondary text-light' ?>">
            <?= esc($c->getNombre()) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card-dark p-3">
    <div class="table-responsive">
        <table class="table table-dark-custom table-hover align-middle mb-0 small">
            <thead>
                <tr class="text-secondary">
                    <th>Producto</th>
                    <th>Código Barras / SKU</th>
                    <th class="text-center" style="width: 210px;">Contador de Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td>
                            <strong class="text-white d-block"><?= esc($p->getNombre()) ?></strong>
                            <small class="text-secondary"><?= esc($p->getMarcaNombre()) ?> • <?= esc($p->getColor()) ?></small>
                        </td>
                        <td class="font-monospace text-secondary"><?= esc($p->getCodigoBarras() ?? $p->getSku()) ?></td>
                        <td class="text-center">
                            <div class="d-inline-flex align-items-center gap-2">
                                <form method="POST">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="producto_id" value="<?= (int)$p->getId() ?>">
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary text-light px-2" <?= $p->getStock() <= 0 ? 'disabled' : '' ?>>
                                        <i class="bi bi-dash-lg"></i>
                                    </button>
                                </form>

                                <span class="fs-5 fw-bold px-2 <?= $p->getStock() > 0 ? 'text-white' : 'text-secondary' ?>" style="min-width:42px;">
                                    <?= $p->getStock() ?>
                                </span>

                                <form method="POST">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="producto_id" value="<?= (int)$p->getId() ?>">
                                    <input type="hidden" name="delta" value="1">
                                    <button type="submit" class="btn btn-sm btn-acero px-2">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
