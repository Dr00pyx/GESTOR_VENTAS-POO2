<?php
include __DIR__ . '/includes/header.php';

// 1. Armar las diapositivas de la Pantalla 1 (Banners + Combos + Ofertas + Nuevos Ingresos)
$slides = [];

// Banners y combos creados desde la BD / Panel Admin
$bannersBD = $pdo->query("SELECT * FROM banners WHERE activo = 1 ORDER BY id DESC")->fetchAll();
foreach ($bannersBD as $b) {
    $slides[] = [
        'etiqueta' => $b['etiqueta'] ?: ($b['posicion'] === 'combo_doble' ? 'COMBO DESTACADO' : 'CAMPAÑA'),
        'titulo'   => $b['titulo'],
        'detalle'  => $b['subtitulo'],
        'precio'   => $b['precio_destacado'],
        'imagen'   => $b['imagen'],
        'enlace'   => $b['enlace'] ?: 'productos.php',
        'boton'    => 'Ver promoción'
    ];
}

// Ofertas activas con stock disponible (máximo 2 slides)
$ofertasSlide = $pdo->query("SELECT * FROM productos WHERE activo = 1 AND stock > 0 AND precio_oferta IS NOT NULL ORDER BY id DESC LIMIT 2")->fetchAll();
foreach ($ofertasSlide as $of) {
    $slides[] = [
        'etiqueta' => 'OFERTA ESPECIAL',
        'titulo'   => $of['nombre'],
        'detalle'  => $of['especificaciones'] . ' • Antes: ' . $moneda . ' ' . number_format($of['precio'], 2),
        'precio'   => $of['precio_oferta'],
        'imagen'   => $of['imagen'],
        'enlace'   => 'productos.php?filtro=ofertas',
        'boton'    => 'Ver todas las ofertas'
    ];
}

// Nuevos ingresos con stock disponible (máximo 2 slides)
$nuevosSlide = $pdo->query("SELECT * FROM productos WHERE activo = 1 AND stock > 0 AND es_nuevo = 1 ORDER BY id DESC LIMIT 2")->fetchAll();
foreach ($nuevosSlide as $nv) {
    $slides[] = [
        'etiqueta' => 'NUEVO INGRESO',
        'titulo'   => $nv['nombre'],
        'detalle'  => $nv['especificaciones'],
        'precio'   => $nv['precio_oferta'] ?: $nv['precio'],
        'imagen'   => $nv['imagen'],
        'enlace'   => 'productos.php?filtro=nuevo',
        'boton'    => 'Explorar novedades'
    ];
}
?>

<!-- Puntos de navegación lateral (Pantalla 1, 2, 3) -->
<div class="screen-dots">
    <a href="#pantalla1" title="Promociones y Combos"></a>
    <a href="#pantalla2" title="Categorías de Componentes"></a>
    <a href="#pantalla3" title="Información y Contacto"></a>
</div>

