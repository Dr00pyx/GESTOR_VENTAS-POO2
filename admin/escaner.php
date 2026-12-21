<?php
include __DIR__ . '/includes/admin_header.php';

$datos    = $adminCtrl->escaner();
$codigo   = $datos['codigo'];
$producto = $datos['producto'];
$mensaje  = $datos['mensaje'];
$error    = $datos['error'];
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0"><i class="bi bi-upc-scan me-2 text-info"></i>Escáner Rápido de Código de Barras / SKU</h3>
    <small class="text-secondary">Escanea con lector USB/Bluetooth o ingresa manualmente el código (Ej: <code>7750900000001</code> o <code>GPU-ASU-4060</code>)</small>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-4 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-9">
            <input type="text" name="codigo" class="form-control form-control-lg form-control-dark font-monospace"
                   value="<?= esc($codigo) ?>" autofocus placeholder="Escanea o escribe el código de barras o SKU...">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-acero btn-lg w-100"><i class="bi bi-search me-1"></i>Buscar</button>
        </div>
    </form>
</div>

<?php if ($producto !== null): ?>
    <div class="card-dark p-4">
        <div class="row g-4 align-items-center">
            <div class="col-md-8">
                <span class="badge bg-info text-dark mb-2"><?= esc($producto->getCategoriaNombre()) ?> • <?= esc($producto->getMarcaNombre()) ?></span>
                <h4 class="fw-bold text-white mb-1"><?= esc($producto->getNombre()) ?></h4>
                <div class="text-secondary small mb-3">
                    SKU: <code><?= esc($producto->getSku()) ?></code> |
                    Cód. Barras: <code><?= esc($producto->getCodigoBarras() ?? 'N/A') ?></code> |
                    Precio: <strong><?= esc($moneda) ?> <?= number_format($producto->obtenerPrecioFinal(), 2) ?></strong>
                </div>
                <div class="fs-4">
                    Stock actual: <span class="badge bg-success fs-5"><?= $producto->getStock() ?> unidades</span>
                </div>
            </div>

            <div class="col-md-4">
                <div class="d-grid gap-2">
                    <form method="POST">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="codigo" value="<?= esc($codigo) ?>">
                        <input type="hidden" name="producto_id" value="<?= (int)$producto->getId() ?>">
                        <input type="hidden" name="delta" value="1">
                        <button type="submit" class="btn btn-success w-100 fw-bold">+1 Ingreso Rápido</button>
                    </form>
                    <form method="POST">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="codigo" value="<?= esc($codigo) ?>">
                        <input type="hidden" name="producto_id" value="<?= (int)$producto->getId() ?>">
                        <input type="hidden" name="delta" value="5">
                        <button type="submit" class="btn btn-acero w-100">+5 Caja / Lote</button>
                    </form>
                    <form method="POST">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="codigo" value="<?= esc($codigo) ?>">
                        <input type="hidden" name="producto_id" value="<?= (int)$producto->getId() ?>">
                        <input type="hidden" name="delta" value="-1">
                        <button type="submit" class="btn btn-outline-danger w-100" <?= $producto->getStock() <= 0 ? 'disabled' : '' ?>>-1 Salida Rápida</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
