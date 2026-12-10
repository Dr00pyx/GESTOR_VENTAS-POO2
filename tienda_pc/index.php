<?php
include __DIR__ . '/includes/header.php';

// 1. Obtener Banners desde MySQL
$sliders = $pdo->query("SELECT * FROM banners WHERE posicion = 'slider_principal' AND activo = 1 ORDER BY orden ASC")->fetchAll();
$combosDobles = $pdo->query("SELECT * FROM banners WHERE posicion = 'combo_doble' AND activo = 1 ORDER BY orden ASC LIMIT 2")->fetchAll();

// 2. Obtener Ofertas (4 productos con precio_oferta)
$ofertas = $pdo->query("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.activo = 1 AND p.precio_oferta IS NOT NULL ORDER BY p.id DESC LIMIT 4")->fetchAll();

// 3. Obtener Lo Nuevo (4 productos con es_nuevo = 1)
$nuevos = $pdo->query("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.activo = 1 AND p.es_nuevo = 1 ORDER BY p.id DESC LIMIT 4")->fetchAll();

// 4. Obtener Lo Más Vendido (Top 4 por ventas_totales)
$masVendidos = $pdo->query("SELECT p.*, m.nombre AS marca FROM productos p INNER JOIN marcas m ON p.marca_id = m.id WHERE p.activo = 1 ORDER BY p.ventas_totales DESC LIMIT 4")->fetchAll();

// Función rápida para dibujar cada tarjeta de producto
function renderTarjetaProducto(array $prod, string $moneda): void {
    $tieneOferta = !empty($prod['precio_oferta']);
    $precioFinal = $tieneOferta ? $prod['precio_oferta'] : $prod['precio'];
    ?>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card card-producto h-100 position-relative">
            <!-- Etiquetas superiores -->
            <div class="position-absolute top-0 start-0 p-2 d-flex gap-1">
                <?php if ($tieneOferta): ?>
                    <span class="badge bg-danger">OFERTA</span>
                <?php endif; ?>
                <?php if ($prod['es_nuevo']): ?>
                    <span class="badge bg-primary">NUEVO</span>
                <?php endif; ?>
            </div>

            <img src="<?= esc($prod['imagen']) ?>" class="card-img-top" alt="<?= esc($prod['nombre']) ?>">
            
            <div class="card-body d-flex flex-column">
                <small class="text-uppercase text-naranja fw-bold"><?= esc($prod['marca']) ?> • <span class="text-muted"><?= esc($prod['sku']) ?></span></small>
                <h6 class="card-title fw-bold mt-1 mb-2"><?= esc($prod['nombre']) ?></h6>
                <p class="card-text small text-muted flex-grow-1" style="font-size: 0.8rem;">
                    <?= esc(mb_strimwidth($prod['especificaciones'], 0, 75, '...')) ?>
                </p>

                <div class="mt-2 pt-2 border-top">
                    <?php if ($tieneOferta): ?>
                        <small class="text-decoration-line-through text-muted d-block"><?= $moneda ?> <?= number_format($prod['precio'], 2) ?></small>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-5 fw-bold text-dark"><?= $moneda ?> <?= number_format($precioFinal, 2) ?></span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Stock: <?= $prod['stock'] ?></span>
                    </div>
                    <button type="button" class="btn btn-naranja btn-sm w-100 mt-2 btn-agregar-carrito" data-id="<?= $prod['id'] ?>">
                        <i class="bi bi-cart-plus me-1"></i>Agregar al carrito
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php
}
?>

<!-- 1. CARRUSEL PRINCIPAL -->
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        <?php foreach ($sliders as $idx => $slide): ?>
            <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>" style="max-height: 380px; background:#0f172a;">
                <img src="<?= esc($slide['imagen']) ?>" class="d-block w-100 opacity-50" style="object-fit: cover; height: 380px;" alt="<?= esc($slide['titulo']) ?>">
                <div class="carousel-caption text-start container pb-5">
                    <?php if ($slide['etiqueta']): ?>
                        <span class="badge bg-warning text-dark fw-bold mb-2 px-3 py-2"><?= esc($slide['etiqueta']) ?></span>
                    <?php endif; ?>
                    <h2 class="display-6 fw-bold text-white"><?= esc($slide['titulo']) ?></h2>
                    <p class="lead d-none d-md-block text-light"><?= esc($slide['subtitulo']) ?></p>
                    <a href="<?= esc($slide['enlace']) ?>" class="btn btn-naranja px-4 py-2 mt-2">Ver productos <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon bg-dark rounded-circle p-3"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon bg-dark rounded-circle p-3"></span>
    </button>
