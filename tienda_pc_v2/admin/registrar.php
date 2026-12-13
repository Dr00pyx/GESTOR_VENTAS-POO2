<?php
include __DIR__ . '/includes/admin_header.php';

$esNuevo = (($_GET['tipo'] ?? '') === 'nuevo') ? 1 : 0;
$tituloPagina = $esNuevo ? 'Registrar Nuevo Producto (Etiqueta NUEVO)' : 'Registrar Producto en Catálogo';
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catId   = (int)$_POST['categoria_id'];
    $marcaId = (int)$_POST['marca_id'];
    $barcode = trim($_POST['codigo_barras']);
    $sku     = trim($_POST['sku']);
    $nombre  = trim($_POST['nombre']);
    $modelo  = trim($_POST['modelo']);
    $color   = trim($_POST['color']);
    $vent    = trim($_POST['ventiladores']);
    $especs  = trim($_POST['especificaciones']);
    $precio  = (float)$_POST['precio'];
    $stock   = (int)$_POST['stock'];
    $flagNuevo = (int)$_POST['es_nuevo'];

    $rutaImg = 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600';
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $nombreArchivo = 'prod_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../public/img/' . $nombreArchivo)) {
                $rutaImg = 'public/img/' . $nombreArchivo;
            }
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO productos (categoria_id, marca_id, codigo_barras, sku, nombre, modelo, color, ventiladores, especificaciones, precio, stock, es_nuevo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$catId, $marcaId, $barcode, $sku, $nombre, $modelo, $color, $vent, $especs, $precio, $stock, $flagNuevo, $rutaImg]);
        $mensaje = "Componente '{$nombre}' registrado correctamente.";
    } catch (PDOException $e) {
        $error = "Error: El código de barras o SKU ya existe en la base de datos.";
    }
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY orden ASC")->fetchAll();
$marcas     = $pdo->query("SELECT * FROM marcas ORDER BY nombre ASC")->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0"><?= esc($tituloPagina) ?></h3>
    <small class="text-secondary">Completa las características físicas y sube una foto de referencia</small>
</div>

<?php if ($mensaje): ?><div class="alert alert-secondary py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-4">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="es_nuevo" value="<?= $esNuevo ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-secondary">Categoría *</label>
                <select name="categoria_id" class="form-select form-select-dark" required>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= esc($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary">Marca *</label>
                <select name="marca_id" class="form-select form-select-dark" required>
                    <?php foreach ($marcas as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= esc($m['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary">Código de Barras (Único) *</label>
                <input type="text" name="codigo_barras" class="form-control form-control-dark" required placeholder="Ej: 7750900000001">
            </div>

            <div class="col-md-6">
                <label class="form-label small text-secondary">Nombre Comercial *</label>
                <input type="text" name="nombre" class="form-control form-control-dark" required placeholder="Ej: ASUS Dual RTX 4060 OC 8GB">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">Modelo *</label>
                <input type="text" name="modelo" class="form-control form-control-dark" required placeholder="Ej: RTX 4060">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">SKU Interno *</label>
                <input type="text" name="sku" class="form-control form-control-dark" required placeholder="Ej: GPU-ASU-4060-NEW">
            </div>

            <div class="col-md-3">
                <label class="form-label small text-secondary">Color</label>
                <input type="text" name="color" class="form-control form-control-dark" value="Negro">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">Ventiladores / Enfriamiento</label>
                <input type="text" name="ventiladores" class="form-control form-control-dark" placeholder="Ej: 2 Ventiladores">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">Precio Normal (<?= $moneda ?>) *</label>
                <input type="number" step="0.01" name="precio" class="form-control form-control-dark" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">Stock Inicial</label>
                <input type="number" name="stock" class="form-control form-control-dark" value="0" min="0">
            </div>

            <div class="col-md-6">
                <label class="form-label small text-secondary">Foto de Referencia</label>
                <input type="file" name="foto" accept="image/*" class="form-control form-control-dark">
            </div>
            <div class="col-md-6">
                <label class="form-label small text-secondary">Especificaciones Técnicas</label>
                <input type="text" name="especificaciones" class="form-control form-control-dark" placeholder="Ej: 8GB GDDR6, DLSS 3, PCIe 4.0">
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-acero px-4">
                <i class="bi bi-check2-circle me-1"></i>Guardar Componente
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>