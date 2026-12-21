<?php
require_once __DIR__ . '/../../config/db.php';

$adminCtrl = contenedor()->adminController();
$adminCtrl->proteger();

$moneda       = cfg('moneda', 'S/');
$nombreTienda = cfg('nombre_tienda', 'CyberCore Hardware Perú');
$paginaActual = basename($_SERVER['PHP_SELF']);
$tipoActual   = $_GET['tipo'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin | <?= esc($nombreTienda) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-principal: #070b14;
            --bg-sidebar: #0c1220;
            --bg-card: #111827;
            --borde-sutil: #1f2937;
            --acento-sobrio: #2c4364;
            --texto-principal: #e2e8f0;
            --texto-secundario: #94a3b8;
        }
        body { background-color: var(--bg-principal); color: var(--texto-principal); font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar {
            width: 260px; min-height: 100vh; background-color: var(--bg-sidebar);
            border-right: 1px solid var(--borde-sutil); position: fixed; top: 0; left: 0;
            padding: 1.25rem 1rem; overflow-y: auto; z-index: 1020;
        }
        .main-content { margin-left: 260px; padding: 2rem; min-height: 100vh; }
        @media (max-width: 991px) {
            .sidebar { position: static; width: 100%; min-height: auto; border-right: none; border-bottom: 1px solid var(--borde-sutil); }
            .main-content { margin-left: 0; padding: 1.25rem; }
        }
        .nav-btn {
            display: flex; align-items: center; gap: 11px; width: 100%;
            padding: 9px 13px; margin-bottom: 6px; border-radius: 8px;
            color: #cbd5e1; text-decoration: none; background-color: #11192b;
            border: 1px solid var(--borde-sutil); font-weight: 500; font-size: 0.9rem;
            transition: background-color 0.2s, border-color 0.2s;
        }
        .nav-btn i { color: #64748b; font-size: 1.02rem; }
        .nav-btn:hover, .nav-btn.activo {
            background-color: var(--acento-sobrio); border-color: #3b5984; color: #ffffff;
        }
        .nav-btn:hover i, .nav-btn.activo i { color: #cbd5e1; }
        .card-dark { background-color: var(--bg-card); border: 1px solid var(--borde-sutil); border-radius: 10px; color: var(--texto-principal); }
        .table-dark-custom { --bs-table-bg: #111827; --bs-table-border-color: #1f2937; --bs-table-color: #e2e8f0; --bs-table-hover-bg: #182235; }
        .form-control-dark, .form-select-dark {
            background-color: #070b14 !important; border: 1px solid #334155 !important; color: #f8fafc !important;
        }
        .form-control-dark:focus, .form-select-dark:focus { border-color: #64748b !important; box-shadow: none !important; }
        .btn-acero { background-color: #2c4364; color: #f8fafc; border: 1px solid #3b5984; }
        .btn-acero:hover { background-color: #37537c; color: #ffffff; }
    </style>
</head>
<body>

<aside class="sidebar d-flex flex-column justify-content-between">
    <div>
        <a href="index.php" class="text-decoration-none text-white d-block text-center pb-3 mb-3 border-bottom border-secondary border-opacity-25">
            <h5 class="fw-semibold mb-0"><i class="bi bi-layers me-2 text-info"></i>Panel Admin POO2</h5>
        </a>

        <div class="d-flex align-items-center gap-3 p-2 mb-3 rounded" style="background:#11192b; border:1px solid #1f2937;">
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:38px; height:38px; background:#1e293b;">
                <i class="bi bi-person fs-5 text-light"></i>
            </div>
            <div class="lh-sm">
                <strong class="d-block small text-white"><?= esc($_SESSION['admin_nombre'] ?? 'Usuario') ?></strong>
                <small class="text-secondary" style="font-size:0.72rem;"><?= esc($_SESSION['admin_rol'] ?? 'Administrador') ?></small>
            </div>
        </div>

        <nav>
            <a href="index.php" class="nav-btn <?= $paginaActual === 'index.php' ? 'activo' : '' ?>">
                <i class="bi bi-speedometer2"></i> Resumen General
            </a>
            <a href="pedidos.php" class="nav-btn <?= $paginaActual === 'pedidos.php' ? 'activo' : '' ?>">
                <i class="bi bi-receipt-cutoff"></i> Pedidos y Pagos
            </a>
            <a href="productos.php" class="nav-btn <?= $paginaActual === 'productos.php' ? 'activo' : '' ?>">
                <i class="bi bi-grid"></i> Productos
            </a>
            <a href="almacen.php" class="nav-btn <?= $paginaActual === 'almacen.php' ? 'activo' : '' ?>">
                <i class="bi bi-box-seam"></i> Almacén
            </a>
            <a href="stock.php" class="nav-btn <?= $paginaActual === 'stock.php' ? 'activo' : '' ?>">
                <i class="bi bi-sliders"></i> Control Stock (+/-)
            </a>
            <a href="ofertas.php" class="nav-btn <?= $paginaActual === 'ofertas.php' ? 'activo' : '' ?>">
                <i class="bi bi-tag"></i> Ofertas (Play/Stop)
            </a>
            <a href="combos.php" class="nav-btn <?= $paginaActual === 'combos.php' ? 'activo' : '' ?>">
                <i class="bi bi-pc-display"></i> Nuevos Combos
            </a>
            <a href="banners.php" class="nav-btn <?= $paginaActual === 'banners.php' ? 'activo' : '' ?>">
                <i class="bi bi-images"></i> Banners / Slider
            </a>
            <a href="registrar.php?tipo=nuevo" class="nav-btn <?= ($paginaActual === 'registrar.php' && $tipoActual === 'nuevo') ? 'activo' : '' ?>">
                <i class="bi bi-plus-square"></i> Nuevos Productos
            </a>
            <a href="registrar.php?tipo=normal" class="nav-btn <?= ($paginaActual === 'registrar.php' && $tipoActual !== 'nuevo') ? 'activo' : '' ?>">
                <i class="bi bi-file-earmark-plus"></i> Registrar Producto
            </a>
            <a href="auditoria.php" class="nav-btn <?= $paginaActual === 'auditoria.php' ? 'activo' : '' ?>">
                <i class="bi bi-journal-code"></i> Kardex y Auditoría
            </a>
        </nav>
    </div>

    <div class="pt-3 mt-3 border-top border-secondary border-opacity-25">
        <a href="escaner.php" class="btn btn-outline-info btn-sm w-100 mb-2"><i class="bi bi-upc-scan me-1"></i>Escáner Celular</a>
        <a href="../index.php" class="btn btn-outline-light btn-sm w-100 mb-2"><i class="bi bi-shop me-1"></i>Ver Tienda Web</a>
        <a href="logout.php" class="btn btn-outline-secondary btn-sm w-100 text-secondary"><i class="bi bi-box-arrow-left me-1"></i>Cerrar Sesión</a>
    </div>
</aside>

<main class="main-content">
