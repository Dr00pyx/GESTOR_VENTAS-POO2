<?php
declare(strict_types=1);

namespace App\Core;

use App\Excepciones\AutorizacionException;

/**
 * Protección contra ataques CSRF mediante tokens criptográficos en sesión.
 */
final class CsrfGuard
{
    private const CLAVE_SESION = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::CLAVE_SESION]) || !is_string($_SESSION[self::CLAVE_SESION])) {
            $_SESSION[self::CLAVE_SESION] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLAVE_SESION];
    }

    public static function campoOculto(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function validar(?string $tokenRecibido): void
    {
        $tokenEsperado = $_SESSION[self::CLAVE_SESION] ?? '';
        if ($tokenEsperado === '' || $tokenRecibido === null || !hash_equals($tokenEsperado, $tokenRecibido)) {
            throw new AutorizacionException(
                'Tu sesión de formulario expiró o el token de seguridad (CSRF) no es válido. Recarga la página e intenta nuevamente.'
            );
        }
    }
}
