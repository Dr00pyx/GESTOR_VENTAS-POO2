# Arquitectura POO2 y Patrones de Diseño — CyberCore Hardware

## 1. Pilares de Programación Orientada a Objetos (POO2)
- **Autocarga PSR-4 sin dependencias externas:** `src/Autoloader.php` registra el namespace `App\` hacia `src/`.
- **Encapsulamiento e invariantes:** Las entidades en `src/Dominio/Entidades/` protegen sus propiedades privadas y validan reglas de negocio (por ejemplo, `Producto::descontarStock()`, `Producto::aplicarDescuentoPorcentaje()`, `Pedido::cambiarEstado()`).
- **Clases Abstractas e Interfaces:**
  - `EntidadBase`, `RepositorioBase`, `ControladorBase`, `ComandoAbstracto`, `EventoBase`, `AppException`.
  - `RepositorioInterface`, `ObservadorInterface`, `SujetoInterface`, `EventoDominioInterface`, `EstrategiaDescuentoInterface`, `EstrategiaPagoInterface`, `EstrategiaEnvioInterface`, `ComandoInterface`, `ComandoReversibleInterface`.
- **Enums Tipados (PHP 8.1+):** `EstadoPedido` (incluye máquina de estados `transicionesPermitidas()`), `EstadoPago`, `TipoEntrega`, `TipoMovimientoStock`, `RolUsuario`.
- **Traits:** `SanitizableTrait` y `AuditableTrait`.

## 2. Jerarquía Completa de Excepciones (`src/Excepciones/`)
- `AppException` *(abstracta base con código HTTP y contexto)*
  - `BaseDeDatosException` (envuelve `PDOException` evitando exponer SQL o credenciales)
  - `ValidacionException` (errores de entrada HTTP 422)
  - `AutenticacionException` (credenciales inválidas HTTP 401)
  - `AutorizacionException` (permisos insuficientes o token CSRF inválido HTTP 403)
  - `EntidadNoEncontradaException` (HTTP 404)
  - `StockInsuficienteException` (HTTP 409 con stock solicitado vs disponible)
  - `CuponInvalidoException` (HTTP 422)
  - `ArchivoInvalidoException` (validación MIME real con `finfo` HTTP 422)
  - `PagoException` (errores de pago HTTP 422)
  - `EstadoInvalidoException` (transiciones inválidas de pedido HTTP 409)
- **Manejador Global (`src/Core/ManejadorExcepciones.php`):** Convierte errores PHP en `ErrorException`, registra trazas en `storage/logs/app.log` y responde en JSON para AJAX o HTML seguro para navegador.

## 3. Patrones de Diseño Implementados

| Patrón | Ubicación | Propósito real en la tienda |
|---|---|---|
| **Singleton** | `src/Core/ConexionBD.php`, `src/Core/ConfiguracionTienda.php` | Única conexión `PDO` transaccional y caché global de configuración. |
| **Repository** | `src/Repositorios/*` | Aísla todas las consultas SQL preparadas de la lógica y vistas. |
| **Observer** | `src/Patrones/Observer/` | `GestorEventos` notifica a `AuditoriaObserver`, `KardexInventarioObserver`, `AlertaStockBajoObserver` y `LogArchivoObserver`. |
| **Strategy** | `src/Patrones/Strategy/` | 3 familias intercambiables: **Descuento** (`SinDescuento`, `CuponPorcentaje`, `DescuentoPorVolumen`), **Envío** (`RecojoEnTienda`, `EnvioDomicilio`) y **Pago** (`PagoYapePlin`, `PagoTransferencia`, `PagoTarjeta`, `PagoContraEntrega`). |
| **Factory Method** | `FabricaEstrategiaPago`, `FabricaEstrategiaEnvio` | Instancian dinámicamente la estrategia concreta según método de pago o entrega. |
| **Command (+ Memento)** | `src/Patrones/Command/` | Encapsula acciones (`ProcesarPedidoCommand`, `AjustarStockCommand` con soporte **Deshacer**, `CambiarEstadoPedidoCommand`, `ActivarOfertaCommand`, etc.) ejecutadas vía `InvocadorComandos`. |
| **Builder** | `src/Patrones/Builder/` | `PedidoBuilder` arma pedidos complejos; `FiltroCatalogoBuilder` arma filtros del catálogo. |
| **Facade** | `src/Patrones/Facade/` | `TiendaFacade` y `AdminFacade` exponen una API limpia a los controladores. |
| **DI Container** | `src/Core/ContenedorServicios.php` | Inyecta y conecta repositorios, observadores, comandos y controladores. |
