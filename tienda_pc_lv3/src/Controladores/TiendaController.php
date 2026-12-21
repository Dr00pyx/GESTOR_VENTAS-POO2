<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Core\ConfiguracionTienda;
use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\Producto;
use App\Excepciones\AppException;
use App\Patrones\Facade\TiendaFacade;

final class TiendaController extends ControladorBase
{
    public function __construct(
        private readonly TiendaFacade $tienda,
        ConfiguracionTienda $config
    ) {
        parent::__construct($config);
    }

    /** @return array<string, mixed> */
    public function portada(): array
    {
        return [
            'slides'       => $this->tienda->construirSlidesPortada(),
            'categorias'   => $this->tienda->obtenerCategoriasActivas(),
            'nombreTienda' => $this->config->obtener('nombre_tienda', 'CyberCore Hardware Perú'),
            'moneda'       => $this->config->obtener('moneda', 'S/'),
            'whatsapp'     => $this->config->obtener('whatsapp', '51934580580'),
            'direccion'    => $this->config->obtener('direccion', 'Av. Tecnológica 450, Lima'),
            'correo'       => $this->config->obtener('correo_soporte', 'ventas@cybercore.pe'),
        ];
    }

    /** @return array<string, mixed> */
    public function catalogo(): array
    {
        $categoriaId = (int)($_GET['categoria'] ?? 0);
        $marcaId     = (int)($_GET['marca'] ?? 0);
        $filtro      = trim((string)($_GET['filtro'] ?? ''));
        $busqueda    = trim((string)($_GET['q'] ?? ''));
        $orden       = trim((string)($_GET['orden'] ?? 'reciente'));

        $resultado = $this->tienda->buscarCatalogo($categoriaId, $marcaId, $filtro, $busqueda, $orden);

        return [
            'productos'   => $resultado['productos'],
            'titulo'      => $resultado['titulo'],
            'marcas'      => $this->tienda->obtenerMarcasActivas(),
            'categoriaId' => $categoriaId,
            'marcaId'     => $marcaId,
            'filtro'      => $filtro,
            'busqueda'    => $busqueda,
            'orden'       => $orden,
            'moneda'      => $this->config->obtener('moneda', 'S/'),
        ];
    }

    /** @return array{producto: ?Producto, error: ?string, moneda: string} */
    public function detalleProducto(): array
    {
        $id = (int)($_GET['id'] ?? 0);
        $error = null;
        $producto = $this->intentarAccion(fn(): Producto => $this->tienda->obtenerProductoDetalle($id), $error);

        return [
            'producto' => $producto,
            'error'    => $error,
            'moneda'   => $this->config->obtener('moneda', 'S/'),
        ];
    }

    /** @return array{codigo: string, pedido: ?Pedido, error: ?string, moneda: string} */
    public function seguimientoPedido(): array
    {
        $codigo = strtoupper(trim((string)($_GET['codigo'] ?? $_POST['codigo'] ?? '')));
        $pedido = null;
        $error  = null;

        if ($codigo !== '') {
            try {
                $pedido = $this->tienda->consultarPedidoPorCodigo($codigo);
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'codigo' => $codigo,
            'pedido' => $pedido,
            'error'  => $error,
            'moneda' => $this->config->obtener('moneda', 'S/'),
        ];
    }
}
