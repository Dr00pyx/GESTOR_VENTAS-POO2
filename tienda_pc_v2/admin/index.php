<?php
include __DIR__ . '/includes/admin_header.php';

$totalRegistrados = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$enAlmacen        = $pdo->query("SELECT COUNT(*) FROM productos WHERE stock > 0")->fetchColumn();
$enOferta         = $pdo->query("SELECT COUNT(*) FROM productos WHERE precio_oferta IS NOT NULL")->fetchColumn();
$totalNuevos      = $pdo->query("SELECT COUNT(*) FROM productos WHERE es_nuevo = 1")->fetchColumn();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-white mb-0">Resumen General</h2>
        <small class="text-secondary">Control total de inventario, imágenes, ofertas y combos</small>
    </div>
    <span class="badge bg-primary px-3 py-2">Base de Datos: tienda_pc_v2_db</span>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card-dark p-4">
            <small class="text-secondary text-uppercase">Productos Registrados</small>
            <h2 class="fw-bold text-info mt-1 mb-0"><?= $totalRegistrados ?></h2>
            <small class="text-muted">Incluye stock en 0</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-dark p-4">
            <small class="text-secondary text-uppercase">Disponibles en Almacén</small>
            <h2 class="fw-bold text-success mt-1 mb-0"><?= $enAlmacen ?></h2>
            <small class="text-muted">Con stock mayor a 0</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-dark p-4">
            <small class="text-secondary text-uppercase">En Oferta Activa</small>
            <h2 class="fw-bold text-danger mt-1 mb-0"><?= $enOferta ?></h2>
            <small class="text-muted">Con descuento aplicado</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-dark p-4">
            <small class="text-secondary text-uppercase">Etiqueta "Nuevo"</small>
            <h2 class="fw-bold text-primary mt-1 mb-0"><?= $totalNuevos ?></h2>
            <small class="text-muted">Recién lanzados</small>
        </div>
    </div>
</div>

<div class="card-dark p-4">
    <h5 class="fw-bold text-white mb-3">Accesos Rápidos</h5>
    <div class="d-flex flex-wrap gap-2">
        <a href="productos.php" class="btn btn-outline-info">Ver los 120 Productos y subir fotos</a>
        <a href="stock.php" class="btn btn-outline-warning">Sumar / Quitar Stock (+ / -)</a>
        <a href="ofertas.php" class="btn btn-outline-danger">Activar Ofertas por %</a>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>