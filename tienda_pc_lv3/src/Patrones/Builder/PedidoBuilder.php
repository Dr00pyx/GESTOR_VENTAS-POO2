<?php
declare(strict_types=1);

namespace App\Patrones\Builder;

use App\Dominio\Entidades\Pedido;
use App\Dominio\Entidades\PedidoDetalle;
use App\Dominio\Entidades\Producto;
use App\Dominio\Entidades\Promocion;
use App\Enums\EstadoPedido;
use App\Enums\TipoEntrega;
use App\Excepciones\ValidacionException;
use App\Patrones\Strategy\Descuento\ContextoCalculadoraDescuento;
use App\Patrones\Strategy\Envio\EstrategiaEnvioInterface;
use App\Patrones\Strategy\Envio\RecojoEnTiendaStrategy;

/**
 * Patrón Builder: construye paso a paso un Pedido íntegro con sus líneas de detalle,
 * descuentos por Strategy y costo de envío.
 */
final class PedidoBuilder
{
    private ?int $usuarioId = null;
    private string $clienteNombre = '';
    private ?string $clienteDocumento = null;
    private string $clienteTelefono = '';
    private ?string $clienteCorreo = null;
    private TipoEntrega $tipoEntrega = TipoEntrega::RecojoTienda;
    private ?string $direccionEnvio = null;
    private ?Promocion $cupon = null;
    private ?string $notas = null;

    /** @var list<array{producto: Producto, cantidad: int}> */
    private array $items = [];

    private ?ContextoCalculadoraDescuento $calculadoraDescuento = null;
    private ?EstrategiaEnvioInterface $estrategiaEnvio = null;

    public static function iniciar(): self
    {
        return new self();
    }

    public function paraUsuario(?int $usuarioId): self
    {
        $this->usuarioId = $usuarioId;
        return $this;
    }

    public function conCliente(
        string $nombre,
        string $telefono,
        ?string $documento = null,
        ?string $correo = null
    ): self {
        $this->clienteNombre    = trim($nombre);
        $this->clienteTelefono  = trim($telefono);
        $this->clienteDocumento = $documento !== null && trim($documento) !== '' ? trim($documento) : null;
        $this->clienteCorreo    = $correo !== null && trim($correo) !== '' ? trim($correo) : null;
        return $this;
    }

    public function conEntrega(TipoEntrega $tipoEntrega, ?string $direccionEnvio): self
    {
        $this->tipoEntrega    = $tipoEntrega;
        $this->direccionEnvio = $direccionEnvio !== null && trim($direccionEnvio) !== ''
            ? trim($direccionEnvio)
            : ($tipoEntrega === TipoEntrega::RecojoTienda ? 'Recojo en Sede Central' : null);
        return $this;
    }

    public function conCupon(?Promocion $cupon): self
    {
        $this->cupon = $cupon;
        return $this;
    }

    public function conNotas(?string $notas): self
    {
        $this->notas = $notas;
        return $this;
    }

    public function agregarProducto(Producto $producto, int $cantidad): self
    {
        if ($cantidad <= 0) {
            throw new ValidacionException('La cantidad de un componente en el pedido debe ser mayor a cero.');
        }
        $this->items[] = ['producto' => $producto, 'cantidad' => $cantidad];
        return $this;
    }

    public function conCalculadoraDescuento(ContextoCalculadoraDescuento $calculadora): self
    {
        $this->calculadoraDescuento = $calculadora;
        return $this;
    }

    public function conEstrategiaEnvio(EstrategiaEnvioInterface $estrategia): self
    {
        $this->estrategiaEnvio = $estrategia;
        return $this;
    }

    public function construir(): Pedido
    {
        if ($this->clienteNombre === '' || $this->clienteTelefono === '') {
            throw new ValidacionException('El nombre completo y el teléfono de contacto son obligatorios.');
        }
        if (empty($this->items)) {
            throw new ValidacionException('No se puede generar un pedido con el carrito vacío.');
        }

        $estrategiaEnvio = $this->estrategiaEnvio ?? new RecojoEnTiendaStrategy();
        $estrategiaEnvio->validarDatos($this->direccionEnvio);

        $detalles = [];
        $subtotal = 0.0;
        $totalUnidades = 0;

        foreach ($this->items as $item) {
            $producto = $item['producto'];
            $cantidad = $item['cantidad'];
            $precioUnit = $producto->obtenerPrecioFinal();
            $subLinea = round($precioUnit * $cantidad, 2);

            $subtotal += $subLinea;
            $totalUnidades += $cantidad;

            $detalles[] = new PedidoDetalle(
                null,
                null,
                (int)$producto->getId(),
                $cantidad,
                $precioUnit,
                $subLinea,
                $producto->getNombre(),
                $producto->getSku(),
                $producto->getImagen()
            );
        }

        $subtotal = round($subtotal, 2);
        $calculadora = $this->calculadoraDescuento ?? ContextoCalculadoraDescuento::seleccionarAutomatica($this->cupon, $totalUnidades);
        $descuento = min($subtotal, $calculadora->calcular($subtotal, $totalUnidades, $this->cupon));

        $baseEnvio = max(0.0, $subtotal - $descuento);
        $costoEnvio = $estrategiaEnvio->calcularCosto($baseEnvio);
        $total = round($baseEnvio + $costoEnvio, 2);

        $codigoPedido = 'PED-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        return new Pedido(
            null,
            $codigoPedido,
            $this->usuarioId,
            $this->clienteNombre,
            $this->clienteDocumento,
            $this->clienteTelefono,
            $this->clienteCorreo,
            $this->tipoEntrega,
            $this->direccionEnvio,
            $this->cupon?->getCodigoCupon(),
            $subtotal,
            $descuento,
            $costoEnvio,
            $total,
            EstadoPedido::Pendiente,
            $this->notas,
            null,
            $detalles
        );
    }
}
