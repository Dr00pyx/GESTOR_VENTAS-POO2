<?php
require_once __DIR__ . '/config/db.php';

$datos  = contenedor()->tiendaController()->seguimientoPedido();
$codigo = $datos['codigo'];
$pedido = $datos['pedido'];
$error  = $datos['error'];
$moneda = $datos['moneda'];

include __DIR__ . '/includes/header.php';
?>

<main class="container pagina-normal" style="max-width: 820px;">
    <div class="text-center mb-4">
        <h2 class="fw-bold"><i class="bi bi-truck me-2" style="color:#ff5e00;"></i>Seguimiento de Pedido</h2>
        <p class="text-muted small">Ingresa tu código de orden (Ej: <code>PED-2026-0001</code>, <code>PED-2026-0002</code>, <code>PED-2026-0003</code>)</p>
    </div>

    <form method="GET" class="card border shadow-sm p-3 mb-4">
        <div class="input-group">
            <input type="text" name="codigo" class="form-control" value="<?= esc($codigo) ?>" placeholder="Código de pedido (Ej: PED-2026-0001)" required>
            <button type="submit" class="btn btn-dark px-4">Consultar</button>
        </div>
    </form>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= esc($error) ?></div>
    <?php elseif ($pedido !== null): ?>
        <div class="card border shadow-sm p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-3">
                <div>
                    <small class="text-muted d-block">Orden</small>
                    <h4 class="fw-bold mb-0 font-monospace"><?= esc($pedido->getCodigoPedido()) ?></h4>
                </div>
                <span class="badge <?= esc($pedido->getEstado()->claseBadge()) ?> fs-6 px-3 py-2">
                    <?= esc($pedido->getEstado()->etiqueta()) ?>
                </span>
            </div>

            <div class="row g-3 small mb-4">
                <div class="col-md-6"><strong>Cliente:</strong> <?= esc($pedido->getClienteNombre()) ?></div>
                <div class="col-md-6"><strong>Entrega:</strong> <?= esc($pedido->getTipoEntrega()->etiqueta()) ?></div>
                <div class="col-md-6"><strong>Destino:</strong> <?= esc($pedido->getDireccionEnvio() ?? 'Sede Central') ?></div>
                <div class="col-md-6">
                    <strong>Estado del Pago:</strong>
                    <?php if ($pedido->getPago() !== null): ?>
                        <span class="badge <?= esc($pedido->getPago()->getEstadoPago()->claseBadge()) ?>">
                            <?= esc($pedido->getPago()->getMetodoNombre()) ?> — <?= esc($pedido->getPago()->getEstadoPago()->etiqueta()) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <h6 class="fw-bold mb-2">Detalle de Componentes</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Cant.</th>
                            <th class="text-end">P. Unit.</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedido->getDetalles() as $det): ?>
                            <tr>
                                <td><?= esc($det->getProductoNombre()) ?> <small class="text-muted">(<?= esc($det->getProductoSku()) ?>)</small></td>
                                <td class="text-center"><?= $det->getCantidad() ?></td>
                                <td class="text-end"><?= esc($moneda) ?> <?= number_format($det->getPrecioUnitario(), 2) ?></td>
                                <td class="text-end fw-semibold"><?= esc($moneda) ?> <?= number_format($det->getSubtotal(), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-end mt-3">
                <div class="small text-muted">Subtotal: <?= esc($moneda) ?> <?= number_format($pedido->getSubtotal(), 2) ?></div>
                <?php if ($pedido->getDescuento() > 0): ?>
                    <div class="small text-success">Descuento: -<?= esc($moneda) ?> <?= number_format($pedido->getDescuento(), 2) ?></div>
                <?php endif; ?>
                <?php if ($pedido->getCostoEnvio() > 0): ?>
                    <div class="small text-muted">Envío: <?= esc($moneda) ?> <?= number_format($pedido->getCostoEnvio(), 2) ?></div>
                <?php endif; ?>
                <div class="fs-4 fw-bold text-danger">Total: <?= esc($moneda) ?> <?= number_format($pedido->getTotal(), 2) ?></div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
