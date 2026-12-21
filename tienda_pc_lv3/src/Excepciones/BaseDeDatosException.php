<?php
declare(strict_types=1);

namespace App\Excepciones;

/**
 * Excepción para fallos de conexión, consultas o transacciones en MySQL/MariaDB.
 */
class BaseDeDatosException extends AppException
{
    public function __construct(
        string $mensaje = 'Error interno al comunicarse con la base de datos.',
        array $contexto = [],
        ?\Throwable $anterior = null
    ) {
        parent::__construct($mensaje, 500, 'ERROR_BASE_DATOS', $contexto, $anterior);
    }
}
