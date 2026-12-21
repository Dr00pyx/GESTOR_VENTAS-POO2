<?php
include __DIR__ . '/includes/admin_header.php';

$resumen = $adminCtrl->dashboard();
$statsProd = $resumen['productos'];
$statsPed  = $resumen['pedidos'];
$stockBajo = $resumen['stock_bajo'];
$auditoria = $resumen['auditoria'];
$observadores = $resumen['observadores'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold text-white mb-0">Resumen General</h2>
        <small class="text-secondary">Arquitectura POO2 • Patrones Observer, Strategy, Command, Builder, Factory & Facade</small>
    </div>
    <span class="badge bg-primary px-3 py-2">BD: <?= esc(\App\Core\EnvLoader::obtener('DB_NAME', 'tienda_pc_db')) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card-dark p-3">
            <small class="text-secondary text-uppercase">Productos Registrados</small>
            <h2 class="fw-bold text-info mt-1 mb-0"><?= $statsProd['total_registrados'] ?></h2>
            <small class="text-secondary">En almacén: <?= $statsProd['en_almacen'] ?> • Ofertas: <?= $statsProd['en_oferta'] ?></small>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-dark p-3">
            <small class="text-secondary text-uppercase">Pedidos Registrados</small>
            <h2 class="fw-bold text-success mt-1 mb-0"><?= $statsPed['total_pedidos'] ?></h2>
            <small class="text-secondary">Pendientes por atender: <?= $statsPed['pendientes'] ?></small>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-dark p-3">
            <small class="text-secondary text-uppercase">Ingresos Totales</small>
            <h2 class="fw-bold text-warning mt-1 mb-0"><?= esc($moneda) ?> <?= number_format($statsPed['ingresos_totales'], 2) ?></h2>
            <small class="text-secondary">Órdenes válidas acumuladas</small>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card-dark p-3">
            <small class="text-secondary text-uppercase">Alertas Stock Bajo</small>
            <h2 class="fw-bold <?= $statsProd['stock_bajo'] > 0 ? 'text-danger' : 'text-success' ?> mt-1 mb-0"><?= $statsProd['stock_bajo'] ?></h2>
            <small class="text-secondary">Etiqueta "Nuevo": <?= $statsProd['total_nuevos'] ?></small>
        </div>
    </div>
</div>

<div class="card-dark p-4 mb-4">
    <h5 class="fw-bold text-white mb-3">Accesos Rápidos</h5>
    <div class="d-flex flex-wrap gap-2">
        <a href="productos.php" class="btn btn-outline-info btn-sm">Ver los <?= $statsProd['total_registrados'] ?> Productos y Fotos</a>
        <a href="pedidos.php" class="btn btn-outline-success btn-sm">Gestionar Pedidos y Verificar Pagos</a>
        <a href="stock.php" class="btn btn-outline-warning btn-sm">Control de Stock (+ / - / Deshacer)</a>
        <a href="ofertas.php" class="btn btn-outline-danger btn-sm">Activar Ofertas por %</a>
        <a href="auditoria.php" class="btn btn-outline-light btn-sm">Ver Kardex y Auditoría (Observer)</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card-dark p-3 h-100">
            <h6 class="fw-bold text-white mb-3"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Componentes con Stock Mínimo / Bajo</h6>
            <?php if (empty($stockBajo)): ?>
                <p class="text-secondary small mb-0">Todo el inventario se encuentra sobre el stock mínimo.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-dark-custom table-sm align-middle small mb-0">
                        <thead><tr class="text-secondary"><th>SKU</th><th>Componente</th><th class="text-end">Stock</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($stockBajo, 0, 6) as $sb): ?>
                                <tr>
                                    <td class="font-monospace text-secondary"><?= esc($sb->getSku()) ?></td>
                                    <td><?= esc($sb->getNombre()) ?></td>
                                    <td class="text-end"><span class="badge bg-danger"><?= $sb->getStock() ?> / <?= $sb->getStockMinimo() ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-dark p-3 h-100">
            <h6 class="fw-bold text-white mb-3"><i class="bi bi-broadcast text-info me-2"></i>Observadores Activos y Última Auditoría</h6>
            <div class="d-flex flex-wrap gap-1 mb-3">
                <?php foreach ($observadores as $obs):
                    $partes = explode('\\', $obs);
                    $corto = end($partes);
                ?>
                    <span class="badge bg-secondary bg-opacity-50"><?= esc((string)$corto) ?></span>
                <?php endforeach; ?>
            </div>
            <ul class="list-unstyled small mb-0">
                <?php foreach ($auditoria as $au): ?>
                    <li class="border-bottom border-secondary border-opacity-25 py-1">
                        <span class="badge bg-dark border border-secondary me-1"><?= esc($au->getAccion()) ?></span>
                        <span class="text-light"><?= esc($au->getDetalle()) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
