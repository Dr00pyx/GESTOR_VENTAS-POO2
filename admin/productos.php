<?php
include __DIR__ . '/includes/admin_header.php';

$datos = $adminCtrl->productos();
$mensaje    = $datos['mensaje'];
$error      = $datos['error'];
$categorias = $datos['categorias'];
$catActiva  = $datos['catActiva'];
$productos  = $datos['productos'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-semibold text-white mb-0">Catálogo Maestro de Productos</h3>
        <small class="text-secondary">Todos los componentes registrados (incluye stock en 0)</small>
    </div>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($categorias as $c): ?>
        <a href="productos.php?cat=<?= (int)$c->getId() ?>" class="btn btn-sm <?= $catActiva === (int)$c->getId() ? 'btn-acero' : 'btn-outline-secondary text-light' ?>">
            <?= esc($c->getNombre()) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card-dark p-3">
    <div class="table-responsive">
        <table class="table table-dark-custom table-hover align-middle mb-0 small">
            <thead>
                <tr class="text-secondary">
                    <th>Foto</th>
                    <th>Código Barras / SKU</th>
                    <th>Producto / Detalles</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Cambiar Foto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p):
                    $srcImg = str_starts_with($p->getImagen(), 'http') ? $p->getImagen() : '../' . $p->getImagen();
                ?>
                    <tr>
                        <td><img src="<?= esc($srcImg) ?>" width="50" height="50" class="rounded object-fit-cover border border-secondary"></td>
                        <td class="font-monospace text-secondary">
                            <div><?= esc($p->getCodigoBarras() ?? '—') ?></div>
                            <small><?= esc($p->getSku()) ?></small>
                        </td>
                        <td>
                            <strong class="text-white d-block"><?= esc($p->getNombre()) ?></strong>
                            <span class="text-secondary"><?= esc($p->getMarcaNombre()) ?> • <?= esc($p->getColor()) ?> • <?= esc($p->getVentiladores() ?? 'Estándar') ?></span>
                            <?php if ($p->esNuevo()): ?><span class="badge bg-primary ms-1">NUEVO</span><?php endif; ?>
                        </td>
                        <td><?= esc($moneda) ?> <?= number_format($p->getPrecio(), 2) ?></td>
                        <td>
                            <span class="badge <?= $p->getStock() > 0 ? 'bg-success bg-opacity-75' : 'bg-secondary bg-opacity-50' ?>">
                                <?= $p->getStock() ?> uds.
                            </span>
                        </td>
                        <td style="width: 240px;">
                            <form method="POST" enctype="multipart/form-data" class="d-flex gap-1">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="producto_id" value="<?= (int)$p->getId() ?>">
                                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm form-control-dark" required>
                                <button type="submit" class="btn btn-sm btn-acero" title="Guardar foto"><i class="bi bi-upload"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
