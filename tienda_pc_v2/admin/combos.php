<?php
include __DIR__ . '/includes/admin_header.php';

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['eliminar_id'])) {
        $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([(int)$_POST['eliminar_id']]);
        $mensaje = "Combo eliminado.";
    } else {
        $titulo   = trim($_POST['titulo']);
        $etiqueta = trim($_POST['etiqueta']);
        $desc     = trim($_POST['subtitulo']);
        $precio   = (float)$_POST['precio_destacado'];
        $rutaImg  = 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=800';

        if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $nombreArchivo = 'combo_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], __DIR__ . '/../public/img/' . $nombreArchivo)) {
                    $rutaImg = 'public/img/' . $nombreArchivo;
                }
            }
        }

        $stmt = $pdo->prepare("INSERT INTO banners (posicion, etiqueta, titulo, subtitulo, precio_destacado, imagen, enlace, orden, activo) VALUES ('combo_doble', ?, ?, ?, ?, ?, 'productos.php', 1, 1)");
        $stmt->execute([$etiqueta, $titulo, $desc, $precio, $rutaImg]);
        $mensaje = "Nuevo combo publicado correctamente.";
    }
}

$combos = $pdo->query("SELECT * FROM banners WHERE posicion = 'combo_doble' ORDER BY id DESC")->fetchAll();
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Nuevos Combos PC</h3>
    <small class="text-secondary">Sube la imagen del combo y detalla todos los componentes incluidos</small>
</div>

<?php if ($mensaje): ?><div class="alert alert-secondary py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>

<div class="card-dark p-4 mb-4">
    <form method="POST" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-5">
            <label class="form-label small text-secondary">Título del Combo *</label>
            <input type="text" name="titulo" class="form-control form-control-dark" required placeholder="Ej: PC GAMER RYZEN 5 + RTX 4060">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-secondary">Etiqueta Superior *</label>
            <input type="text" name="etiqueta" class="form-control form-control-dark" required placeholder="Ej: COMBO GAMER 2026">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Precio Combo (<?= $moneda ?>) *</label>
            <input type="number" step="0.01" name="precio_destacado" class="form-control form-control-dark" required>
        </div>
        <div class="col-md-7">
            <label class="form-label small text-secondary">Componentes que trae (Descripción) *</label>
            <textarea name="subtitulo" rows="2" class="form-control form-control-dark" required placeholder="Ej: Ryzen 5 5600GT + Placa A520M + 16GB RAM + SSD 500GB + Case RGB 600W"></textarea>
        </div>
        <div class="col-md-5">
            <label class="form-label small text-secondary">Imagen del Combo</label>
            <input type="file" name="imagen" accept="image/*" class="form-control form-control-dark">
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-acero px-4"><i class="bi bi-plus-lg me-1"></i>Crear Combo</button>
        </div>
    </form>
</div>

<div class="row g-3">
    <?php foreach ($combos as $cb): 
        $srcImg = str_starts_with($cb['imagen'], 'http') ? $cb['imagen'] : '../' . $cb['imagen'];
    ?>
        <div class="col-md-6">
            <div class="card-dark p-3 d-flex gap-3 align-items-center">
                <img src="<?= esc($srcImg) ?>" width="110" height="90" class="rounded object-fit-cover">
                <div class="flex-grow-1">
                    <small class="text-secondary d-block"><?= esc($cb['etiqueta']) ?></small>
                    <strong class="text-white d-block"><?= esc($cb['titulo']) ?></strong>
                    <small class="text-secondary d-block mb-1"><?= esc($cb['subtitulo']) ?></small>
                    <strong class="text-light"><?= $moneda ?> <?= number_format((float)$cb['precio_destacado'], 2) ?></strong>
                </div>
                <form method="POST">
                    <input type="hidden" name="eliminar_id" value="<?= $cb['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary text-light" title="Eliminar"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>