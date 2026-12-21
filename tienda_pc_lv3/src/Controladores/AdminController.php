<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Core\ConfiguracionTienda;
use App\Enums\EstadoPedido;
use App\Excepciones\AppException;
use App\Patrones\Facade\AdminFacade;
use App\Servicios\AutenticacionService;

final class AdminController extends ControladorBase
{
    public function __construct(
        private readonly AdminFacade $admin,
        private readonly AutenticacionService $auth,
        ConfiguracionTienda $config
    ) {
        parent::__construct($config);
    }

    public function proteger(): void
    {
        $this->auth->requiereStaff();
    }

    public function dashboard(): array
    {
        return $this->admin->obtenerResumenDashboard();
    }

    public function productos(): array
    {
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id'], $_FILES['foto'])) {
            try {
                $this->validarCsrf();
                $this->admin->actualizarImagenProducto((int)$_POST['producto_id'], $_FILES['foto']);
                $mensaje = 'Imagen actualizada correctamente.';
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        $categorias = $this->admin->obtenerCategorias();
        $catActiva = (int)($_GET['cat'] ?? ($categorias[0]?->getId() ?? 1));
        $productos = $this->admin->obtenerProductosPorCategoria($catActiva);

        return compact('mensaje', 'error', 'categorias', 'catActiva', 'productos');
    }

    public function almacen(): array
    {
        return [
            'productos' => $this->admin->obtenerProductosEnAlmacen(),
        ];
    }

    public function stock(): array
    {
        $mensaje = null;
        $error = null;
        $catActiva = (int)($_GET['cat'] ?? 1);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                $uid = $this->auth->usuarioActualId();
                if (isset($_POST['deshacer'])) {
                    $this->admin->deshacerUltimoAjuste();
                    $this->flash('info', 'Se revirtió (deshizo) el último ajuste de stock correctamente.');
                } elseif (isset($_POST['producto_id'], $_POST['delta'])) {
                    $this->admin->ajustarStock((int)$_POST['producto_id'], (int)$_POST['delta'], $uid);
                    $this->flash('success', 'Stock actualizado y registrado en Kardex.');
                }
                $this->redirigir('stock.php?cat=' . $catActiva);
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        $categorias = $this->admin->obtenerCategorias();
        if (!isset($_GET['cat']) && !empty($categorias)) {
            $catActiva = (int)$categorias[0]->getId();
        }
        $productos = $this->admin->obtenerProductosPorCategoria($catActiva);

        return [
            'categorias'          => $categorias,
            'catActiva'           => $catActiva,
            'productos'           => $productos,
            'puedeDeshacer'       => $this->admin->puedeDeshacerAjuste(),
            'descripcionDeshacer' => $this->admin->descripcionUltimoDeshacer(),
            'historialComandos'   => $this->admin->obtenerHistorialComandos(),
            'flashes'             => $this->consumirFlashes(),
            'error'               => $error,
            'mensaje'             => $mensaje,
        ];
    }

    public function registrar(): array
    {
        $esNuevo = (($_GET['tipo'] ?? '') === 'nuevo');
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                $prod = $this->admin->registrarProducto(
                    $_POST,
                    $_FILES['foto'] ?? null,
                    $this->auth->usuarioActualId()
                );
                $mensaje = sprintf("Componente '%s' [%s] registrado correctamente.", $prod->getNombre(), $prod->getSku());
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'esNuevo'    => $esNuevo,
            'categorias' => $this->admin->obtenerCategorias(),
            'marcas'     => $this->admin->obtenerMarcas(),
            'mensaje'    => $mensaje,
            'error'      => $error,
        ];
    }

