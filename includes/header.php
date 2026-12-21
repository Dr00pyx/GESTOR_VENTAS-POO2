<?php
require_once __DIR__ . '/../config/db.php';

$tiendaFacade      = contenedor()->tiendaFacade();
$nombreTienda      = cfg('nombre_tienda', 'CyberCore Hardware Perú');
$moneda            = cfg('moneda', 'S/');
$waNum             = cfg('whatsapp', '51934580580');
$categoriasHeader  = $tiendaFacade->obtenerCategoriasActivas();
$totalItemsCarrito = $tiendaFacade->totalItemsCarrito();
$paginaActualPublica = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($nombreTienda) ?> | Componentes de Computadora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/estilos.css" rel="stylesheet">
</head>
<body>

<header class="top-header d-flex align-items-center">
    <div class="container d-flex align-items-center justify-content-between gap-3">
        <!-- 1. Marca / Logo -->
        <a href="index.php" class="text-decoration-none text-white d-flex align-items-center gap-2 flex-shrink-0">
            <i class="bi bi-cpu-fill fs-2" style="color:#ff5e00;"></i>
            <div class="lh-1">
                <span class="fw-bold fs-5 d-block"><?= esc($nombreTienda) ?></span>
                <small class="text-white-50" style="font-size: 0.68rem; letter-spacing: 1px;">HARDWARE MAYORISTA</small>
            </div>
        </a>

        <!-- 2. Sistema de Búsqueda -->
        <form action="productos.php" method="GET" class="search-box d-none d-md-flex">
            <select name="categoria" aria-label="Categoría">
                <option value="0">Todos</option>
                <?php foreach ($categoriasHeader as $cat): ?>
                    <option value="<?= (int)$cat->getId() ?>" <?= (int)($_GET['categoria'] ?? 0) === (int)$cat->getId() ? 'selected' : '' ?>>
                        <?= esc($cat->getNombre()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" placeholder="¿Qué componente buscas? Ej: Ryzen 5, RTX 4060..." value="<?= esc($_GET['q'] ?? '') ?>">
            <button type="submit" title="Buscar"><i class="bi bi-search"></i></button>
        </form>

        <!-- 3. Acciones: Seguimiento, Ingresar y Carrito -->
        <div class="d-flex align-items-center gap-3 gap-md-4 flex-shrink-0">
            <a href="seguimiento.php" class="header-action d-none d-sm-flex <?= $paginaActualPublica === 'seguimiento.php' ? 'text-warning' : '' ?>">
                <i class="bi bi-truck fs-4 mb-1"></i>
                <span>Pedidos</span>
            </a>

            <a href="admin/login.php" class="header-action">
                <i class="bi bi-person-fill fs-4 mb-1"></i>
                <span>Ingresar</span>
            </a>

            <a href="carrito.php" class="header-action position-relative">
                <i class="bi bi-cart3 fs-4 mb-1"></i>
                <span>Carrito</span>
                <span id="badgeCarrito" class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:#ff5e00;">
                    <?= $totalItemsCarrito ?>
                </span>
            </a>
        </div>
    </div>
</header>
