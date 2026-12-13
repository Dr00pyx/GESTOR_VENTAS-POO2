<?php
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$pdo = DB::conectar();
$moneda = DB::config('moneda', 'S/');
$paginaActual = basename($_SERVER['PHP_SELF']);
$tipoActual = $_GET['tipo'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin | <?= esc(DB::config('nombre_tienda', 'CyberCore V2')) ?></title>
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
            padding: 1.5rem 1rem; overflow-y: auto;
        }
        .main-content { margin-left: 260px; padding: 2rem; min-height: 100vh; }
        .nav-btn {
            display: flex; align-items: center; gap: 12px; width: 100%;
            padding: 10px 14px; margin-bottom: 8px; border-radius: 8px;
            color: #cbd5e1; text-decoration: none; background-color: #11192b;
            border: 1px solid var(--borde-sutil); font-weight: 500; font-size: 0.93rem;
            transition: background-color 0.2s, border-color 0.2s;
        }
        .nav-btn i { color: #64748b; font-size: 1.05rem; }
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
            <h5 class="fw-semibold mb-0 tracking-wide"><i class="bi bi-layers me-2 text-secondary"></i>Panel Admin</h5>
        </a>

        <div class="d-flex align-items-center gap-3 p-2 mb-4 rounded" style="background:#11192b; border:1px solid #1f2937;">
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:40px; height:40px; background:#1e293b;">
                <i class="bi bi-person fs-5 text-light"></i>
            </div>
            <div class="lh-sm">
                <strong class="d-block small text-white"><?= esc($_SESSION['admin_nombre'] ?? 'Usuario') ?></strong>
                <small class="text-secondary" style="font-size:0.72rem;"><?= esc($_SESSION['admin_rol'] ?? 'Administrador') ?></small>
            </div>
        </div>

        <nav>
            <a href="productos.php" class="nav-btn <?= $paginaActual === 'productos.php' ? 'activo' : '' ?>">
                <i class="bi bi-grid"></i> Productos
            </a>
            <a href="almacen.php" class="nav-btn <?= $paginaActual === 'almacen.php' ? 'activo' : '' ?>">
                <i class="bi bi-box-seam"></i> Almacén
            </a>
            <a href="registrar.php?tipo=nuevo" class="nav-btn <?= ($paginaActual === 'registrar.php' && $tipoActual === 'nuevo') ? 'activo' : '' ?>">
                <i class="bi bi-plus-square"></i> Nuevos Productos
            </a>
            <a href="ofertas.php" class="nav-btn <?= $paginaActual === 'ofertas.php' ? 'activo' : '' ?>">
                <i class="bi bi-tag"></i> Nuevas Ofertas
            </a>
            <a href="combos.php" class="nav-btn <?= $paginaActual === 'combos.php' ? 'activo' : '' ?>">
                <i class="bi bi-pc-display"></i> Nuevos Combos
            </a>
            <a href="registrar.php?tipo=normal" class="nav-btn <?= ($paginaActual === 'registrar.php' && $tipoActual !== 'nuevo') ? 'activo' : '' ?>">
                <i class="bi bi-file-earmark-plus"></i> Registrar Productos
            </a>
            <a href="stock.php" class="nav-btn <?= $paginaActual === 'stock.php' ? 'activo' : '' ?>">
                <i class="bi bi-sliders"></i> Quitar Productos
            </a>
        </nav>
    </div>

    <div class="pt-3 border-top border-secondary border-opacity-25">
        <a href="escaner.php" class="btn btn-outline-secondary btn-sm w-100 mb-2 text-light"><i class="bi bi-upc-scan me-1"></i>Escáner Celular</a>
        <a href="logout.php" class="btn btn-outline-secondary btn-sm w-100 text-secondary"><i class="bi bi-box-arrow-left me-1"></i>Cerrar Sesión</a>
    </div>
</aside>

<main class="main-content">