    public function ofertas(): array
    {
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                $idProd = (int)($_POST['producto_id'] ?? 0);
                $accion = (string)($_POST['accion'] ?? '');
                $uid = $this->auth->usuarioActualId();
                $moneda = $this->config->obtener('moneda', 'S/');

                if ($accion === 'play') {
                    $pct = (int)($_POST['porcentaje'] ?? 10);
                    $nuevo = $this->admin->activarOferta($idProd, $pct, $uid);
                    $mensaje = sprintf('Oferta del %d%% activada (%s %s).', $pct, $moneda, number_format($nuevo, 2));
                } elseif ($accion === 'stop') {
                    $this->admin->detenerOferta($idProd, $uid);
                    $mensaje = 'Oferta detenida. El producto volvió a su precio normal.';
                }
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'productos' => $this->admin->obtenerProductosEnAlmacen(),
            'mensaje'   => $mensaje,
            'error'     => $error,
        ];
    }

    public function combos(): array
    {
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                if (isset($_POST['eliminar_id'])) {
                    $this->admin->eliminarBanner((int)$_POST['eliminar_id']);
                    $mensaje = 'Combo eliminado correctamente.';
                } else {
                    $_POST['posicion'] = 'combo_doble';
                    $this->admin->crearBanner($_POST, $_FILES['imagen'] ?? null);
                    $mensaje = 'Nuevo combo publicado en portada.';
                }
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'combos'  => $this->admin->obtenerBannersPorPosicion('combo_doble'),
            'mensaje' => $mensaje,
            'error'   => $error,
        ];
    }

    public function banners(): array
    {
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                if (isset($_POST['eliminar_id'])) {
                    $this->admin->eliminarBanner((int)$_POST['eliminar_id']);
                    $mensaje = 'Banner eliminado correctamente.';
                } elseif (isset($_POST['alternar_id'])) {
                    $this->admin->alternarEstadoBanner((int)$_POST['alternar_id']);
                    $mensaje = 'Estado del banner actualizado.';
                } else {
                    $this->admin->crearBanner($_POST, $_FILES['imagen'] ?? null);
                    $mensaje = 'Banner publicado correctamente.';
                }
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        return [
            'banners' => $this->admin->obtenerTodosBanners(),
            'mensaje' => $mensaje,
            'error'   => $error,
        ];
    }

    public function pedidos(): array
    {
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->validarCsrf();
                $uid = $this->auth->usuarioActualId();
                $accion = (string)($_POST['accion'] ?? '');

                if ($accion === 'estado_pedido') {
                    $estado = EstadoPedido::from((string)$_POST['estado']);
                    $pedido = $this->admin->cambiarEstadoPedido((int)$_POST['pedido_id'], $estado, $uid);
                    $mensaje = sprintf('Pedido %s actualizado a "%s".', $pedido->getCodigoPedido(), $estado->etiqueta());
                } elseif ($accion === 'verificar_pago') {
                    $aprobar = ((string)($_POST['decision'] ?? '')) === 'aprobar';
                    $this->admin->verificarPago((int)$_POST['pago_id'], $aprobar, $_POST['observacion'] ?? null, $uid);
                    $mensaje = $aprobar ? 'Pago verificado y pedido marcado como Pagado.' : 'Pago marcado como Rechazado.';
                }
            } catch (AppException | \ValueError $e) {
                $error = $e->getMessage();
            }
        }

        $filtroEstado = trim((string)($_GET['estado'] ?? ''));

        return [
            'pedidos'      => $this->admin->obtenerPedidos($filtroEstado !== '' ? $filtroEstado : null),
            'filtroEstado' => $filtroEstado,
            'mensaje'      => $mensaje,
            'error'        => $error,
        ];
    }

    public function escaner(): array
    {
        $codigo = trim((string)($_GET['codigo'] ?? $_POST['codigo'] ?? ''));
        $producto = null;
        $mensaje = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['producto_id'], $_POST['delta'])) {
            try {
                $this->validarCsrf();
                $nuevo = $this->admin->ajustarStock(
                    (int)$_POST['producto_id'],
                    (int)$_POST['delta'],
                    $this->auth->usuarioActualId(),
                    'Ajuste rápido desde Escáner de Código de Barras'
                );
                $mensaje = sprintf('Stock actualizado correctamente. Nuevo stock: %d unidades.', $nuevo);
            } catch (AppException $e) {
                $error = $e->getMessage();
            }
        }

        if ($codigo !== '') {
            $producto = $this->admin->buscarPorCodigoEscaner($codigo);
            if ($producto === null) {
                $error = sprintf('No se encontró ningún producto con código de barras o SKU "%s".', $codigo);
            }
        }

        return compact('codigo', 'producto', 'mensaje', 'error');
    }

    public function auditoria(): array
    {
        return [
            'kardex'       => $this->admin->obtenerKardexReciente(100),
            'auditoria'    => $this->admin->obtenerAuditoriaReciente(100),
            'observadores' => $this->admin->obtenerResumenDashboard()['observadores'],
            'comandos'     => $this->admin->obtenerHistorialComandos(),
        ];
    }
}
