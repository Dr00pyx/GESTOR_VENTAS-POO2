<?php
declare(strict_types=1);

namespace App\Core;

use App\Excepciones\ValidacionException;
use App\Patrones\Command\Comandos\AjustarStockCommand;
use App\Patrones\Command\ComandoReversibleInterface;
use App\Patrones\Command\InvocadorComandos;
use App\Patrones\Facade\AdminFacade;
use App\Patrones\Facade\TiendaFacade;
use App\Patrones\Observer\GestorEventos;
use App\Patrones\Observer\Observadores\AlertaStockBajoObserver;
use App\Patrones\Observer\Observadores\AuditoriaObserver;
use App\Patrones\Observer\Observadores\KardexInventarioObserver;
use App\Patrones\Observer\Observadores\LogArchivoObserver;
use App\Repositorios\AuditoriaRepository;
use App\Repositorios\BannerRepository;
use App\Repositorios\CarritoRepository;
use App\Repositorios\CategoriaRepository;
use App\Repositorios\MarcaRepository;
use App\Repositorios\MetodoPagoRepository;
use App\Repositorios\MovimientoInventarioRepository;
use App\Repositorios\PagoRepository;
use App\Repositorios\PedidoRepository;
use App\Repositorios\ProductoRepository;
use App\Repositorios\PromocionRepository;
use App\Repositorios\UsuarioRepository;
use App\Servicios\AutenticacionService;
use App\Servicios\GestorArchivos;
use App\Controladores\AdminController;
use App\Controladores\AuthController;
use App\Controladores\CarritoController;
use App\Controladores\TiendaController;

/**
 * Contenedor de Inyección de Dependencias y cableado central de Patrones de Diseño.
 */
final class ContenedorServicios
{
    private ?GestorEventos $eventos = null;
    private ?InvocadorComandos $invocador = null;
    private ?TiendaFacade $tiendaFacade = null;
    private ?AdminFacade $adminFacade = null;
    private ?AutenticacionService $authService = null;

    public function __construct(
        private readonly string $raizProyecto
    ) {
    }

    public function conexion(): ConexionBD
    {
        return ConexionBD::obtenerInstancia();
    }

    public function config(): ConfiguracionTienda
    {
        return ConfiguracionTienda::obtenerInstancia();
    }

    public function productoRepo(): ProductoRepository { return new ProductoRepository($this->conexion()); }
    public function categoriaRepo(): CategoriaRepository { return new CategoriaRepository($this->conexion()); }
    public function marcaRepo(): MarcaRepository { return new MarcaRepository($this->conexion()); }
    public function bannerRepo(): BannerRepository { return new BannerRepository($this->conexion()); }
    public function promocionRepo(): PromocionRepository { return new PromocionRepository($this->conexion()); }
    public function carritoRepo(): CarritoRepository { return new CarritoRepository($this->conexion()); }
    public function metodoPagoRepo(): MetodoPagoRepository { return new MetodoPagoRepository($this->conexion()); }
    public function pedidoRepo(): PedidoRepository { return new PedidoRepository($this->conexion()); }
    public function pagoRepo(): PagoRepository { return new PagoRepository($this->conexion()); }
    public function usuarioRepo(): UsuarioRepository { return new UsuarioRepository($this->conexion()); }
    public function movimientoRepo(): MovimientoInventarioRepository { return new MovimientoInventarioRepository($this->conexion()); }
    public function auditoriaRepo(): AuditoriaRepository { return new AuditoriaRepository($this->conexion()); }

    public function gestorArchivos(): GestorArchivos
    {
        return new GestorArchivos(
            $this->raizProyecto . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'img',
            'public/img'
        );
    }

    public function eventos(): GestorEventos
    {
        if ($this->eventos === null) {
            $gestor = new GestorEventos();
            $gestor->adjuntar(new AuditoriaObserver($this->auditoriaRepo()));
            $gestor->adjuntar(new KardexInventarioObserver($this->movimientoRepo()));
            $gestor->adjuntar(new AlertaStockBajoObserver($this->raizProyecto . '/storage/logs/stock_bajo.log'));
            $gestor->adjuntar(new LogArchivoObserver($this->raizProyecto . '/storage/logs/eventos.log'));
            $this->eventos = $gestor;
        }
        return $this->eventos;
    }

    public function invocador(): InvocadorComandos
    {
        if ($this->invocador === null) {
            $inv = new InvocadorComandos();
            $inv->definirRehidratador(function (string $clase, array $memento): ComandoReversibleInterface {
                if ($clase === AjustarStockCommand::class) {
                    return new AjustarStockCommand(
                        $this->conexion(),
                        $this->productoRepo(),
                        $this->eventos(),
                        (int)$memento['producto_id'],
                        (int)$memento['delta'],
                        isset($memento['usuario_id']) ? (int)$memento['usuario_id'] : null,
                        (string)($memento['motivo'] ?? 'Ajuste manual')
                    );
                }
                throw new ValidacionException('El comando reversible solicitado no está soportado.');
            });
            $this->invocador = $inv;
        }
        return $this->invocador;
    }

    public function authService(): AutenticacionService
    {
        if ($this->authService === null) {
            $this->authService = new AutenticacionService($this->usuarioRepo(), $this->eventos());
        }
        return $this->authService;
    }

    public function tiendaFacade(): TiendaFacade
    {
        if ($this->tiendaFacade === null) {
            $this->tiendaFacade = new TiendaFacade(
                $this->conexion(),
                $this->config(),
                $this->categoriaRepo(),
                $this->marcaRepo(),
                $this->bannerRepo(),
                $this->productoRepo(),
                $this->promocionRepo(),
                $this->carritoRepo(),
                $this->metodoPagoRepo(),
                $this->pedidoRepo(),
                $this->pagoRepo(),
                $this->invocador(),
                $this->eventos()
            );
        }
        return $this->tiendaFacade;
    }

    public function adminFacade(): AdminFacade
    {
        if ($this->adminFacade === null) {
            $this->adminFacade = new AdminFacade(
                $this->conexion(),
                $this->productoRepo(),
                $this->categoriaRepo(),
                $this->marcaRepo(),
                $this->bannerRepo(),
                $this->pedidoRepo(),
                $this->pagoRepo(),
                $this->movimientoRepo(),
                $this->auditoriaRepo(),
                $this->gestorArchivos(),
                $this->invocador(),
                $this->eventos()
            );
        }
        return $this->adminFacade;
    }

    public function tiendaController(): TiendaController
    {
        return new TiendaController($this->tiendaFacade(), $this->config());
    }

    public function carritoController(): CarritoController
    {
        return new CarritoController($this->tiendaFacade(), $this->config());
    }

    public function authController(): AuthController
    {
        return new AuthController($this->authService(), $this->config());
    }

    public function adminController(): AdminController
    {
        return new AdminController($this->adminFacade(), $this->authService(), $this->config());
    }
}
