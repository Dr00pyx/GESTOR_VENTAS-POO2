<?php
include __DIR__ . '/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id'], $_POST['delta'])) {
    $idProd = (int)$_POST['producto_id'];
    $delta  = (int)$_POST['delta']; // +1 o -1

    $stmt = $pdo->prepare("SELECT stock FROM productos WHERE id = ?");
    $stmt->execute([$idProd]);
    $stockAnt = (int)$stmt->fetchColumn();
    $stockNuevo = max(0, $stockAnt + $delta);

    if ($stockNuevo !== $stockAnt) {
        $pdo->prepare("UPDATE productos SET stock = ? WHERE id = ?")->execute([$stockNuevo, $idProd]);
        $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, stock_anterior, stock_nuevo, observacion) VALUES (?, ?, 'ajuste_manual', ?, ?, ?, 'Ajuste desde contador admin')")
            ->execute([$idProd, $_SESSION['admin_id'], abs($delta), $stockAnt, $stockNuevo]);
    }
    header("Location: stock.php?cat=" . (int)($_GET['cat'] ?? 1));
    exit;
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY orden ASC")->fetchAll();
$catActiva = (int)($_GET['cat'] ?? ($categorias[0]['id'] ?? 1));

$stmt = $pdo->prepare("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.categoria_id = ? ORDER BY p.stock DESC, p.nombre ASC");
$stmt->execute([$catActiva]);
$productos = $stmt->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Control de Stock (Contadores + / -)</h3>
    <small class="text-secondary">Agrega o quita unidades del almacén con un clic</small>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($categorias as $c): ?>
        <a href="stock.php?cat=<?= $c['id'] ?>" class="btn btn-sm <?= $catActiva === (int)$c['id'] ? 'btn-acero' : 'btn-outline-secondary text-light' ?>">
            <?= esc($c['nombre']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card-dark p-3">
    <div class="table-responsive">
        <table class="table table-dark-custom table-hover align-middle mb-0 small">
            <thead>
                <tr class="text-secondary">
                    <th>Producto</th>
                    <th>Código Barras</th>
                    <th class="text-center" style="width: 190px;">Contador de Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td>
                            <strong class="text-white d-block"><?= esc($p['nombre']) ?></strong>
                            <small class="text-secondary"><?= esc($p['marca']) ?> • <?= esc($p['color']) ?></small>
                        </td>
                        <td class="font-monospace text-secondary"><?= esc($p['codigo_barras']) ?></td>
                        <td class="text-center">
                            <div class="d-inline-flex align-items-center gap-2">
                                <form method="POST">
                                    <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                                    <input type="hidden" name="delta" value="-1">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary text-light px-2" <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>
                                        <i class="bi bi-dash-lg"></i>
                                    </button>
                                </form>

                                <span class="fs-5 fw-bold px-2 <?= $p['stock'] > 0 ? 'text-white' : 'text-secondary' ?>" style="min-width:42px;">
                                    <?= $p['stock'] ?>
                                </span>

                                <form method="POST">
                                    <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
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