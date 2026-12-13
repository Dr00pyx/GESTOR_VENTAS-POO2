<?php
include __DIR__ . '/includes/admin_header.php';

$mensaje = '';
// Subir / actualizar imagen de un producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id'], $_FILES['foto'])) {
    $idProd = (int)$_POST['producto_id'];
    if ($_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $nombreArchivo = 'prod_' . $idProd . '_' . time() . '.' . $ext;
            $destino = __DIR__ . '/../public/img/' . $nombreArchivo;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                $rutaBD = 'public/img/' . $nombreArchivo;
                $pdo->prepare("UPDATE productos SET imagen = ? WHERE id = ?")->execute([$rutaBD, $idProd]);
                $mensaje = "Imagen actualizada correctamente.";
            }
        }
    }
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY orden ASC")->fetchAll();
$catActiva = (int)($_GET['cat'] ?? ($categorias[0]['id'] ?? 1));

$stmt = $pdo->prepare("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.categoria_id = ? ORDER BY p.nombre ASC");
$stmt->execute([$catActiva]);
$productos = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-semibold text-white mb-0">Catálogo Maestro de Productos</h3>
        <small class="text-secondary">Todos los componentes registrados en la base de datos (incluye stock en 0)</small>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-secondary py-2 small"><?= esc($mensaje) ?></div>
<?php endif; ?>

<!-- Pestañas de Categorías -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($categorias as $c): ?>
        <a href="productos.php?cat=<?= $c['id'] ?>" class="btn btn-sm <?= $catActiva === (int)$c['id'] ? 'btn-acero' : 'btn-outline-secondary text-light' ?>">
            <?= esc($c['nombre']) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card-dark p-3">
    <div class="table-responsive">
        <table class="table table-dark-custom table-hover align-middle mb-0 small">
            <thead>
                <tr class="text-secondary">
                    <th>Foto</th>
                    <th>Código Barras</th>
                    <th>Producto / Detalles</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Cambiar Foto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): 
                    $srcImg = str_starts_with($p['imagen'], 'http') ? $p['imagen'] : '../' . $p['imagen'];
                ?>
                    <tr>
                        <td><img src="<?= esc($srcImg) ?>" width="50" height="50" class="rounded object-fit-cover border border-secondary"></td>
                        <td class="font-monospace text-secondary"><?= esc($p['codigo_barras']) ?></td>
                        <td>
                            <strong class="text-white d-block"><?= esc($p['nombre']) ?></strong>
                            <span class="text-secondary"><?= esc($p['marca']) ?> • <?= esc($p['color']) ?> • <?= esc($p['ventiladores']) ?></span>
                            <?php if ($p['es_nuevo']): ?><span class="badge bg-secondary ms-1">NUEVO</span><?php endif; ?>
                        </td>
                        <td><?= $moneda ?> <?= number_format($p['precio'], 2) ?></td>
                        <td>
                            <span class="badge <?= $p['stock'] > 0 ? 'bg-success bg-opacity-75' : 'bg-secondary bg-opacity-50' ?>">
                                <?= $p['stock'] ?> uds.
                            </span>
                        </td>
                        <td style="width: 240px;">
                            <form method="POST" enctype="multipart/form-data" class="d-flex gap-1">
                                <input type="hidden" name="producto_id" value="<?= $p['id'] ?>">
                                <input type="file" name="foto" accept="image/*" class="form-control form-control-sm form-control-dark" required>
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