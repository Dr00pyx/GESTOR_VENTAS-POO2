<?php
include __DIR__ . '/includes/admin_header.php';

$datos = $adminCtrl->pedidos();
$pedidos      = $datos['pedidos'];
$filtroEstado = $datos['filtroEstado'];
$mensaje      = $datos['mensaje'];
$error        = $datos['error'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="fw-semibold text-white mb-0">Gestión de Pedidos y Verificación de Pagos</h3>
        <small class="text-secondary">Máquina de estados validada (al cancelar un pedido, devuelve el stock automáticamente al Kardex)</small>
    </div>

    <form method="GET" class="d-flex gap-2">
        <select name="estado" class="form-select form-select-sm form-select-dark" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            <?php foreach (\App\Enums\EstadoPedido::cases() as $est): ?>
                <option value="<?= esc($est->value) ?>" <?= $filtroEstado === $est->value ? 'selected' : '' ?>>
                    <?= esc($est->etiqueta()) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<?php if (empty($pedidos)): ?>
    <div class="card-dark p-5 text-center text-secondary">No hay pedidos con el filtro seleccionado.</div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($pedidos as $ped): $pago = $ped->getPago(); ?>
            <div class="card-dark p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom border-secondary border-opacity-25 pb-2 mb-3">
                    <div>
                        <span class="font-monospace fw-bold text-info fs-6"><?= esc($ped->getCodigoPedido()) ?></span>
                        <span class="badge <?= esc($ped->getEstado()->claseBadge()) ?> ms-2"><?= esc($ped->getEstado()->etiqueta()) ?></span>
                        <small class="text-secondary ms-2"><?= esc($ped->getCreadoEn()) ?></small>
                    </div>
                    <div class="fs-5 fw-bold text-warning">
                        <?= esc($moneda) ?> <?= number_format($ped->getTotal(), 2) ?>
                    </div>
                </div>

                <div class="row g-3 small">
                    <div class="col-lg-5">
                        <div><strong>Cliente:</strong> <?= esc($ped->getClienteNombre()) ?> (<?= esc($ped->getClienteDocumento() ?? 'S/D') ?>)</div>
                        <div><strong>Teléfono:</strong> <?= esc($ped->getClienteTelefono()) ?></div>
                        <div><strong>Entrega:</strong> <?= esc($ped->getTipoEntrega()->etiqueta()) ?> — <?= esc($ped->getDireccionEnvio()) ?></div>
                        <div class="mt-2">
                            <strong>Componentes:</strong>
                            <ul class="mb-0 ps-3 text-secondary">
                                <?php foreach ($ped->getDetalles() as $det): ?>
                                    <li><?= $det->getCantidad() ?>x <?= esc($det->getProductoNombre()) ?> (<?= esc($moneda) ?> <?= number_format($det->getSubtotal(), 2) ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <?php if ($pago !== null): ?>
                            <div class="p-2 rounded" style="background:#0b1220; border:1px solid #1f2937;">
                                <div><strong>Método:</strong> <?= esc($pago->getMetodoNombre()) ?></div>
                                <div><strong>Operación:</strong> <code><?= esc($pago->getCodigoOperacion() ?? '—') ?></code></div>
                                <div class="mb-2">
                                    <strong>Estado Pago:</strong>
                                    <span class="badge <?= esc($pago->getEstadoPago()->claseBadge()) ?>"><?= esc($pago->getEstadoPago()->etiqueta()) ?></span>
                                </div>
                                <?php if ($pago->getEstadoPago() === \App\Enums\EstadoPago::Pendiente): ?>
                                    <div class="d-flex gap-2">
                                        <form method="POST">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="accion" value="verificar_pago">
                                            <input type="hidden" name="pago_id" value="<?= (int)$pago->getId() ?>">
                                            <input type="hidden" name="decision" value="aprobar">
                                            <button type="submit" class="btn btn-sm btn-success">Verificar Pago</button>
                                        </form>
                                        <form method="POST">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="accion" value="verificar_pago">
                                            <input type="hidden" name="pago_id" value="<?= (int)$pago->getId() ?>">
                                            <input type="hidden" name="decision" value="rechazar">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Rechazar</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-lg-3">
                        <form method="POST" class="d-flex flex-column gap-2">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="estado_pedido">
                            <input type="hidden" name="pedido_id" value="<?= (int)$ped->getId() ?>">
                            <label class="text-secondary mb-0">Actualizar Estado:</label>
                            <select name="estado" class="form-select form-select-sm form-select-dark">
                                <option value="<?= esc($ped->getEstado()->value) ?>" selected><?= esc($ped->getEstado()->etiqueta()) ?> (Actual)</option>
                                <?php foreach ($ped->getEstado()->transicionesPermitidas() as $sig): ?>
                                    <option value="<?= esc($sig->value) ?>"><?= esc($sig->etiqueta()) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-acero" <?= empty($ped->getEstado()->transicionesPermitidas()) ? 'disabled' : '' ?>>
                                Aplicar Cambio
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
