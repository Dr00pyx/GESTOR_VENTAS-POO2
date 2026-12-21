<?php
require_once __DIR__ . '/config/db.php';

$datos = contenedor()->carritoController()->manejar();
$resumen       = $datos['resumen'];
$itemsCarrito  = $resumen['items'];
$metodosPago   = $datos['metodosPago'];
$mensajeAlerta = $datos['mensajeAlerta'];
$pedidoExitoso = $datos['pedidoExitoso'];
$flashes       = $datos['flashes'];
$moneda        = $datos['moneda'];

include __DIR__ . '/includes/header.php';
?>

<main class="container pagina-normal">
    <h2 class="fw-bold mb-4"><i class="bi bi-cart3 me-2" style="color:#ff5e00;"></i>Carrito de Compras</h2>

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= esc($f['tipo']) ?>"><?= esc($f['mensaje']) ?></div>
    <?php endforeach; ?>

    <?php if ($mensajeAlerta !== null): ?>
        <div class="alert alert-<?= esc($mensajeAlerta['tipo']) ?>"><?= esc($mensajeAlerta['texto']) ?></div>
    <?php endif; ?>

    <?php if ($pedidoExitoso !== null): $ped = $pedidoExitoso['pedido']; ?>
        <div class="card border-success shadow-sm text-center p-5">
            <i class="bi bi-check-circle-fill text-success display-1 mb-3"></i>
            <h3 class="fw-bold">¡Pedido Registrado Exitosamente!</h3>
            <p class="lead">Código de orden: <span class="badge bg-dark fs-5"><?= esc($ped->getCodigoPedido()) ?></span></p>
            <p class="text-muted mb-1">
                Subtotal: <?= esc($moneda) ?> <?= number_format($ped->getSubtotal(), 2) ?>
                <?php if ($ped->getDescuento() > 0): ?> | Descuento: -<?= esc($moneda) ?> <?= number_format($ped->getDescuento(), 2) ?><?php endif; ?>
                <?php if ($ped->getCostoEnvio() > 0): ?> | Envío: <?= esc($moneda) ?> <?= number_format($ped->getCostoEnvio(), 2) ?><?php endif; ?>
            </p>
            <p class="fs-5">Total a pagar: <strong class="text-danger"><?= esc($moneda) ?> <?= number_format($ped->getTotal(), 2) ?></strong></p>

            <div class="mt-3 d-flex justify-content-center gap-3 flex-wrap">
                <a href="<?= esc($pedidoExitoso['wa_url']) ?>" target="_blank" rel="noopener" class="btn btn-success btn-lg">
                    <i class="bi bi-whatsapp me-2"></i>Enviar comprobante por WhatsApp
                </a>
                <a href="seguimiento.php?codigo=<?= urlencode($ped->getCodigoPedido()) ?>" class="btn btn-primary btn-lg">
                    <i class="bi bi-truck me-2"></i>Seguir mi pedido
                </a>
                <a href="productos.php" class="btn btn-outline-dark btn-lg">Seguir comprando</a>
            </div>
        </div>

    <?php elseif (empty($itemsCarrito)): ?>
        <div class="text-center bg-white p-5 rounded border">
            <i class="bi bi-cart-x text-muted display-1"></i>
            <h4 class="mt-3 fw-bold">Tu carrito está vacío</h4>
            <p class="text-muted">Agrega componentes desde el catálogo para continuar.</p>
            <a href="productos.php" class="btn btn-agregar-azul px-4 py-2 d-inline-block w-auto">Explorar Catálogo</a>
        </div>

    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border shadow-sm p-3 mb-3">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Componente</th>
                                    <th class="text-center">Cant.</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($itemsCarrito as $item): $p = $item['producto']; ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= esc($p->getImagen()) ?>" width="50" height="50" class="rounded object-fit-contain">
                                                <div>
                                                    <strong class="d-block small"><?= esc($p->getNombre()) ?></strong>
                                                    <small class="text-muted"><?= esc($moneda) ?> <?= number_format($item['precio_unit'], 2) ?> c/u • Stock: <?= $p->getStock() ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center" style="width:130px;">
                                            <div class="btn-group btn-group-sm">
                                                <a href="carrito.php?accion=actualizar&id=<?= (int)$p->getId() ?>&qty=<?= $item['cantidad'] - 1 ?>" class="btn btn-outline-secondary">-</a>
                                                <span class="btn btn-light disabled fw-bold"><?= $item['cantidad'] ?></span>
                                                <a href="carrito.php?accion=actualizar&id=<?= (int)$p->getId() ?>&qty=<?= $item['cantidad'] + 1 ?>" class="btn btn-outline-secondary">+</a>
                                            </div>
                                        </td>
                                        <td class="text-end fw-bold"><?= esc($moneda) ?> <?= number_format($item['subtotal'], 2) ?></td>
                                        <td class="text-end">
                                            <a href="carrito.php?accion=actualizar&id=<?= (int)$p->getId() ?>&qty=0" class="text-danger" title="Quitar"><i class="bi bi-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between pt-2">
                        <a href="productos.php" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left me-1"></i>Seguir agregando</a>
                        <a href="carrito.php?accion=vaciar" class="btn btn-outline-danger btn-sm">Vaciar carrito</a>
                    </div>
                </div>

                <div class="card border shadow-sm p-3">
                    <form action="carrito.php" method="POST" class="row g-2 align-items-center">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="accion" value="aplicar_cupon">
                        <div class="col">
                            <input type="text" name="codigo_cupon" class="form-control form-control-sm"
                                   value="<?= esc($resumen['cupon']?->getCodigoCupon() ?? '') ?>"
                                   placeholder="Código de cupón (Ej: CYBER10, SETUP15, RYZEN8)">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark btn-sm">Aplicar Cupón</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border shadow-sm p-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3">Resumen y Pago</h5>

                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal (<?= $resumen['total_unidades'] ?> uds.):</span>
                        <span><?= esc($moneda) ?> <?= number_format($resumen['subtotal'], 2) ?></span>
                    </div>

                    <?php if ($resumen['descuento'] > 0): ?>
                        <div class="d-flex justify-content-between text-success mb-1 small">
                            <span><?= esc($resumen['estrategia_descuento']) ?>:</span>
                            <span>- <?= esc($moneda) ?> <?= number_format($resumen['descuento'], 2) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between text-muted mb-1 small">
                        <span>Envío domicilio (gratis desde <?= esc($moneda) ?> <?= number_format($resumen['envio_gratis_desde'], 0) ?>):</span>
                        <span id="costoEnvioTexto"><?= esc($moneda) ?> 0.00</span>
                    </div>

                    <div class="d-flex justify-content-between fs-4 fw-bold border-top pt-2 mb-4">
                        <span>Total:</span>
                        <span id="totalDinamico"
                              data-recojo="<?= number_format($resumen['total_recojo'], 2, '.', '') ?>"
                              data-domicilio="<?= number_format($resumen['total_domicilio'], 2, '.', '') ?>"
                              data-envio="<?= number_format($resumen['envio_estimado_domicilio'], 2, '.', '') ?>"
                              data-moneda="<?= esc($moneda) ?>"
                              style="color:#e11d2a;">
                            <?= esc($moneda) ?> <?= number_format($resumen['total_recojo'], 2) ?>
                        </span>
                    </div>

                    <form action="carrito.php" method="POST">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="accion" value="procesar_pedido">

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Nombre Completo *</label>
                            <input type="text" name="cliente_nombre" class="form-control form-control-sm" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold">DNI / RUC</label>
                                <input type="text" name="cliente_documento" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">WhatsApp / Celular *</label>
                                <input type="text" name="cliente_telefono" class="form-control form-control-sm" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Correo (Opcional)</label>
                            <input type="email" name="cliente_correo" class="form-control form-control-sm" placeholder="cliente@correo.com">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Modalidad de Entrega</label>
                            <select name="tipo_entrega" id="selectEntrega" class="form-select form-select-sm">
                                <option value="recojo_tienda">Recojo en Tienda (Gratis)</option>
                                <option value="envio_domicilio">
                                    Envío a Domicilio / Agencia (+<?= esc($moneda) ?> <?= number_format($resumen['envio_estimado_domicilio'], 2) ?>)
                                </option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Dirección / Agencia de Envío</label>
                            <input type="text" name="direccion_envio" id="inputDireccion" class="form-control form-control-sm" placeholder="Requerido si eliges Envío a Domicilio">
                        </div>

                        <div class="mb-3 bg-light p-3 rounded border">
                            <label class="form-label small fw-bold">Método de Pago *</label>
                            <?php foreach ($metodosPago as $idx => $mp): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="metodo_pago_id" id="mp<?= (int)$mp->getId() ?>" value="<?= (int)$mp->getId() ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="mp<?= (int)$mp->getId() ?>">
                                        <strong><?= esc($mp->getNombre()) ?></strong> — <span class="text-muted"><?= esc($mp->getNumeroCuenta()) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                            <div class="mt-2">
                                <label class="form-label small fw-bold">N° de Operación (Opcional)</label>
                                <input type="text" name="codigo_operacion" class="form-control form-control-sm" placeholder="Ej: YAPE-123456">
                            </div>
                        </div>

                        <button type="submit" class="btn-agregar-azul py-2">Confirmar Compra</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
