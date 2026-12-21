<?php
declare(strict_types=1);

namespace App;

/**
 * Autocargador PSR-4 nativo para el espacio de nombres App\.
 * Permite ejecutar el proyecto sin depender obligatoriamente de Composer en XAMPP o hosting compartido.
 */
final class Autoloader
{
    private static bool $registrado = false;

    public static function registrar(string $directorioBase): void
    {
        if (self::$registrado) {
            return;
        }

        $prefijo = __NAMESPACE__ . '\\';
        $longitudPrefijo = strlen($prefijo);
        $directorioBase = rtrim($directorioBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $clase) use ($prefijo, $longitudPrefijo, $directorioBase): void {
            if (strncmp($prefijo, $clase, $longitudPrefijo) !== 0) {
                return;
            }

            $claseRelativa = substr($clase, $longitudPrefijo);
            $archivo = $directorioBase . str_replace('\\', DIRECTORY_SEPARATOR, $claseRelativa) . '.php';

            if (is_file($archivo)) {
                require_once $archivo;
            }
        });

        self::$registrado = true;
    }
}
