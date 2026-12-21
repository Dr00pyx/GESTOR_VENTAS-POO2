<?php
declare(strict_types=1);

use App\Core\ConfiguracionTienda;
use App\Core\ContenedorServicios;
use App\Core\CsrfGuard;
use App\Traits\SanitizableTrait;

/** @var ContenedorServicios $contenedor */
$contenedor = $GLOBALS['_contenedor_servicios'] ??= require __DIR__ . '/bootstrap.php';

function contenedor(): ContenedorServicios
{
    return $GLOBALS['_contenedor_servicios'];
}

function esc(?string $texto): string
{
    return SanitizableTrait::escaparHtml($texto);
}

function csrf_campo(): string
{
    return CsrfGuard::campoOculto();
}

function cfg(string $clave, string $default = ''): string
{
    return ConfiguracionTienda::obtenerInstancia()->obtener($clave, $default);
}