<!-- Contenedor con Scroll Magnético tipo TikTok -->
<div class="tiktok-container">

    <!-- ======================================================
         PANTALLA 1: PUBLICIDAD, OFERTAS, COMBOS Y NUEVOS
         ====================================================== -->
    <section id="pantalla1" class="tiktok-screen screen-hero">
        <div id="carruselPrincipal" class="carousel slide h-100" data-bs-ride="carousel" data-bs-interval="5500">
            <div class="carousel-inner h-100">
                <?php foreach ($slides as $idx => $s): ?>
                    <div class="carousel-item h-100 <?= $idx === 0 ? 'active' : '' ?>">
                        <div class="hero-slide-wrapper" style="background-image: url('<?= esc($s['imagen']) ?>');">
                            <div class="hero-overlay"></div>
                            <div class="container">
                                <div class="hero-content">
                                    <span class="badge px-3 py-2 mb-3 fw-bold" style="background:#ff5e00; font-size:0.85rem;">
                                        <?= esc($s['etiqueta']) ?>
                                    </span>
                                    <h1 class="display-4 fw-bold text-uppercase mb-3"><?= esc($s['titulo']) ?></h1>
                                    <p class="lead text-light opacity-75 mb-4"><?= esc($s['detalle']) ?></p>

                                    <?php if (!empty($s['precio'])): ?>
                                        <div class="mb-4">
                                            <span class="badge bg-warning text-dark fs-3 fw-bold px-3 py-2">
                                                <?= $moneda ?> <?= number_format((float)$s['precio'], 2) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="d-flex flex-wrap gap-3">
                                        <a href="<?= esc($s['enlace']) ?>" class="btn btn-lg fw-bold text-white px-4" style="background:#ff5e00;">
                                            <?= esc($s['boton']) ?> <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                        <a href="#pantalla2" class="btn btn-outline-light btn-lg px-4">
                                            Explorar componentes <i class="bi bi-chevron-down ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Controles < y > en esquina inferior derecha -->
            <div class="hero-controls-box">
                <button class="hero-arrow-btn" type="button" data-bs-target="#carruselPrincipal" data-bs-slide="prev" title="Anterior">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button class="hero-arrow-btn" type="button" data-bs-target="#carruselPrincipal" data-bs-slide="next" title="Siguiente">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    <!-- ======================================================
         PANTALLA 2: CATEGORÍAS ("¿Qué quieres mejorar hoy?")
         ====================================================== -->
    <section id="pantalla2" class="tiktok-screen screen-categorias">
        <div class="container">
            <div class="mb-4">
                <small class="fw-bold text-uppercase" style="color:#7c3aed; letter-spacing:1.5px;">EXPLORA A TU RITMO</small>
                <h2 class="display-6 fw-bold mt-1" style="color:#7c3aed;">¿Qué quieres mejorar hoy?</h2>
            </div>

            <div class="row g-4">
                <?php foreach ($categoriasHeader as $cat): ?>
                    <div class="col-6 col-md-4 col-lg-4">
                        <a href="productos.php?categoria=<?= $cat['id'] ?>" class="cat-card">
                            <i class="bi <?= esc($cat['icono']) ?> cat-icon"></i>
                            <span class="cat-title"><?= esc($cat['nombre']) ?></span>
                            <span class="cat-desc"><?= esc($cat['descripcion']) ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-4">
                <a href="productos.php" class="btn btn-outline-dark btn-sm px-4 rounded-pill">
                    Ver todos los componentes <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- ======================================================
         PANTALLA 3: INFORMACIÓN COMERCIAL Y WHATSAPP
         ====================================================== -->
    <section id="pantalla3" class="tiktok-screen screen-info">
        <div class="container my-auto">
            <div class="row g-4 py-4">
                <div class="col-6 col-md-4 col-lg-2">
                    <i class="bi bi-send-fill fs-3 mb-3 d-block"></i>
                    <h6 class="fw-bold text-white mb-1">VENTAS ONLINE</h6>
                    <p class="small text-white-50 mb-3">+<?= esc($waNum) ?></p>
                    <h6 class="fw-bold text-white mb-1">ENVÍOS</h6>
                    <p class="small text-white-50">Todo el Perú (Shalom, Olva, Marvisur)</p>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <i class="bi bi-phone-fill fs-3 mb-3 d-block"></i>
                    <h6 class="fw-bold text-white mb-1">ADMINISTRACIÓN</h6>
                    <p class="small text-white-50 mb-3"><?= esc($waNum) ?></p>
                    <h6 class="fw-bold text-white mb-1">EMAIL</h6>
                    <p class="small text-white-50">ventas@cybercore.pe</p>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <i class="bi bi-shop fs-3 mb-3 d-block"></i>
                    <h6 class="fw-bold text-white mb-1">TIENDA PRINCIPAL</h6>
                    <p class="small text-white-50 mb-3"><?= esc(DB::config('direccion', 'Av. Tecnológica 450, Lima')) ?></p>
                    <h6 class="fw-bold text-white mb-1">GARANTÍA OFICIAL</h6>
                    <p class="small text-white-50">Todos nuestros componentes cuentan con respaldo directo de fábrica.</p>
                </div>

                <div class="col-6 col-md-6 col-lg-3">
                    <i class="bi bi-clock-fill fs-3 mb-3 d-block"></i>
                    <h6 class="fw-bold text-white mb-1">HORARIO DE ATENCIÓN</h6>
                    <p class="small text-white-50 mb-3">9:00 AM - 8:00 PM<br>Lunes a Domingo</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-light text-dark px-2 py-1">VISA</span>
                        <span class="badge bg-light text-dark px-2 py-1">MASTERCARD</span>
                        <span class="badge bg-light text-dark px-2 py-1">YAPE</span>
                        <span class="badge bg-light text-dark px-2 py-1">PLIN</span>
                    </div>
                </div>

                <div class="col-6 col-md-6 col-lg-2">
                    <i class="bi bi-info-circle-fill fs-3 mb-3 d-block"></i>
                    <ul class="list-unstyled small text-white-50">
                        <li class="mb-2"><a href="productos.php?filtro=ofertas" class="text-white-50 text-decoration-none">Ofertas Activas</a></li>
                        <li class="mb-2"><a href="productos.php?filtro=nuevo" class="text-white-50 text-decoration-none">Nuevos Ingresos</a></li>
                        <li class="mb-2"><a href="carrito.php" class="text-white-50 text-decoration-none">Mi Carrito</a></li>
                        <li class="mb-2"><a href="admin/login.php" class="text-white-50 text-decoration-none">Panel Admin</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="text-center py-3 border-top border-light border-opacity-10 small text-white-50">
            <?= esc($nombreTienda) ?> © <?= date('Y') ?> - Todos los derechos reservados.
        </div>
    </section>

</div>

<!-- Botón Flotante Verde de WhatsApp -->
<a href="https://api.whatsapp.com/send?phone=<?= esc($waNum) ?>&text=Hola%20<?= urlencode($nombreTienda) ?>,%20quiero%20cotizar%20componentes%20de%20PC"
   target="_blank" class="whatsapp-float" title="Chatear por WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="public/js/app.js"></script>
</body>
</html>