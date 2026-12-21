<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Core\ConfiguracionTienda;
use App\Dominio\Entidades\Pedido;
use App\Excepciones\AppException;
use App\Patrones\Facade\TiendaFacade;

final class CarritoController extends ControladorBase
{
    public function __construct(
        private readonly TiendaFacade $tienda,
        ConfiguracionTienda $config
    ) {
        parent::__construct($config);
    }

    /** @return array<string, mixed> */
    public function manejar(): array
    {
        $accion = (string)($_GET['accion'] ?? $_POST['accion'] ?? '');
        $idProd = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $esAjax = isset($_GET['ajax']) || isset($_POST['ajax']);

        $mensajeAlerta = null;
        $pedidoExitoso = null;

        if ($accion === 'agregar' && $idProd > 0) {
            try {
                $res = $this->tienda->agregarAlCarrito($idProd, 1);
                if ($esAjax) {
                    $this->responderJson($res);
                }
                $this->flash('success', sprintf('Se agregó "%s" al carrito.', $res['producto']));
                $this->redirigir('carrito.php');
            } catch (AppException $e) {
                if ($esAjax) {
                    $this->responderJson($e->aArreglo(), $e->getCodigoHttp());
                }
                $this->flash('danger', $e->getMessage());
                $this->redirigir('carrito.php');
            }
        }

        if ($accion === 'actualizar' && $idProd > 0) {
            $qty = (int)($_GET['qty'] ?? $_POST['qty'] ?? 1);
            try {
                $this->tienda->actualizarCantidadCarrito($idProd, $qty);
            } catch (AppException $e) {
                $this->flash('danger', $e->getMessage());
            }
            $this->redirigir('carrito.php');
        }

        if ($accion === 'vaciar') {
            $this->tienda->vaciarCarrito();
            $this->flash('info', 'Tu carrito ha sido vaciado.');
            $this->redirigir('carrito.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'aplicar_cupon') {
            try {
                $this->validarCsrf();
                $promo = $this->tienda->aplicarCupon((string)($_POST['codigo_cupon'] ?? ''));
                $mensajeAlerta = [
                    'tipo'  => 'success',
                    'texto' => sprintf('Cupón %s aplicado (%d%% de descuento).', $promo->getCodigoCupon(), $promo->getPorcentajeDescuento()),
                ];
            } catch (AppException $e) {
                $mensajeAlerta = ['tipo' => 'danger', 'texto' => $e->getMessage()];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'procesar_pedido') {
            try {
                $this->validarCsrf();
                $pedido = $this->tienda->procesarCheckout($_POST);
                $pedidoExitoso = $this->prepararComprobanteExitoso($pedido);
            } catch (AppException $e) {
                $mensajeAlerta = ['tipo' => 'danger', 'texto' => $e->getMessage()];
            }
        }

        return [
            'resumen'       => $this->tienda->obtenerResumenCarrito(),
            'metodosPago'   => $this->tienda->obtenerMetodosPagoActivos(),
            'mensajeAlerta' => $mensajeAlerta,
            'pedidoExitoso' => $pedidoExitoso,
            'flashes'       => $this->consumirFlashes(),
            'moneda'        => $this->config->obtener('moneda', 'S/'),
        ];
    }

    /** @return array{pedido: Pedido, wa_url: string} */
    private function prepararComprobanteExitoso(Pedido $pedido): array
    {
        $moneda = $this->config->obtener('moneda', 'S/');
        $waNum  = $this->config->obtener('whatsapp', '51934580580');

        $lineas = [
            sprintf('Hola, acabo de generar el pedido *%s* en la web:', $pedido->getCodigoPedido()),
        ];
        foreach ($pedido->getDetalles() as $det) {
            $lineas[] = sprintf(
                '- %dx %s (%s %s)',
                $det->getCantidad(),
                $det->getProductoNombre() ?? 'Componente',
                $moneda,
                number_format($det->getSubtotal(), 2)
            );
        }
        $lineas[] = sprintf('*Total:* %s %s', $moneda, number_format($pedido->getTotal(), 2));
        $lineas[] = sprintf('*Entrega:* %s', $pedido->getTipoEntrega()->etiqueta());
        $lineas[] = sprintf('*Cliente:* %s (%s)', $pedido->getClienteNombre(), $pedido->getClienteTelefono());

        $textoWa = rawurlencode(implode("\n", $lineas));

        return [
            'pedido' => $pedido,
            'wa_url' => "https://api.whatsapp.com/send?phone={$waNum}&text={$textoWa}",
        ];
    }
}
