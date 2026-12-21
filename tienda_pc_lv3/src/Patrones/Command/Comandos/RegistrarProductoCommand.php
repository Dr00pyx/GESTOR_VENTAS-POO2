<?php
declare(strict_types=1);

namespace App\Patrones\Command\Comandos;

use App\Core\ConexionBD;
use App\Dominio\Entidades\Producto;
use App\Enums\TipoMovimientoStock;
use App\Excepciones\BaseDeDatosException;
use App\Excepciones\ValidacionException;
use App\Patrones\Command\ComandoAbstracto;
use App\Patrones\Observer\Eventos\ProductoCreadoEvento;
use App\Patrones\Observer\Eventos\StockActualizadoEvento;
use App\Patrones\Observer\GestorEventos;
use App\Repositorios\ProductoRepository;
use App\Servicios\GestorArchivos;

final class RegistrarProductoCommand extends ComandoAbstracto
{
    public function __construct(
        private readonly ConexionBD $conexion,
        private readonly ProductoRepository $productoRepo,
        private readonly GestorArchivos $gestorArchivos,
        private readonly GestorEventos $eventos,
        private readonly array $datosFormulario,
        private readonly ?array $archivoFoto = null,
        private readonly ?int $usuarioId = null
    ) {
    }

    protected function validarAntesDeEjecutar(): void
    {
        if (
            empty($this->datosFormulario['sku']) ||
            empty($this->datosFormulario['nombre']) ||
            (float)($this->datosFormulario['precio'] ?? 0) <= 0
        ) {
            throw new ValidacionException('Completa SKU, nombre comercial y un precio válido mayor a cero.');
        }
    }

    protected function procesar(): Producto
    {
        $rutaImg = 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600';
        if ($this->archivoFoto !== null && ($this->archivoFoto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $rutaImg = $this->gestorArchivos->subirImagen($this->archivoFoto, 'prod');
        }

        $barcode = trim((string)($this->datosFormulario['codigo_barras'] ?? ''));
        $producto = new Producto(
            null,
            (int)$this->datosFormulario['categoria_id'],
            (int)$this->datosFormulario['marca_id'],
            $barcode !== '' ? $barcode : null,
            trim((string)$this->datosFormulario['sku']),
            trim((string)$this->datosFormulario['nombre']),
            trim((string)($this->datosFormulario['modelo'] ?? '')) ?: null,
            trim((string)($this->datosFormulario['color'] ?? 'Negro')) ?: 'Negro',
            trim((string)($this->datosFormulario['ventiladores'] ?? '')) ?: null,
            trim((string)($this->datosFormulario['especificaciones'] ?? '')) ?: null,
            (float)$this->datosFormulario['precio'],
            null,
            max(0, (int)($this->datosFormulario['stock'] ?? 0)),
            max(1, (int)($this->datosFormulario['stock_minimo'] ?? 5)),
            0,
            !empty($this->datosFormulario['es_nuevo']),
            !empty($this->datosFormulario['destacado']),
            $rutaImg,
            true
        );

        try {
            return $this->conexion->ejecutarEnTransaccion(function () use ($producto): Producto {
                $id = $this->productoRepo->crear($producto);

                $this->eventos->notificar(new ProductoCreadoEvento(
                    $id,
                    $producto->getSku(),
                    $producto->getNombre(),
                    $producto->getPrecio(),
                    $producto->getStock(),
                    $this->usuarioId
                ));

                if ($producto->getStock() > 0) {
                    $this->eventos->notificar(new StockActualizadoEvento(
                        $id,
                        $producto->getNombre(),
                        TipoMovimientoStock::EntradaCompra,
                        $producto->getStock(),
                        0,
                        $producto->getStock(),
                        $producto->getSku(),
                        'Stock inicial al registrar producto',
                        $this->usuarioId
                    ));
                }

                return $producto;
            });
        } catch (BaseDeDatosException $e) {
            if (str_contains((string)($e->getContexto()['detalle_tecnico'] ?? ''), 'Duplicate')) {
                throw new ValidacionException('El SKU o código de barras ya se encuentra registrado en otro componente.', [], $e);
            }
            throw $e;
        }
    }

    public function obtenerDescripcion(): string
    {
        return sprintf('Registrar producto "%s"', (string)($this->datosFormulario['nombre'] ?? ''));
    }
}
