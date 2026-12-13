<?php
include __DIR__ . '/includes/admin_header.php';

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProd = (int)($_POST['producto_id'] ?? 0);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'play' && $idProd > 0) {
        $porcentaje = max(1, min(90, (int)($_POST['porcentaje'] ?? 10)));
        $stmt = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
        $stmt->execute([$idProd]);
        $precioBase = (float)$stmt->fetchColumn();

        if ($precioBase > 0) {
            $precioOferta = round($precioBase * (1 - ($porcentaje / 100)), 2);
            $pdo->prepare("UPDATE productos SET precio_oferta = ? WHERE id = ?")->execute([$precioOferta, $idProd]);
            $mensaje = "Oferta del {$porcentaje}% activada ({$moneda} " . number_format($precioOferta, 2) . ").";
        }
    } elseif ($accion === 'stop' && $idProd > 0) {
        $pdo->prepare("UPDATE productos SET precio_oferta = NULL WHERE id = ?")->execute([$idProd]);
        $mensaje = "Oferta detenida. El producto volvió a su precio normal.";
    }
}

// Acceso directo al almacén (stock > 0)
$productos = $pdo->query("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.stock > 0 ORDER BY p.nombre ASC")->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Gestor de Ofertas (Almacén)</h3>
    <small class="text-secondary">Ingresa el porcentaje de descuento y presiona Play (▶) para activar la oferta</small>
</div>

<?php if ($mensaje): ?><div class="alert alert-secondary py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>

<div class="card-dark p-3">
    <?php if (empty($productos)): ?>
        <div class="text-center py-5 text-secondary">
            No hay productos con stock en el almacén. Agrega unidades primero en <strong>Quitar Productos</strong>.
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
                                <strong class="text-white d-block"><?= esc($p['nombre']) ?></strong>
                                <small class="text-secondary"><?= esc($p['marca']) ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?= $p['stock'] ?></span></td>
                            <td><?= $moneda ?> <?= number_format($p['precio'], 2) ?></td>
                            <td>
                                <?php if ($p['precio_oferta']): ?>
                                    <span class="badge bg-success bg-opacity-75 fs-6"><?= $moneda ?> <?= number_format($p['precio_oferta'], 2) ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">Sin oferta</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    <form method="POST" class="d-flex gap-1">
                                        <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="accion" value="play">
                                        <input type="number" name="porcentaje" min="1" max="90" value="10" class="form-control form-control-sm form-control-dark" style="width:70px;" title="% Descuento">
                                        <button type="submit" class="btn btn-sm btn-acero" title="Activar Oferta (Play)"><i class="bi bi-play-fill"></i></button>
                                    </form>
                                    <?php if ($p['precio_oferta']): ?>
                                        <form method="POST">
                                            <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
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