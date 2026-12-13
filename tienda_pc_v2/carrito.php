<?php
require_once __DIR__ . '/config/db.php';
$pdo = DB::conectar();

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';
$idProd = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

// 1. Agregar producto (AJAX o normal)
if ($accion === 'agregar' && $idProd > 0) {
    $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id = ? AND activo = 1");
    $stmt->execute([$idProd]);
    $prod = $stmt->fetch();

    if ($prod && $prod['stock'] > 0) {
        $actual = $_SESSION['carrito'][$idProd] ?? 0;
        if ($actual < $prod['stock']) {
            $_SESSION['carrito'][$idProd] = $actual + 1;
        }
        if (isset($_GET['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'total_items' => array_sum($_SESSION['carrito'])]);
            exit;
        }
    } elseif (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'mensaje' => 'Producto sin stock disponible.']);
        exit;
    }
    header('Location: carrito.php');
    exit;
}

// 2. Actualizar cantidad o eliminar
if ($accion === 'actualizar' && $idProd > 0) {
    $qty = (int)($_GET['qty'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['carrito'][$idProd]);
    } else {
        $_SESSION['carrito'][$idProd] = $qty;
    }
    header('Location: carrito.php');
    exit;
}

// 3. Vaciar carrito
if ($accion === 'vaciar') {
    $_SESSION['carrito'] = [];
    unset($_SESSION['cupon']);
    header('Location: carrito.php');
    exit;
}

// 4. Aplicar cupón (CYBER10)
if ($accion === 'aplicar_cupon') {
    $codigo = strtoupper(trim($_POST['codigo_cupon'] ?? ''));
    $stmt = $pdo->prepare("SELECT * FROM promociones WHERE codigo_cupon = ? AND activo = 1 AND CURDATE() BETWEEN fecha_inicio AND fecha_fin");
    $stmt->execute([$codigo]);
    $promo = $stmt->fetch();
    if ($promo) {
        $_SESSION['cupon'] = $promo;
        $mensajeCupon = ['tipo' => 'success', 'texto' => "Cupón {$promo['codigo_cupon']} aplicado ({$promo['porcentaje_descuento']}% de descuento)."];
    } else {
        unset($_SESSION['cupon']);
        $mensajeCupon = ['tipo' => 'danger', 'texto' => 'Cupón inválido o expirado. Prueba con CYBER10.'];
    }
}

// Obtener ítems del carrito
$itemsCarrito = [];
$subtotalGeneral = 0;

if (!empty($_SESSION['carrito'])) {
    $ids = array_keys($_SESSION['carrito']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $p) {
        $cant = $_SESSION['carrito'][$p['id']];
        $precioUnit = !empty($p['precio_oferta']) ? (float)$p['precio_oferta'] : (float)$p['precio'];
        $sub = $precioUnit * $cant;
        $subtotalGeneral += $sub;

        $itemsCarrito[] = [
            'producto'    => $p,
            'cantidad'    => $cant,
            'precio_unit' => $precioUnit,
            'subtotal'    => $sub
        ];
    }
}

$descuentoMonto = 0;
if (!empty($_SESSION['cupon']) && $subtotalGeneral > 0) {
    $descuentoMonto = round($subtotalGeneral * ($_SESSION['cupon']['porcentaje_descuento'] / 100), 2);
}
$totalFinal = max(0, $subtotalGeneral - $descuentoMonto);

