<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Cargador liviano de variables de entorno desde archivo .env.
 */
final class EnvLoader
{
    /** @var array<string, string> */
    private static array $variables = [];
    private static bool $cargado = false;

    public static function cargar(string $rutaArchivo): void
    {
        if (self::$cargado) {
            return;
        }
        self::$cargado = true;

        if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
            return;
        }

        $lineas = file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }
            $posIgual = strpos($linea, '=');
            if ($posIgual === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $posIgual));
            $valor = trim(substr($linea, $posIgual + 1));

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            self::$variables[$clave] = $valor;
            if (!array_key_exists($clave, $_ENV)) {
                $_ENV[$clave] = $valor;
            }
        }
    }

    public static function obtener(string $clave, string $default = ''): string
    {
        return self::$variables[$clave] ?? $_ENV[$clave] ?? (getenv($clave) !== false ? (string)getenv($clave) : $default);
    }

    public static function obtenerInt(string $clave, int $default = 0): int
    {
        $val = self::obtener($clave, (string)$default);
        return is_numeric($val) ? (int)$val : $default;
    }

    public static function obtenerFloat(string $clave, float $default = 0.0): float
    {
        $val = self::obtener($clave, (string)$default);
        return is_numeric($val) ? (float)$val : $default;
    }

    public static function obtenerBool(string $clave, bool $default = false): bool
    {
        $val = strtolower(self::obtener($clave, $default ? 'true' : 'false'));
        return in_array($val, ['1', 'true', 'yes', 'on', 'si'], true);
    }
}
