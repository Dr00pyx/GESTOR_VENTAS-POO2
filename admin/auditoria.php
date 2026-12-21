<?php
include __DIR__ . '/includes/admin_header.php';

$datos        = $adminCtrl->auditoria();
$kardex       = $datos['kardex'];
$auditoria    = $datos['auditoria'];
$observadores = $datos['observadores'];
$comandos     = $datos['comandos'];
?>

<div class="mb-4">
    <h3 class="fw-semibold text-white mb-0">Kardex, Auditoría y Patrones POO2 en Vivo</h3>
    <small class="text-secondary">Registro generado automáticamente por Observers (<code>KardexInventarioObserver</code>, <code>AuditoriaObserver</code>) y <code>InvocadorComandos</code></small>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card-dark p-3 h-100">
            <h6 class="fw-bold text-info mb-2"><i class="bi bi-broadcast me-2"></i>Observadores Suscritos (Patrón Observer)</h6>
            <ul class="small text-secondary mb-0">
                <?php foreach ($observadores as $obs): ?>
                    <li><code><?= esc($obs) ?></code></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-dark p-3 h-100">
            <h6 class="fw-bold text-warning mb-2"><i class="bi bi-terminal me-2"></i>Últimos Comandos de Sesión (Patrón Command)</h6>
            <?php if (empty($comandos)): ?>
                <p class="small text-secondary mb-0">Aún no se ejecutaron comandos en esta sesión.</p>
            <?php else: ?>
                <ul class="small text-secondary mb-0">
                    <?php foreach (array_slice($comandos, 0, 5) as $cmd): ?>
                        <li>[<?= esc($cmd['hora']) ?>] <strong><?= esc($cmd['comando']) ?></strong> — <?= esc($cmd['descripcion']) ?> (<em><?= esc($cmd['estado']) ?></em>)</li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card-dark p-3 mb-4">
    <h5 class="fw-bold text-white mb-3">Movimientos de Inventario (Kardex)</h5>
    <div class="table-responsive">
        <table class="table table-dark-custom table-sm table-hover align-middle small mb-0">
            <thead>
                <tr class="text-secondary">
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th class="text-center">Cant.</th>
                    <th class="text-center">Ant. → Nuevo</th>
                    <th>Referencia / Observación</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kardex as $m): ?>
                    <tr>
                        <td class="text-secondary"><?= esc($m->getFecha()) ?></td>
                        <td class="text-white"><?= esc($m->getProductoNombre() ?? ('#' . $m->getProductoId())) ?></td>
                        <td><span class="badge <?= esc($m->getTipo()->claseBadge()) ?>"><?= esc($m->getTipo()->etiqueta()) ?></span></td>
                        <td class="text-center fw-bold"><?= $m->getCantidad() ?></td>
                        <td class="text-center font-monospace"><?= $m->getStockAnterior() ?> → <?= $m->getStockNuevo() ?></td>
                        <td class="text-secondary"><?= esc($m->getObservacion()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-dark p-3">
    <h5 class="fw-bold text-white mb-3">Bitácora General de Auditoría</h5>
    <div class="table-responsive">
        <table class="table table-dark-custom table-sm table-hover align-middle small mb-0">
            <thead>
                <tr class="text-secondary">
                    <th>Fecha</th>
                    <th>Usuario</th>
                    <th>Entidad</th>
                    <th>Acción</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($auditoria as $a): ?>
                    <tr>
                        <td class="text-secondary"><?= esc($a->getFecha()) ?></td>
                        <td><?= esc($a->getUsuarioNombre() ?? 'Web / Público') ?></td>
                        <td><span class="badge bg-secondary"><?= esc($a->getEntidad()) ?></span></td>
                        <td class="font-monospace text-info"><?= esc($a->getAccion()) ?></td>
                        <td class="text-light"><?= esc($a->getDetalle()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
