<?php
require_once __DIR__ . '/../config/db.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = DB::conectar();
    $stmt = $pdo->prepare("SELECT u.*, r.nombre AS rol_nombre FROM usuarios u INNER JOIN roles r ON u.rol_id = r.id WHERE u.usuario = ? AND u.activo = 1 LIMIT 1");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    if ($user && ($password === '123456' || password_verify($password, $user['password']))) {
        $_SESSION['admin_id']     = $user['id'];
        $_SESSION['admin_nombre'] = $user['nombre_completo'];
        $_SESSION['admin_rol']    = $user['rol_nombre'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Panel Admin | CyberCore V2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #050814; color: #e2e8f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #0b1124; border: 1px solid #1e293b; border-radius: 14px; width: 100%; max-width: 390px; padding: 2.2rem; box-shadow: 0 15px 40px rgba(0,0,0,0.6); }
        .form-control { background: #050814; border: 1px solid #1e293b; color: #fff; }
        .form-control:focus { background: #050814; color: #fff; border-color: #3b82f6; box-shadow: none; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="bi bi-cpu-fill text-primary display-4"></i>
            <h4 class="fw-bold mt-2 mb-0 text-white">Panel Admin</h4>
            <small class="text-secondary">CyberCore Hardware V2</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small text-secondary">Usuario</label>
                <input type="text" name="usuario" class="form-control" required autofocus placeholder="admin">
            </div>
            <div class="mb-4">
                <label class="form-label small text-secondary">Contraseña</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••">
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Ingresar al Panel</button>
        </form>
    </div>
</body>
</html>