<?php
include __DIR__ . '/includes/admin_header.php';

$datos = $adminCtrl->registrar();
$esNuevo    = $datos['esNuevo'];
$categorias = $datos['categorias'];
$marcas     = $datos['marcas'];
$mensaje    = $datos['mensaje'];
$error      = $datos['error'];
$tituloPagina = $esNuevo ? 'Registrar Nuevo Producto (Etiqueta NUEVO)' : 'Registrar Producto en Catálogo';
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0"><?= esc($tituloPagina) ?></h3>
    <small class="text-secondary">Completa las características físicas y sube una foto de referencia</small>
</div>

<?php if ($mensaje !== null): ?><div class="alert alert-success py-2 small"><?= esc($mensaje) ?></div><?php endif; ?>
<?php if ($error !== null): ?><div class="alert alert-danger py-2 small"><?= esc($error) ?></div><?php endif; ?>

<div class="card-dark p-4">
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_campo() ?>
        <input type="hidden" name="es_nuevo" value="<?= $esNuevo ? 1 : 0 ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-secondary">Categoría *</label>
                <select name="categoria_id" class="form-select form-select-dark" required>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c->getId() ?>"><?= esc($c->getNombre()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary">Marca *</label>
                <select name="marca_id" class="form-select form-select-dark" required>
                    <?php foreach ($marcas as $m): ?>
                        <option value="<?= (int)$m->getId() ?>"><?= esc($m->getNombre()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-secondary">Código de Barras (Único)</label>
                <input type="text" name="codigo_barras" class="form-control form-control-dark" placeholder="Ej: 7750900000099">
            </div>

            <div class="col-md-6">
                <label class="form-label small text-secondary">Nombre Comercial *</label>
                <input type="text" name="nombre" class="form-control form-control-dark" required placeholder="Ej: ASUS Dual RTX 4060 OC 8GB">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-secondary">Modelo</label>
                <input type="text" name="modelo" class="form-control form-control-dark" placeholder="Ej: RTX 4060">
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
            <div class="col-md-2">
                <label class="form-label small text-secondary">Precio (<?= esc($moneda) ?>) *</label>
                <input type="number" step="0.01" min="0.01" name="precio" class="form-control form-control-dark" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary">Stock Inicial</label>
                <input type="number" name="stock" class="form-control form-control-dark" value="0" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-secondary">Stock Mínimo</label>
                <input type="number" name="stock_minimo" class="form-control form-control-dark" value="5" min="1">
            </div>

            <div class="col-md-6">
                <label class="form-label small text-secondary">Foto de Referencia (JPG / PNG / WEBP)</label>
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-dark">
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
