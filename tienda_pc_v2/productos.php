<?php
include __DIR__ . '/includes/header.php';

$categoriaId = (int)($_GET['categoria'] ?? 0);
$filtro      = $_GET['filtro'] ?? '';
$busqueda    = trim($_GET['q'] ?? '');
$orden       = $_GET['orden'] ?? 'reciente';

$where  = ["p.activo = 1", "p.stock > 0"];
$params = [];
$titulo = "Catálogo Completo de Componentes";

if ($categoriaId > 0) {
    $where[] = "p.categoria_id = :cat";
    $params[':cat'] = $categoriaId;
    foreach ($categoriasHeader as $c) {
        if ((int)$c['id'] === $categoriaId) $titulo = $c['nombre'];
    }
}

if ($filtro === 'ofertas') {
    $where[] = "p.precio_oferta IS NOT NULL";
    $titulo = "Ofertas Especiales";
} elseif ($filtro === 'nuevo') {
    $where[] = "p.es_nuevo = 1";
    $titulo = "Nuevos Ingresos";
}

if ($busqueda !== '') {
    $where[] = "(p.nombre LIKE :q OR p.modelo LIKE :q OR p.sku LIKE :q OR m.nombre LIKE :q)";
    $params[':q'] = '%' . $busqueda . '%';
    $titulo = 'Búsqueda: "' . $busqueda . '"';
}

$ordenSQL = match ($orden) {
    'precio_asc'  => 'COALESCE(p.precio_oferta, p.precio) ASC',
    'precio_desc' => 'COALESCE(p.precio_oferta, p.precio) DESC',
    'stock_desc'  => 'p.stock DESC, p.nombre ASC',
    default       => 'p.stock DESC, p.id DESC',
};

$sql = "SELECT p.*, m.nombre AS marca 
        FROM productos p 
        INNER JOIN marcas m ON p.marca_id = m.id 
        WHERE " . implode(" AND ", $where) . " 
        ORDER BY {$ordenSQL}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>

<main class="container pagina-normal">
    <!-- Barra superior: Título + Selector Ordenar por -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="index.php#pantalla2" class="text-decoration-none small text-secondary">
                <i class="bi bi-arrow-left me-1"></i>Volver a Categorías
            </a>
            <h2 class="fw-bold mb-0 mt-1"><?= esc($titulo) ?></h2>
        </div>

        <form method="GET" class="d-flex align-items-center gap-2">
            <?php if ($categoriaId): ?><input type="hidden" name="categoria" value="<?= $categoriaId ?>"><?php endif; ?>
            <?php if ($filtro): ?><input type="hidden" name="filtro" value="<?= esc($filtro) ?>"><?php endif; ?>
            <?php if ($busqueda): ?><input type="hidden" name="q" value="<?= esc($busqueda) ?>"><?php endif; ?>

            <select name="orden" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()">
                <option value="reciente" <?= $orden === 'reciente' ? 'selected' : '' ?>>Ordenar por: Disponibilidad</option>
                <option value="precio_asc" <?= $orden === 'precio_asc' ? 'selected' : '' ?>>Precio: Menor a Mayor</option>
                <option value="precio_desc" <?= $orden === 'precio_desc' ? 'selected' : '' ?>>Precio: Mayor a Menor</option>
                <option value="stock_desc" <?= $orden === 'stock_desc' ? 'selected' : '' ?>>Mayor Stock</option>
            </select>
        </form>
    </div>

    <!-- Cuadrícula de Productos (Estilo Imagen 4) -->
    <?php if (empty($productos)): ?>
        <div class="alert alert-light border text-center py-5">
            No se encontraron componentes con ese filtro. <a href="productos.php">Ver todos</a>.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($productos as $p):
                $tieneOferta = !empty($p['precio_oferta']);
                $precioFinal = $tieneOferta ? $p['precio_oferta'] : $p['precio'];
                $stockTexto  = $p['stock'] > 10 ? '> 10' : $p['stock'];
            ?>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="prod-card">
                        <div class="prod-img-wrap">
                            <?php if ($tieneOferta): ?>
                                <span class="badge bg-danger position-absolute top-0 start-0">OFERTA</span>
                            <?php elseif ($p['es_nuevo']): ?>
                                <span class="badge bg-primary position-absolute top-0 start-0">NUEVO</span>
                            <?php endif; ?>
                            <img src="<?= esc($p['imagen']) ?>" alt="<?= esc($p['nombre']) ?>">
                        </div>

                        <div class="prod-title">
                            <?= esc($p['nombre']) ?>
                            <div class="small text-muted fw-normal" style="font-size:0.75rem;">
                                <?= esc($p['marca']) ?> • <?= esc($p['color']) ?>
                            </div>
                        </div>

                        <div class="prod-price">
                            <?php if ($tieneOferta): ?>
                                <small class="text-muted text-decoration-line-through d-block fs-6 fw-normal">
                                    <?= $moneda ?> <?= number_format($p['precio'], 2) ?>
                                </small>
                            <?php endif; ?>
                            <?= $moneda ?>.<?= number_format($precioFinal, 2) ?>
                        </div>

                        <!-- Recuadros Código y Stock (Estilo Imagen 4) -->
                        <div class="prod-meta-row">
                            <div class="meta-box-code" title="<?= esc($p['codigo_barras']) ?>">
                                Código: <?= esc(substr($p['codigo_barras'], -6)) ?>
                            </div>
                            <div class="meta-box-stock">
                                Stock: <?= $stockTexto ?>
                            </div>
                        </div>

                        <button type="button"
                                class="btn-agregar-azul btn-agregar-carrito mt-auto"
                                data-id="<?= $p['id'] ?>"
                                <?= $p['stock'] <= 0 ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : '' ?>>
                            <i class="bi bi-cart-plus-fill me-1"></i>
                            <?= $p['stock'] > 0 ? 'Agregar' : 'Sin Stock' ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Botón Flotante WhatsApp -->
<a href="https://api.whatsapp.com/send?phone=<?= esc($waNum) ?>&text=Hola,%20consulto%20por%20un%20componente"
   target="_blank" class="whatsapp-float">
    <i class="bi bi-whatsapp"></i>
</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="public/js/app.js"></script>
</body>
</html>