<?php
require_once __DIR__ . '/../config/db.php';

$datos = contenedor()->authController()->login();
$error = $datos['error'];
$nombreTienda = $datos['nombreTienda'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Panel Admin | <?= esc($nombreTienda) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #050814; color: #e2e8f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .login-card { background: #0b1124; border: 1px solid #1e293b; border-radius: 14px; width: 100%; max-width: 400px; padding: 2.2rem; box-shadow: 0 15px 40px rgba(0,0,0,0.6); }
        .form-control { background: #050814; border: 1px solid #1e293b; color: #fff; }
        .form-control:focus { background: #050814; color: #fff; border-color: #3b82f6; box-shadow: none; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="bi bi-cpu-fill text-primary display-4"></i>
            <h4 class="fw-bold mt-2 mb-0 text-white">Panel Admin POO2</h4>
            <small class="text-secondary"><?= esc($nombreTienda) ?></small>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger py-2 small"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_campo() ?>
            <div class="mb-3">
                <label class="form-label small text-secondary">Usuario</label>
                <input type="text" name="usuario" class="form-control" required autofocus placeholder="admin o vendedor1">
            </div>
            <div class="mb-4">
                <label class="form-label small text-secondary">Contraseña</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••">
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Ingresar al Panel</button>
        </form>

        <div class="text-center mt-3">
            <a href="../index.php" class="text-secondary small text-decoration-none">← Volver a la tienda</a>
        </div>
    </div>
</body>
</html>