</div>

<!-- 2. BARRA DE CONFIANZA (4 PILARES ESTILO MAYORISTA) -->
<section class="bg-white border-bottom py-4 shadow-sm">
    <div class="container">
        <div class="row g-3 text-center text-md-start align-items-center">
            <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center gap-3">
                <i class="bi bi-truck text-naranja fs-1"></i>
                <div>
                    <strong class="d-block small">Envíos a todo el Perú</strong>
                    <small class="text-muted" style="font-size:0.75rem;">Shalom, Marvisur y Olva</small>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center gap-3">
                <i class="bi bi-credit-card-2-front text-naranja fs-1"></i>
                <div>
                    <strong class="d-block small">Todos los medios de pago</strong>
                    <small class="text-muted" style="font-size:0.75rem;">Yape, Plin, Visa, Transferencia</small>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center gap-3">
                <i class="bi bi-shield-lock-fill text-naranja fs-1"></i>
                <div>
                    <strong class="d-block small">Pagos 100% Seguros</strong>
                    <small class="text-muted" style="font-size:0.75rem;">Boleta o Factura electrónica</small>
                </div>
            </div>
            <div class="col-6 col-lg-3 d-flex align-items-center justify-content-center gap-3">
                <i class="bi bi-award-fill text-naranja fs-1"></i>
                <div>
                    <strong class="d-block small">Compra con garantía</strong>
                    <small class="text-muted" style="font-size:0.75rem;">Soporte técnico especializado</small>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="container py-5">

    <!-- 3. BANNERS DOBLES DE COMBOS (ESTILO COMPUTACTUS) -->
    <section class="row g-4 mb-5">
        <?php foreach ($combosDobles as $combo): ?>
            <div class="col-md-6">
                <div class="banner-combo p-4 d-flex flex-column justify-content-between shadow">
                    <img src="<?= esc($combo['imagen']) ?>" alt="<?= esc($combo['titulo']) ?>">
                    <div class="position-relative" style="z-index: 2; max-width: 75%;">
                        <span class="badge bg-danger mb-2"><?= esc($combo['etiqueta']) ?></span>
                        <h3 class="fw-bold text-uppercase mb-2"><?= esc($combo['titulo']) ?></h3>
                        <p class="small text-light opacity-75 mb-3"><?= esc($combo['subtitulo']) ?></p>
                    </div>
                    <div class="position-relative d-flex align-items-center justify-content-between mt-3" style="z-index: 2;">
                        <?php if ($combo['precio_destacado']): ?>
                            <div>
                                <small class="d-block text-uppercase text-warning fw-bold" style="font-size:0.7rem;">PRECIO COMBO</small>
                                <span class="badge-precio-amarillo"><?= $moneda ?> <?= number_format($combo['precio_destacado'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <a href="<?= esc($combo['enlace']) ?>" class="btn btn-naranja px-3 py-2">
                            Comprar ahora <i class="bi bi-cart-check ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- 4. SECCIÓN: OFERTAS DESTACADAS -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h4 fw-bold mb-0"><i class="bi bi-fire text-danger me-2"></i>Ofertas Especiales</h2>
            <a href="productos.php?filtro=ofertas" class="btn btn-outline-dark btn-sm">Ver todas las ofertas</a>
        </div>
        <div class="row g-4">
            <?php foreach ($ofertas as $prod) renderTarjetaProducto($prod, $moneda); ?>
        </div>
    </section>

    <!-- 5. SECCIÓN: LO NUEVO -->
    <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h4 fw-bold mb-0"><i class="bi bi-stars text-primary me-2"></i>Lo Nuevo en Hardware</h2>
            <a href="productos.php?filtro=nuevo" class="btn btn-outline-dark btn-sm">Ver novedades</a>
        </div>
        <div class="row g-4">
            <?php foreach ($nuevos as $prod) renderTarjetaProducto($prod, $moneda); ?>
        </div>
    </section>

    <!-- 6. SECCIÓN: LO MÁS VENDIDO -->
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h2 class="h4 fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Lo Más Vendido</h2>
            <a href="productos.php?filtro=vendidos" class="btn btn-outline-dark btn-sm">Ver ranking completo</a>
        </div>
        <div class="row g-4">
            <?php foreach ($masVendidos as $prod) renderTarjetaProducto($prod, $moneda); ?>
        </div>
    </section>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>