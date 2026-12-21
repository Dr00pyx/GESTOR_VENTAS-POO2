<?php
include __DIR__ . '/includes/admin_header.php';

$datos   = $adminCtrl->combos();
$combos  = $datos['combos'];
$mensaje = $datos['mensaje'];
$error   = $datos['error'];
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Nuevos Combos PC</h3>
    <small class="text-secondary">Sube la imagen del combo y detalla todos los componentes incluidos</small>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-4 mb-4">
    <form method="POST" enctype="multipart/form-data" class="row g-3">
        <?= csrf_campo() ?>
        <div class="col-md-5">
            <label class="form-label small text-secondary">Título del Combo *</label>
            <input type="text" name="titulo" class="form-control form-control-dark" required placeholder="Ej: PC GAMER RYZEN 5 + RTX 4060">
        </div>
        <div class="col-md-4">
            <label class="form-label small text-secondary">Etiqueta Superior *</label>
            <input type="text" name="etiqueta" class="form-control form-control-dark" required placeholder="Ej: COMBO GAMER 2026">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Precio Combo (<?= esc($moneda) ?>) *</label>
            <input type="number" step="0.01" name="precio_destacado" class="form-control form-control-dark" required>
        </div>
        <div class="col-md-7">
            <label class="form-label small text-secondary">Componentes que trae (Descripción) *</label>
            <textarea name="subtitulo" rows="2" class="form-control form-control-dark" required placeholder="Ej: Ryzen 5 5600GT + Placa A520M + 16GB RAM + SSD 500GB + Case RGB 600W"></textarea>
        </div>
        <div class="col-md-5">
            <label class="form-label small text-secondary">Imagen del Combo</label>
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" class="form-control form-control-dark">
        </div>
        <input type="hidden" name="enlace" value="productos.php?categoria=12">
        <div class="col-12">
            <button type="submit" class="btn btn-acero px-4"><i class="bi bi-plus-lg me-1"></i>Crear Combo</button>
        </div>
    </form>
</div>

<div class="row g-3">
    <?php foreach ($combos as $cb):
        $srcImg = str_starts_with($cb->getImagen(), 'http') ? $cb->getImagen() : '../' . $cb->getImagen();
    ?>
        <div class="col-md-6">
            <div class="card-dark p-3 d-flex gap-3 align-items-center">
                <img src="<?= esc($srcImg) ?>" width="110" height="90" class="rounded object-fit-cover">
                <div class="flex-grow-1">
                    <small class="text-secondary d-block"><?= esc($cb->getEtiqueta()) ?></small>
                    <strong class="text-white d-block"><?= esc($cb->getTitulo()) ?></strong>
                    <small class="text-secondary d-block mb-1"><?= esc($cb->getSubtitulo()) ?></small>
                    <strong class="text-light"><?= esc($moneda) ?> <?= number_format((float)($cb->getPrecioDestacado() ?? 0), 2) ?></strong>
                </div>
                <form method="POST">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="eliminar_id" value="<?= (int)$cb->getId() ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