// 5. Procesar Pedido en HeidiSQL
$pedidoExitoso = null;
if ($accion === 'procesar_pedido' && !empty($itemsCarrito)) {
    $nombre    = trim($_POST['cliente_nombre'] ?? '');
    $documento = trim($_POST['cliente_documento'] ?? '');
    $telefono  = trim($_POST['cliente_telefono'] ?? '');
    $entrega   = $_POST['tipo_entrega'] ?? 'recojo_tienda';
    $direccion = trim($_POST['direccion_envio'] ?? 'Recojo en tienda');
    $metodoId  = (int)($_POST['metodo_pago_id'] ?? 1);
    $codOp     = trim($_POST['codigo_operacion'] ?? '');

    if ($nombre !== '' && $telefono !== '') {
        try {
            $pdo->beginTransaction();
            $codigoPedido = 'PED-' . date('Y') . '-' . str_pad((string)rand(1000, 9999), 4, '0', STR_PAD_LEFT);

            $stmtPed = $pdo->prepare("INSERT INTO pedidos (codigo_pedido, cliente_nombre, cliente_documento, cliente_telefono, tipo_entrega, direccion_envio, subtotal, descuento, total, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')");
            $stmtPed->execute([$codigoPedido, $nombre, $documento, $telefono, $entrega, $direccion, $subtotalGeneral, $descuentoMonto, $totalFinal]);
            $pedidoId = $pdo->lastInsertId();

            $stmtDet   = $pdo->prepare("INSERT INTO pedido_detalles (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE productos SET stock = GREATEST(0, stock - ?), ventas_totales = ventas_totales + ? WHERE id = ?");
            $stmtKardex = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, observacion) VALUES (?, 'salida_venta', ?, ?, ?, ?)");

            $textoWA = "Hola, acabo de generar el pedido *{$codigoPedido}* en la web:%0A";
            foreach ($itemsCarrito as $item) {
                $pItem = $item['producto'];
                $stockAnt = (int)$pItem['stock'];
                $stockNuevo = max(0, $stockAnt - $item['cantidad']);

                $stmtDet->execute([$pedidoId, $pItem['id'], $item['cantidad'], $item['precio_unit'], $item['subtotal']]);
                $stmtStock->execute([$item['cantidad'], $item['cantidad'], $pItem['id']]);
                $stmtKardex->execute([$pItem['id'], $item['cantidad'], $stockAnt, $stockNuevo, "Venta web {$codigoPedido}"]);

                $textoWA .= "- {$item['cantidad']}x {$pItem['nombre']} (S/ " . number_format($item['subtotal'], 2) . ")%0A";
            }

            $stmtPago = $pdo->prepare("INSERT INTO pagos (pedido_id, metodo_pago_id, monto, codigo_operacion, estado_pago) VALUES (?, ?, ?, ?, 'pendiente')");
            $stmtPago->execute([$pedidoId, $metodoId, $totalFinal, $codOp ?: 'Por confirmar']);

            $pdo->commit();

            $textoWA .= "*Total:* S/ " . number_format($totalFinal, 2) . "%0A*Cliente:* {$nombre} ({$telefono})";
            $pedidoExitoso = [
                'codigo' => $codigoPedido,
                'total'  => $totalFinal,
                'wa_url' => "https://api.whatsapp.com/send?phone=" . DB::config('whatsapp') . "&text=" . $textoWA
            ];

            $_SESSION['carrito'] = [];
            unset($_SESSION['cupon']);
            $itemsCarrito = [];
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

$metodosPago = $pdo->query("SELECT * FROM metodos_pago WHERE activo = 1")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<main class="container pagina-normal">
    <h2 class="fw-bold mb-4"><i class="bi bi-cart3 me-2" style="color:#ff5e00;"></i>Carrito de Compras</h2>

    <?php if ($pedidoExitoso): ?>
        <div class="card border-success shadow-sm text-center p-5">
            <i class="bi bi-check-circle-fill text-success display-1 mb-3"></i>
            <h3 class="fw-bold">¡Pedido Registrado!</h3>
            <p class="lead">Código de orden: <span class="badge bg-dark fs-5"><?= esc($pedidoExitoso['codigo']) ?></span></p>
            <p class="text-muted">Total: <strong><?= $moneda ?> <?= number_format($pedidoExitoso['total'], 2) ?></strong></p>
            <div class="mt-3 d-flex justify-content-center gap-3 flex-wrap">
                <a href="<?= $pedidoExitoso['wa_url'] ?>" target="_blank" class="btn btn-success btn-lg">
                    <i class="bi bi-whatsapp me-2"></i>Enviar comprobante por WhatsApp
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
        <?php if (!empty($mensajeCupon)): ?>
            <div class="alert alert-<?= $mensajeCupon['tipo'] ?>"><?= esc($mensajeCupon['texto']) ?></div>
        <?php endif; ?>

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
                                                <img src="<?= esc($p['imagen']) ?>" width="50" height="50" class="rounded object-fit-contain">
                                                <div>
                                                    <strong class="d-block small"><?= esc($p['nombre']) ?></strong>
                                                    <small class="text-muted"><?= $moneda ?> <?= number_format($item['precio_unit'], 2) ?> c/u</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center" style="width:125px;">
                                            <div class="btn-group btn-group-sm">
                                                <a href="carrito.php?accion=actualizar&id=<?= $p['id'] ?>&qty=<?= $item['cantidad'] - 1 ?>" class="btn btn-outline-secondary">-</a>
                                                <span class="btn btn-light disabled fw-bold"><?= $item['cantidad'] ?></span>
                                                <a href="carrito.php?accion=actualizar&id=<?= $p['id'] ?>&qty=<?= $item['cantidad'] + 1 ?>" class="btn btn-outline-secondary">+</a>
                                            </div>
                                        </td>
                                        <td class="text-end fw-bold"><?= $moneda ?> <?= number_format($item['subtotal'], 2) ?></td>
                                        <td class="text-end">
                                            <a href="carrito.php?accion=actualizar&id=<?= $p['id'] ?>&qty=0" class="text-danger"><i class="bi bi-trash"></i></a>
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
                        <input type="hidden" name="accion" value="aplicar_cupon">
                        <div class="col">
                            <input type="text" name="codigo_cupon" class="form-control form-control-sm" placeholder="Código de cupón (Ej: CYBER10)">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-dark btn-sm">Aplicar</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border shadow-sm p-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3">Resumen y Pago</h5>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal:</span>
                        <span><?= $moneda ?> <?= number_format($subtotalGeneral, 2) ?></span>
                    </div>
                    <?php if ($descuentoMonto > 0): ?>
                        <div class="d-flex justify-content-between text-success mb-1">
                            <span>Descuento:</span>
                            <span>- <?= $moneda ?> <?= number_format($descuentoMonto, 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fs-4 fw-bold border-top pt-2 mb-4">
                        <span>Total:</span>
                        <span style="color:#e11d2a;"><?= $moneda ?> <?= number_format($totalFinal, 2) ?></span>
                    </div>

                    <form action="carrito.php" method="POST">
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
                            <label class="form-label small fw-bold">Entrega</label>
                            <select name="tipo_entrega" class="form-select form-select-sm">
                                <option value="recojo_tienda">Recojo en Tienda</option>
                                <option value="envio_domicilio">Envío a Domicilio / Agencia</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Dirección / Agencia</label>
                            <input type="text" name="direccion_envio" class="form-control form-control-sm">
                        </div>

                        <div class="mb-3 bg-light p-3 rounded border">
                            <label class="form-label small fw-bold">Método de Pago *</label>
                            <?php foreach ($metodosPago as $idx => $mp): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="metodo_pago_id" id="mp<?= $mp['id'] ?>" value="<?= $mp['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="mp<?= $mp['id'] ?>">
                                        <strong><?= esc($mp['nombre']) ?></strong> — <span class="text-muted"><?= esc($mp['numero_cuenta']) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                            <div class="mt-2">
                                <label class="form-label small fw-bold">N° de Operación (Opcional)</label>
                                <input type="text" name="codigo_operacion" class="form-control form-control-sm">
                            </div>
                        </div>

                        <button type="submit" class="btn-agregar-azul py-2">Confirmar Compra</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>