<?php
include __DIR__ . '/includes/admin_header.php';

$datos   = $adminCtrl->banners();
$banners = $datos['banners'];
$mensaje = $datos['mensaje'];
$error   = $datos['error'];
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Gestor de Banners y Slider Principal</h3>
    <small class="text-secondary">Administra las campañas del carrusel principal y combos promocionales en portada</small>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-4 mb-4">
    <h6 class="fw-bold text-white mb-3">Publicar Nuevo Banner</h6>
    <form method="POST" enctype="multipart/form-data" class="row g-3">
        <?= csrf_campo() ?>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Posición *</label>
            <select name="posicion" class="form-select form-select-dark">
                <option value="slider_principal">Slider Principal (Hero)</option>
                <option value="combo_doble">Combo Destacado</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Etiqueta</label>
            <input type="text" name="etiqueta" class="form-control form-control-dark" placeholder="Ej: CAMPAÑA 2026">
        </div>
        <div class="col-md-6">
            <label class="form-label small text-secondary">Título Principal *</label>
            <input type="text" name="titulo" class="form-control form-control-dark" required placeholder="Ej: NUEVAS TARJETAS RTX SERIE 40">
        </div>
        <div class="col-md-5">
            <label class="form-label small text-secondary">Subtítulo / Detalle</label>
            <input type="text" name="subtitulo" class="form-control form-control-dark" placeholder="Envíos a todo el país con garantía">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-secondary">Precio (Opcional)</label>
            <input type="number" step="0.01" name="precio_destacado" class="form-control form-control-dark">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-secondary">Enlace destino</label>
            <input type="text" name="enlace" class="form-control form-control-dark" value="productos.php">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-secondary">Orden</label>
            <input type="number" name="orden" class="form-control form-control-dark" value="1" min="1">
        </div>
        <div class="col-md-6">
            <label class="form-label small text-secondary">Imagen (JPG / PNG / WEBP)</label>
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" class="form-control form-control-dark">
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <button type="submit" class="btn btn-acero px-4"><i class="bi bi-plus-circle me-1"></i>Publicar Banner</button>
        </div>
    </form>
</div>

<div class="card-dark p-3">
    <div class="table-responsive">
        <table class="table table-dark-custom table-hover align-middle mb-0 small">
            <thead>
                <tr class="text-secondary">
                    <th>Imagen</th>
                    <th>Posición</th>
                    <th>Título / Subtítulo</th>
                    <th>Precio</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($banners as $b):
                    $srcImg = str_starts_with($b->getImagen(), 'http') ? $b->getImagen() : '../' . $b->getImagen();
                ?>
                    <tr>
                        <td><img src="<?= esc($srcImg) ?>" width="84" height="50" class="rounded object-fit-cover"></td>
                        <td><span class="badge bg-secondary"><?= esc($b->getPosicion()) ?></span></td>
                        <td>
                            <small class="text-info d-block"><?= esc($b->getEtiqueta()) ?></small>
                            <strong class="text-white d-block"><?= esc($b->getTitulo()) ?></strong>
                            <small class="text-secondary"><?= esc($b->getSubtitulo()) ?></small>
                        </td>
                        <td><?= $b->getPrecioDestacado() !== null ? esc($moneda) . ' ' . number_format($b->getPrecioDestacado(), 2) : '—' ?></td>
                        <td>
                            <span class="badge <?= $b->estaActivo() ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $b->estaActivo() ? 'Activo' : 'Oculto' ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <form method="POST">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="alternar_id" value="<?= (int)$b->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-info" title="Mostrar / Ocultar"><i class="bi bi-eye"></i></button>
                                </form>
                                <form method="POST">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="eliminar_id" value="<?= (int)$b->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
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
