<?php
include __DIR__ . '/includes/admin_header.php';

$datos     = $adminCtrl->ofertas();
$productos = $datos['productos'];
$mensaje   = $datos['mensaje'];
$error     = $datos['error'];
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Gestor de Ofertas (Almacén)</h3>
    <small class="text-secondary">Ingresa el porcentaje de descuento y presiona Play (▶) para activar la oferta</small>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-3">
    <?php if (empty($productos)): ?>
        <div class="text-center py-5 text-secondary">
            No hay productos con stock en el almacén. Agrega unidades primero en <strong>Control Stock</strong>.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover align-middle mb-0 small">
                <thead>
                    <tr class="text-secondary">
                        <th>Producto (En Almacén)</th>
                        <th>Stock</th>
                        <th>Precio Normal</th>
                        <th>Precio Oferta Actual</th>
                        <th style="width: 240px;">Aplicar % / Play</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <tr>
                            <td>
                                <strong class="text-white d-block"><?= esc($p->getNombre()) ?></strong>
                                <small class="text-secondary"><?= esc($p->getMarcaNombre()) ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?= $p->getStock() ?></span></td>
                            <td><?= esc($moneda) ?> <?= number_format($p->getPrecio(), 2) ?></td>
                            <td>
                                <?php if ($p->tieneOferta()): ?>
                                    <span class="badge bg-success bg-opacity-75 fs-6"><?= esc($moneda) ?> <?= number_format((float)$p->getPrecioOferta(), 2) ?> (-<?= $p->obtenerPorcentajeDescuento() ?>%)</span>
                                <?php else: ?>
                                    <span class="text-secondary">Sin oferta</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    <form method="POST" class="d-flex gap-1">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="producto_id" value="<?= (int)$p->getId() ?>">
                                        <input type="hidden" name="accion" value="play">
                                        <input type="number" name="porcentaje" min="1" max="90" value="10" class="form-control form-control-sm form-control-dark" style="width:70px;" title="% Descuento">
                                        <button type="submit" class="btn btn-sm btn-acero" title="Activar Oferta (Play)"><i class="bi bi-play-fill"></i></button>
                                    </form>
                                    <?php if ($p->tieneOferta()): ?>
                                        <form method="POST">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="producto_id" value="<?= (int)$p->getId() ?>">
                                            <input type="hidden" name="accion" value="stop">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary text-light" title="Quitar Oferta (Stop)"><i class="bi bi-stop-fill"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
