<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'tienda_pc_v2_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

class DB {
    private static ?PDO $pdo = null;
    private static array $configs = [];

    public static function conectar(): PDO {
        if (self::$pdo === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
            } catch (PDOException $e) {
                die("Error de conexión con tienda_pc_v2_db: " . $e->getMessage());
            }
        }
        return self::$pdo;
    }

    public static function config(string $clave, string $default = ''): string {
        if (empty(self::$configs)) {
            $stmt = self::conectar()->query("SELECT clave, valor FROM configuracion");
            foreach ($stmt->fetchAll() as $fila) {
                self::$configs[$fila['clave']] = $fila['valor'];
            }
        }
        return self::$configs[$clave] ?? $default;
    }
}

function esc(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function requiereAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}