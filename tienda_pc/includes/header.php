<?php
require_once __DIR__ . '/../config/db.php';
$pdo = DB::conectar();
$nombreTienda = DB::config('nombre_tienda', 'CyberCore Hardware');
$moneda = DB::config('moneda', 'S/');

// Cargar categorías activas desde la base de datos
$categoriasMenu = $pdo->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY orden ASC")->fetchAll();

// Contar ítems en carrito (usando sesión)
$carritoSesion = $_SESSION['carrito'] ?? [];
$totalItemsCarrito = array_sum($carritoSesion);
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
<body class="d-flex flex-column min-vh-100">

<!-- Barra Superior Principal -->
<header class="bg-oscuro text-white py-3 sticky-top shadow-sm">
    <div class="container">
        <div class="row align-items-center g-3">
            <!-- Logo -->
            <div class="col-6 col-lg-3">
                <a href="index.php" class="text-decoration-none text-white d-flex align-items-center">
                    <i class="bi bi-cpu-fill text-naranja fs-2 me-2"></i>
                    <div>
                        <span class="fw-bold fs-5 d-block lh-1"><?= esc($nombreTienda) ?></span>
                        <small class="text-secondary" style="font-size: 0.72rem;">HARDWARE & GAMING</small>
                    </div>
                </a>
            </div>

            <!-- Buscador -->
            <div class="col-12 col-lg-6 order-3 order-lg-2">
                <form action="productos.php" method="GET" class="d-flex">
                    <input type="text" name="q" class="form-control border-0 rounded-start" placeholder="Buscar Ryzen, RTX 4060, SSD NVMe, RAM DDR5..." value="<?= esc($_GET['q'] ?? '') ?>">
                    <button class="btn btn-naranja rounded-end px-4" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>

            <!-- Accesos Carrito y Admin -->
            <div class="col-6 col-lg-3 text-end order-2 order-lg-3 d-flex justify-content-end gap-2">
                <a href="admin/login.php" class="btn btn-outline-light btn-sm d-flex align-items-center" title="Panel Administrador">
                    <i class="bi bi-person-lock me-1"></i> <span class="d-none d-sm-inline">Admin</span>
                </a>
                <a href="carrito.php" class="btn btn-naranja btn-sm position-relative d-flex align-items-center px-3">
                    <i class="bi bi-cart3 fs-5 me-1"></i>
                    <span>Carrito</span>
                    <span id="badgeCarrito" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark fw-bold">
                        <?= $totalItemsCarrito ?>
                    </span>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Submenú de Navegación y Categorías -->
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm py-1">
    <div class="container">
        <button class="navbar-toggler my-1" type="button" data-bs-toggle="collapse" data-bs-target="#navCategorias">
            <span class="navbar-toggler-icon"></span> <small>Menú y Categorías</small>
        </button>
        <div class="collapse navbar-collapse" id="navCategorias">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 fw-semibold small">
                <li class="nav-item dropdown me-2">
                    <a class="nav-link dropdown-toggle text-naranja fw-bold" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-grid-fill me-1"></i>Categorías
                    </a>
                    <ul class="dropdown-menu shadow border-0">
                        <?php foreach ($categoriasMenu as $cat): ?>
                            <li>
                                <a class="dropdown-item py-2" href="productos.php?categoria=<?= $cat['id'] ?>">
                                    <i class="bi <?= esc($cat['icono']) ?> text-naranja me-2"></i><?= esc($cat['nombre']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="productos.php">Catálogo Completo</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="productos.php?filtro=ofertas"><i class="bi bi-fire me-1"></i>Ofertas</a></li>
                <li class="nav-item"><a class="nav-link text-primary" href="productos.php?filtro=nuevo"><i class="bi bi-stars me-1"></i>Lo Nuevo</a></li>
                <li class="nav-item"><a class="nav-link text-success" href="productos.php?filtro=vendidos"><i class="bi bi-trophy me-1"></i>Lo Más Vendido</a></li>
            </ul>
        </div>
    </div>
</nav>