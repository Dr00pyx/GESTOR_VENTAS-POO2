-- ============================================================================
-- BASE DE DATOS COMERCIAL COMPLETA (POO2): TIENDA DE COMPONENTES DE PC
-- Compatible 100% con HeidiSQL, XAMPP (MariaDB 10.4+) y MySQL 8.0
-- Incluye: 15 Tablas InnoDB + 3 Vistas SQL + Índices + 60 Productos + Historial
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Script para Hosting Compartido / cPanel / phpMyAdmin (Importar dentro de tu BD ya creada)
DROP VIEW IF EXISTS vista_alertas_stock, vista_resumen_pedidos, vista_catalogo_productos;
DROP TABLE IF EXISTS movimientos_inventario, pagos, pedido_detalles, pedidos, metodos_pago, carrito, promociones, productos, marcas, categorias, banners, auditoria, usuarios, roles, configuracion;

-- 1. Configuración general de la tienda
CREATE TABLE configuracion (
    clave VARCHAR(50) PRIMARY KEY,
    valor TEXT NOT NULL,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Roles de usuario
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    nivel INT NOT NULL DEFAULT 1,
    descripcion VARCHAR(180) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Usuarios (Administradores, Vendedores y Clientes)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    nombre_completo VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NULL,
    telefono VARCHAR(30) NULL,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Auditoría del sistema (Alimentada automáticamente por AuditoriaObserver)
CREATE TABLE auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    entidad VARCHAR(60) NOT NULL DEFAULT 'Sistema',
    entidad_id INT NULL,
    accion VARCHAR(100) NOT NULL,
    detalle TEXT NULL,
    ip_origen VARCHAR(45) NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_entidad (entidad, entidad_id),
    INDEX idx_auditoria_fecha (fecha),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Banners Promocionales (Hero Slider + Banners Dobles de Combos)
CREATE TABLE banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    posicion ENUM('slider_principal', 'combo_doble') NOT NULL,
    etiqueta VARCHAR(80) NULL,
    titulo VARCHAR(150) NOT NULL,
    subtitulo VARCHAR(255) NULL,
    precio_destacado DECIMAL(10, 2) NULL,
    imagen VARCHAR(255) NOT NULL,
    enlace VARCHAR(255) DEFAULT 'productos.php',
    orden INT DEFAULT 1,
    activo TINYINT(1) DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_banners_posicion_activo (posicion, activo, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Categorías de Hardware (12 categorías)
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NULL,
    icono VARCHAR(50) DEFAULT 'bi-cpu',
    descripcion VARCHAR(255) NULL,
    orden INT DEFAULT 1,
    activo TINYINT(1) DEFAULT 1,
    INDEX idx_categorias_activo_orden (activo, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Marcas / Fabricantes (22 marcas)
CREATE TABLE marcas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Productos y Combos de Hardware
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    marca_id INT NOT NULL,
    codigo_barras VARCHAR(50) NULL UNIQUE,
    sku VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(180) NOT NULL,
    modelo VARCHAR(100) NULL,
    color VARCHAR(50) NOT NULL DEFAULT 'Negro',
    ventiladores VARCHAR(80) NULL,
    especificaciones TEXT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    precio_oferta DECIMAL(10, 2) NULL,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    ventas_totales INT NOT NULL DEFAULT 0,
    es_nuevo TINYINT(1) NOT NULL DEFAULT 0,
    destacado TINYINT(1) NOT NULL DEFAULT 0,
    imagen VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    CONSTRAINT fk_productos_marca FOREIGN KEY (marca_id) REFERENCES marcas(id),
    INDEX idx_productos_oferta (precio_oferta),
    INDEX idx_productos_ventas (ventas_totales),
    INDEX idx_productos_nuevo (es_nuevo),
    INDEX idx_productos_stock (stock, activo),
    INDEX idx_productos_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Promociones y Cupones
CREATE TABLE promociones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(120) NOT NULL,
    codigo_cupon VARCHAR(30) NULL UNIQUE,
    porcentaje_descuento INT NOT NULL,
    monto_minimo DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Carrito Persistente en Base de Datos
CREATE TABLE carrito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    usuario_id INT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    agregado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_carrito_session_prod (session_id, producto_id),
    CONSTRAINT fk_carrito_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    CONSTRAINT fk_carrito_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Métodos de Pago (Con código simbólico para FabricaEstrategiaPago)
CREATE TABLE metodos_pago (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    instrucciones TEXT NULL,
    numero_cuenta VARCHAR(120) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Pedidos / Órdenes
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_pedido VARCHAR(25) NOT NULL UNIQUE,
    usuario_id INT NULL,
    cliente_nombre VARCHAR(120) NOT NULL,
    cliente_documento VARCHAR(20) NULL,
    cliente_telefono VARCHAR(30) NOT NULL,
    cliente_correo VARCHAR(120) NULL,
    tipo_entrega ENUM('recojo_tienda', 'envio_domicilio') NOT NULL DEFAULT 'recojo_tienda',
    direccion_envio TEXT NULL,
    cupon_codigo VARCHAR(30) NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    descuento DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    costo_envio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10, 2) NOT NULL,
    estado ENUM('pendiente', 'pagado', 'ensamblando', 'enviado', 'entregado', 'cancelado') NOT NULL DEFAULT 'pendiente',
    notas TEXT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pedidos_estado (estado),
    INDEX idx_pedidos_fecha (creado_en),
    CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Detalle de Pedidos
CREATE TABLE pedido_detalles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_detalles_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_detalles_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Pagos
CREATE TABLE pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    metodo_pago_id INT NOT NULL,
    monto DECIMAL(10, 2) NOT NULL,
    codigo_operacion VARCHAR(100) NULL,
    estado_pago ENUM('pendiente', 'verificado', 'rechazado') NOT NULL DEFAULT 'pendiente',
    observacion VARCHAR(255) NULL,
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verificado_en TIMESTAMP NULL,
    CONSTRAINT fk_pagos_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_pagos_metodo FOREIGN KEY (metodo_pago_id) REFERENCES metodos_pago(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Kardex / Movimientos de Inventario (Alimentado por KardexInventarioObserver)
CREATE TABLE movimientos_inventario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    usuario_id INT NULL,
    tipo ENUM('entrada_compra', 'salida_venta', 'ajuste_manual', 'devolucion_cancelacion') NOT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    referencia VARCHAR(60) NULL,
    observacion VARCHAR(255) NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mov_producto_fecha (producto_id, fecha),
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- VISTAS SQL (Consultables directamente desde HeidiSQL o reportes)
-- ============================================================================

CREATE OR REPLACE VIEW vista_catalogo_productos AS
SELECT
    p.id,
    p.codigo_barras,
    p.sku,
    p.nombre,
    p.modelo,
    p.color,
    c.nombre AS categoria,
    m.nombre AS marca,
    p.precio,
    p.precio_oferta,
    COALESCE(p.precio_oferta, p.precio) AS precio_final,
    CASE
        WHEN p.precio_oferta IS NOT NULL AND p.precio_oferta < p.precio
        THEN ROUND(((p.precio - p.precio_oferta) / p.precio) * 100)
        ELSE 0
    END AS porcentaje_descuento,
    p.stock,
    p.stock_minimo,
    (p.stock <= p.stock_minimo) AS alerta_stock_bajo,
    p.ventas_totales,
    p.es_nuevo,
    p.destacado,
    p.activo
FROM productos p
INNER JOIN categorias c ON p.categoria_id = c.id
INNER JOIN marcas m ON p.marca_id = m.id;

CREATE OR REPLACE VIEW vista_resumen_pedidos AS
SELECT
    pe.id,
    pe.codigo_pedido,
    pe.cliente_nombre,
    pe.cliente_telefono,
    pe.tipo_entrega,
    pe.subtotal,
    pe.descuento,
    pe.costo_envio,
    pe.total,
    pe.estado AS estado_pedido,
    mp.nombre AS metodo_pago,
    pg.codigo_operacion,
    pg.estado_pago,
    pe.creado_en
FROM pedidos pe
LEFT JOIN pagos pg ON pg.pedido_id = pe.id
LEFT JOIN metodos_pago mp ON mp.id = pg.metodo_pago_id;

CREATE OR REPLACE VIEW vista_alertas_stock AS
SELECT
    p.id,
    p.sku,
    p.codigo_barras,
    p.nombre,
    c.nombre AS categoria,
    m.nombre AS marca,
    p.stock,
    p.stock_minimo
FROM productos p
INNER JOIN categorias c ON p.categoria_id = c.id
INNER JOIN marcas m ON p.marca_id = m.id
WHERE p.activo = 1 AND p.stock <= p.stock_minimo
ORDER BY p.stock ASC, p.nombre ASC;

-- ============================================================================
-- INSERCIÓN MASIVA DE DATOS COMERCIALES
-- ============================================================================

INSERT INTO configuracion (clave, valor, descripcion) VALUES
('nombre_tienda', 'CyberCore Hardware Perú', 'Nombre comercial'),
('whatsapp', '51934580580', 'WhatsApp de ventas'),
('moneda', 'S/', 'Moneda local'),
('direccion', 'Av. Tecnológica 450, Lima / Arequipa / Juliaca', 'Sedes de atención'),
('correo_soporte', 'ventas@cybercore.pe', 'Correo comercial'),
('envio_costo', '20.00', 'Tarifa plana de envío a domicilio'),
('envio_gratis_desde', '1500.00', 'Envío gratis a partir de este monto'),
('stock_minimo_alerta', '5', 'Umbral de alerta de stock bajo');

INSERT INTO roles (nombre, nivel, descripcion) VALUES
('Administrador', 10, 'Acceso total al sistema, inventario, ventas y auditoría'),
('Vendedor', 5, 'Gestión de pedidos, catálogo y stock'),
('Cliente', 1, 'Compras y seguimiento de pedidos');

-- Clave inicial de demostración para todos los usuarios: 123456
-- (Se actualiza automáticamente a bcrypt en el primer inicio de sesión)
INSERT INTO usuarios (usuario, nombre_completo, correo, telefono, password, rol_id, activo) VALUES
('admin', 'Administrador General', 'admin@cybercore.pe', '934580580', 'SEED_SHA256:8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 1, 1),
('vendedor1', 'Carlos Mendoza (Ventas)', 'carlos@cybercore.pe', '951223344', 'SEED_SHA256:8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 2, 1),
('cliente1', 'Juan Pérez Mamani', 'juan.perez@gmail.com', '987654321', 'SEED_SHA256:8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 3, 1),
('cliente2', 'María Quispe Condori', 'maria.qc@gmail.com', '912345678', 'SEED_SHA256:8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', 3, 1);

INSERT INTO banners (posicion, etiqueta, titulo, subtitulo, precio_destacado, imagen, enlace, orden, activo) VALUES
('slider_principal', 'CAMPAÑA 2026', 'LLEGARON LAS NUEVAS RTX SERIE 40 Y RYZEN 9000', 'Envíos a todo el Perú y garantía oficial de fábrica en todos nuestros componentes.', NULL, 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?w=1400', 'productos.php?filtro=nuevo', 1, 1),
('slider_principal', 'OFERTAS DE TEMPORADA', 'ARMA TU SETUP GAMER CON HASTA 20% DE DESCUENTO', 'Paga con Visa, Mastercard, Yape, Plin o Transferencia Bancaria 100% segura.', NULL, 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=1400', 'productos.php?filtro=ofertas', 2, 1),
('combo_doble', 'RYZEN 5 5600GT + A520M + 16GB RAM + SSD 500GB', 'POTENCIA SIN LÍMITES', 'ARMA TU PC, SUPERA TUS LÍMITES • Incluye Case RGB + Fuente 600W', 1250.00, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=800', 'productos.php?categoria=12', 1, 1),
('combo_doble', 'RYZEN 5 5500 + RTX 3050 6GB + B550M + 16GB', 'JUEGA COMO UN PROFESIONAL', 'RENDIMIENTO EXTREMO EN 1080P • Incluye SSD NVMe 1TB + Case Gamer', 2325.00, 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=800', 'productos.php?categoria=12', 2, 1);

INSERT INTO categorias (nombre, slug, icono, descripcion, orden) VALUES
('Procesadores (CPU)', 'procesadores', 'bi-cpu', 'Procesadores AMD Ryzen e Intel Core', 1),
('Tarjetas Gráficas (GPU)', 'tarjetas-graficas', 'bi-gpu-card', 'Placas de video NVIDIA GeForce RTX y AMD Radeon', 2),
('Placas Madre (Motherboards)', 'placas-madre', 'bi-motherboard', 'Sockets AM4, AM5, LGA1700 y LGA1851', 3),
('Memorias RAM', 'memorias-ram', 'bi-memory', 'Módulos DDR4 y DDR5 de alto rendimiento', 4),
('Almacenamiento SSD / HDD', 'almacenamiento', 'bi-nvme', 'Unidades NVMe M.2 Gen4/Gen5, SATA y discos duros', 5),
('Fuentes de Poder (PSU)', 'fuentes-poder', 'bi-plug', 'Fuentes certificadas 80 Plus Bronze, Gold y Platinum', 6),
('Cases / Gabinetes', 'cases-gabinetes', 'bi-pc', 'Gabinetes ATX, Micro-ATX y panorámicos con vidrio templado', 7),
('Refrigeración', 'refrigeracion', 'bi-fan', 'Disipadores por aire, refrigeración líquida AIO y fans RGB', 8),
('Monitores Gamer', 'monitores', 'bi-display', 'Monitores IPS 144Hz, 180Hz, 240Hz y OLED', 9),
('Periféricos', 'perifericos', 'bi-mouse2', 'Teclados mecánicos, mouse gamer, audífonos y webcams', 10),
('Redes y Conectividad', 'redes', 'bi-router', 'Tarjetas Wi-Fi 6E/7, routers y adaptadores', 11),
('Combos y PCs Armadas', 'combos-pcs', 'bi-pc-display', 'Kits de actualización y computadoras listas para jugar', 12);

INSERT INTO marcas (nombre) VALUES
('AMD'), ('Intel'), ('NVIDIA'), ('ASUS'), ('MSI'), ('Gigabyte'), ('ASRock'),
('Corsair'), ('Kingston'), ('Samsung'), ('Western Digital'), ('DeepCool'),
('NZXT'), ('Logitech'), ('Razer'), ('LG'), ('AOC'), ('Cooler Master'),
('G.Skill'), ('Crucial'), ('Redragon'), ('TP-Link');

INSERT INTO metodos_pago (codigo, nombre, instrucciones, numero_cuenta) VALUES
('yape_plin', 'Yape / Plin', 'Escanea el QR o transfiere al número oficial y registra el código de operación.', '934 580 580 - CyberCore Hardware SAC'),
('transferencia', 'Transferencia Bancaria (BCP / Interbank / BBVA)', 'Depósito directo a nuestra cuenta corriente empresarial en Soles.', 'BCP: 191-98765432-0-12 | CCI: 00219100987654320125'),
('tarjeta', 'Tarjeta de Crédito / Débito (Visa / Mastercard / Diners)', 'Pago 100% seguro sin recargo adicional en web o POS.', 'Pasarela Segura CyberCore'),
('contra_entrega', 'Pago Contra Entrega / Recojo en Tienda', 'Cancela en efectivo o tarjeta al recoger en nuestras sedes.', 'Av. Tecnológica 450');

INSERT INTO promociones (titulo, codigo_cupon, porcentaje_descuento, monto_minimo, fecha_inicio, fecha_fin) VALUES
('Bono Bienvenida Gamer', 'CYBER10', 10, 100.00, '2025-01-01', '2030-12-31'),
('Descuento Armado Completo', 'SETUP15', 15, 1000.00, '2025-01-01', '2030-12-31'),
('Semana AMD Ryzen', 'RYZEN8', 8, 300.00, '2025-01-01', '2030-12-31');

-- ============================================================================
-- CATÁLOGO COMPLETO: 60 COMPONENTES Y COMBOS CON CÓDIGO DE BARRAS Y MODELO
-- ============================================================================
INSERT INTO productos (categoria_id, marca_id, codigo_barras, sku, nombre, modelo, color, ventiladores, especificaciones, precio, precio_oferta, stock, stock_minimo, ventas_totales, es_nuevo, destacado, imagen) VALUES
-- 1. PROCESADORES (IDs 1..7)
(1, 1, '7750900000001', 'CPU-AMD-5600GT', 'AMD Ryzen 5 5600GT con Gráficos Radeon', 'Ryzen 5 5600GT', 'Plata', 'Cooler Wraith Stealth', '6 Núcleos, 12 Hilos, hasta 4.6 GHz, Socket AM4, Incluye Cooler Wraith Stealth', 560.00, 499.00, 25, 5, 115, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT-21MlLZSd8xHe6R4fctJvqvhhR1F8bEKGUNwLaXFVlw&s=10'),
(1, 1, '7750900000002', 'CPU-AMD-5700X3D', 'AMD Ryzen 7 5700X3D', 'Ryzen 7 5700X3D', 'Plata', 'No incluye cooler', '8 Núcleos, 16 Hilos, 96MB Caché 3D V-Cache, Socket AM4, Ideal Gaming', 980.00, 895.00, 14, 5, 88, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQUPfoexiTIefjCNpq1HHiDjitEN_5d5ssc45LXtA_WPA&s'),
(1, 1, '7750900000003', 'CPU-AMD-7600X', 'AMD Ryzen 5 7600X', 'Ryzen 5 7600X', 'Plata', 'No incluye cooler', '6 Núcleos, 12 Hilos, hasta 5.3 GHz, Socket AM5, Arquitectura Zen 4', 940.00, 869.00, 18, 5, 74, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTOMSYgnyaW5sjNIxmURQE3x-pV2KSCB8sNaqMcJFNEfQ&s=10'),
(1, 1, '7750900000004', 'CPU-AMD-7800X3D', 'AMD Ryzen 7 7800X3D', 'Ryzen 7 7800X3D', 'Plata', 'No incluye cooler', '8 Núcleos, 16 Hilos, 104MB Caché Total, Socket AM5, Rey del Gaming', 1750.00, 1620.00, 9, 4, 96, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTfK7sLs1WYmc45FMYtOegudFcVpIQ17_y8I38MylPRlw&s=10'),
(1, 1, '7750900000005', 'CPU-AMD-9700X', 'AMD Ryzen 7 9700X Zen 5', 'Ryzen 7 9700X', 'Plata', 'No incluye cooler', '8 Núcleos, 16 Hilos, hasta 5.5 GHz, TDP 65W, Socket AM5', 1590.00, NULL, 11, 4, 21, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSh1sZ_6d19o-FHtnnSldYFvHzjhqIC74umUKQA4mz43g&s=10'),
(1, 2, '7750900000006', 'CPU-INT-12400F', 'Intel Core i5-12400F', 'Core i5-12400F', 'Azul/Plata', 'Cooler Laminar RM1', '6 Núcleos, 12 Hilos, hasta 4.4 GHz, Socket LGA1700, Incluye Cooler', 540.00, 485.00, 22, 5, 130, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRN1PX5pA0iGcrlsOyOg50RL-Z74vNvYo-u7WlC0FJ2fw&s=10'),
(1, 2, '7750900000007', 'CPU-INT-14700K', 'Intel Core i7-14700K', 'Core i7-14700K', 'Azul/Plata', 'No incluye cooler', '20 Núcleos (8P+12E), 28 Hilos, hasta 5.6 GHz, Desbloqueado LGA1700', 1690.00, 1580.00, 7, 4, 52, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQGtg5d_YEhSJ5g-eSyrkdYOZMouCI_XYuQFllHuJERjA&s=10'),

-- 2. TARJETAS GRÁFICAS (IDs 8..14)
(2, 5, '7750900000008', 'GPU-MSI-3050', 'MSI GeForce RTX 3050 Ventus 2X 6GB', 'RTX 3050 Ventus 2X', 'Negro', '2 Ventiladores', '6GB GDDR6, PCIe 4.0, HDMI + DisplayPort, Sin conector extra', 890.00, 829.00, 19, 5, 92, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSahlPK934NQa3ETKTdcMNfinxx28U-9kXfLeZ9umKWXw&s=10'),
(2, 4, '7750900000009', 'GPU-ASU-4060', 'ASUS Dual GeForce RTX 4060 OC 8GB', 'Dual RTX 4060 OC', 'Negro', '2 Ventiladores Axial-tech', '8GB GDDR6, DLSS 3, Ray Tracing, Doble Ventilador Axial-tech', 1390.00, 1299.00, 15, 5, 140, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSvNGPXRkhVKpr9JEvqvodOihyMMG_iJNn3e7GiBaFmtQ&s=10'),
(2, 6, '7750900000010', 'GPU-GIG-4060TI', 'Gigabyte GeForce RTX 4060 Ti Eagle OC 8GB', 'RTX 4060 Ti Eagle', 'Gris Oscuro', '3 Ventiladores WINDFORCE', '8GB GDDR6, Triple Ventilador WINDFORCE, Backplate metálico', 1780.00, 1690.00, 8, 4, 63, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcROAgkVSBsX7AfOMsTkqnjCtBYkl-dXcHYjFlV4U8rfww&s=10'),
(2, 4, '7750900000011', 'GPU-ASU-4070S', 'ASUS TUF Gaming RTX 4070 SUPER 12GB OC', 'TUF RTX 4070 SUPER', 'Negro/Gris', '3 Ventiladores Axial-tech', '12GB GDDR6X, DLSS 3.5, Componentes grado militar, Triple Fan', 2950.00, 2780.00, 5, 3, 45, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRstaX_CFe5XHF7ZsmsVsAMFBy3GlmKWRYb5TKvooKePA&s=10'),
(2, 5, '7750900000012', 'GPU-MSI-4070TIS', 'MSI Gaming X Slim RTX 4070 Ti SUPER 16GB', 'Gaming X Slim 4070 Ti S', 'Negro/RGB', '3 Ventiladores TORX 5.0', '16GB GDDR6X, 256-bit, Diseño delgado RGB, Ideal 4K', 3850.00, NULL, 4, 3, 18, 1, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQJrlB9oxekYUuwulA40DDauiSKQw1-yY2M1yhhRT3Cjg&s=10'),
(2, 6, '7750900000013', 'GPU-GIG-7600', 'Gigabyte Radeon RX 7600 Gaming OC 8GB', 'RX 7600 Gaming OC', 'Negro', '3 Ventiladores WINDFORCE', '8GB GDDR6, Arquitectura RDNA 3, Triple Ventilador', 1240.00, 1150.00, 10, 4, 58, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTingoT8rnSqql4RMvpp43qS8AInIwd7HX-kEsqy8EgTg&s=10'),
(2, 7, '7750900000014', 'GPU-ASR-7800XT', 'ASRock Challenger Radeon RX 7800 XT 16GB', 'Challenger RX 7800 XT', 'Negro', '2 Ventiladores Striped', '16GB GDDR6, 256-bit, Ideal Gaming 1440p Ultra', 2290.00, 2150.00, 6, 3, 37, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT4SGWi8LFF2YWYtQ7JAtXns4Uy7xVdJkVJHTzyTQmi6g&s=10'),

-- 3. PLACAS MADRE (IDs 15..20)
(3, 6, '7750900000015', 'MB-GIG-A520', 'Gigabyte A520M K V2 Micro-ATX', 'A520M K V2', 'Negro', 'Disipación pasiva VRM', 'Socket AM4, Soporta Ryzen 5000, 2x DDR4, 1x M.2 NVMe, GbE LAN', 295.00, 265.00, 30, 5, 160, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRXlGxESThcqTU-XE7AF678XWeQRW08ZZkEHQoES6gPgg&s=10'),
(3, 6, '7750900000016', 'MB-GIG-B550', 'Gigabyte B550M K Micro-ATX', 'B550M K', 'Negro', 'Disipación pasiva', 'Socket AM4, PCIe 4.0, 4x DDR4 hasta 4733MHz, Doble M.2', 390.00, 355.00, 24, 5, 112, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSKURxrQI7EJuqB4_p2qI1lQuhlc9q53oHiogbl2HuueA&s=10'),
(3, 5, '7750900000017', 'MB-MSI-B650T', 'MSI MAG B650 TOMAHAWK WIFI', 'MAG B650 TOMAHAWK', 'Negro Mate', 'Heatsink extendido M.2', 'Socket AM5, DDR5 hasta 7600MHz, Wi-Fi 6E, 3x M.2 con disipador', 920.00, 849.00, 11, 4, 68, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcScGNp40B8ORK4nvVKChQCGjy0tyQN0e8AjYSOg4W6nQFCTqTXcqHS1sM8&s=10'),
(3, 4, '7750900000018', 'MB-ASU-B650P', 'ASUS PRIME B650M-A WIFI II', 'PRIME B650M-A II', 'Plata/Negro', 'Heatsink VRM', 'Socket AM5, DDR5, Wi-Fi 6, PCIe 5.0 M.2, Aura Sync RGB', 690.00, 639.00, 14, 5, 54, 1, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTZcg3T7KqmH-inpIyTiQTR66LpMy4lSb1FNx-iOGBL5g&s=10'),
(3, 4, '7750900000019', 'MB-ASU-B760', 'ASUS TUF GAMING B760M-PLUS WIFI II', 'TUF B760M-PLUS II', 'Negro/Amarillo', 'Heatsink TUF', 'Socket LGA1700, DDR5, PCIe 5.0, Wi-Fi 6E, USB 3.2 Gen 2x2', 790.00, NULL, 9, 4, 41, 1, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQwNFZtnaCfh3skeNMQvI0yKkj1Mw5zMXhUgANVD45jnw&s=10'),
(3, 7, '7750900000020', 'MB-ASR-X870', 'ASRock X870 Pro RS WiFi AM5', 'X870 Pro RS WiFi', 'Blanco/Plata', 'Heatsink Aluminio XXL', 'Chipset X870 Nuevo, PCIe 5.0 GPU y M.2, USB4, Wi-Fi 7, Blanca', 1150.00, NULL, 5, 3, 12, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTvomxBG6idpXRvYIVnNdwX0Yp0z_o-iC-4C5Hq2G1WEQ&s=10'),

-- 4. MEMORIAS RAM (IDs 21..25)
(4, 9, '7750900000021', 'RAM-KIN-8D4', 'Kingston Fury Beast 8GB DDR4 3200MHz', 'KF432C16BB/8', 'Negro', 'Disipador aluminio', 'CL16, Disipador negro de perfil bajo, Plug N Play', 110.00, 95.00, 45, 8, 210, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQcpKimyGcQ5gMf69Y0KWZMUT51jbk05kn4Fu7n1jQXjw&s=10'),
(4, 9, '7750900000022', 'RAM-KIN-16D4', 'Kingston Fury Beast 16GB (2x8GB) DDR4 3200MHz', 'KF432C16BBK2/16', 'Negro', 'Disipador aluminio', 'Dual Channel, CL16, Compatible Intel XMP y AMD Ryzen', 210.00, 185.00, 32, 6, 175, 0, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRJRy_d8beZrD6kPEsDrjBXAOPxtUzPUmYDYrFJfWym9A&s=10'),
(4, 8, '7750900000023', 'RAM-COR-32D4', 'Corsair Vengeance LPX 32GB (2x16GB) DDR4 3600MHz', 'CMK32GX4M2D3600C18', 'Negro', 'Aluminio anodizado', 'CL18, Diseño aluminio anodizado negro', 340.00, 309.00, 16, 5, 67, 0, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQfg68R12_tHCvm5xLzNPuacst1Bp7ALdNb_SMSd-vbUA&s'),
(4, 8, '7750900000024', 'RAM-COR-32D5', 'Corsair Vengeance RGB 32GB (2x16GB) DDR5 6000MHz', 'CMH32GX5M2B6000Z30K', 'Negro RGB', 'Disipador RGB', 'CL30, 10 zonas RGB dinámicas, AMD EXPO e Intel XMP', 540.00, 489.00, 20, 5, 94, 1, 1, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSOI5_p58zRjpzu3C-W8jJC5TtXLQi2fJ_BmXc0OUmk8Q&s=10'),
(4, 19, '7750900000025', 'RAM-GSK-32D5', 'G.Skill Trident Z5 Neo RGB 32GB (2x16GB) DDR5', 'F5-6000J3038F16GX2', 'Negro Cepillado', 'Disipador RGB', '6000MHz CL30, Optimizado específicamente para AMD Ryzen AM5', 560.00, NULL, 12, 4, 49, 1, 0, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRSxLYTjw1zaRgMt2HpYHG7HbrkvebommKHKtV6xZ4DpA&s=10'),

-- 5. ALMACENAMIENTO SSD / HDD (IDs 26..31)
(5, 9, '7750900000026', 'SSD-KIN-500N', 'Kingston NV2 500GB M.2 2280 NVMe PCIe 4.0', 'SNV2S/500G', 'Azul/Negro', 'Perfil delgado M.2', 'Lectura hasta 3,500 MB/s, Bajo consumo y temperatura', 165.00, 145.00, 40, 8, 195, 0, 0, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),
(5, 9, '7750900000027', 'SSD-KIN-1TN', 'Kingston NV3 1TB M.2 NVMe PCIe 4.0', 'SNV3S/1000G', 'Negro/Azul', 'Perfil delgado M.2', 'Nueva generación hasta 6,000 MB/s de lectura', 275.00, 249.00, 35, 6, 148, 1, 1, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),
(5, 10, '7750900000028', 'SSD-SAM-990P', 'Samsung 990 PRO 1TB NVMe M.2 Gen4', 'MZ-V9P1T0B', 'Negro', 'Controlador Níquel', 'Lectura 7,450 MB/s, Escritura 6,900 MB/s, Controlador Níquel', 470.00, 429.00, 18, 5, 110, 0, 1, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),
(5, 11, '7750900000029', 'SSD-WD-SN850X', 'WD Black SN850X 2TB NVMe M.2 Gaming', 'WDS200T2X0E', 'Negro', 'M.2 2280', 'Lectura 7,300 MB/s, Modo Juego 2.0, Compatible PS5 y PC', 760.00, 699.00, 9, 4, 34, 1, 0, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),
(5, 20, '7750900000030', 'SSD-CRU-480S', 'Crucial BX500 480GB SSD SATA 2.5"', 'CT480BX500SSD1', 'Negro', 'Pasivo SATA 2.5', 'Velocidad 540 MB/s, Ideal para revivir laptops y PCs antiguas', 145.00, 129.00, 28, 6, 132, 0, 0, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),
(5, 11, '7750900000031', 'HDD-WD-2TB', 'Western Digital Blue 2TB 3.5" 7200RPM', 'WD20EZBX', 'Azul/Plata', '3.5 Pulgadas', 'Caché 256MB, SATA 6Gb/s, Almacenamiento masivo confiable', 260.00, NULL, 15, 5, 61, 0, 0, 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?w=600'),

-- 6. FUENTES DE PODER (IDs 32..36)
(6, 5, '7750900000032', 'PSU-MSI-650B', 'MSI MAG A650BN 650W 80 Plus Bronze', 'MAG A650BN', 'Negro', '1 Ventilador 120mm', 'Ventilador 120mm silencioso, Protecciones OCP/OVP/SCP', 250.00, 225.00, 26, 5, 142, 0, 1, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(6, 8, '7750900000033', 'PSU-COR-750B', 'Corsair CX750 750W 80 Plus Bronze', 'CX750', 'Negro', '1 Ventilador 120mm', 'Cableado negro mallado, Alta eficiencia energética', 340.00, 310.00, 17, 5, 79, 0, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(6, 8, '7750900000034', 'PSU-COR-850G', 'Corsair RM850e 850W 80 Plus Gold Modular', 'RM850e ATX 3.0', 'Negro', '1 Ventilador Zero RPM', 'ATX 3.0, Cable nativo PCIe 5.0 12VHPWR para RTX 4000', 560.00, 515.00, 12, 4, 65, 1, 1, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(6, 18, '7750900000035', 'PSU-CM-850W', 'Cooler Master MWE Gold 850 V2 Blanca', 'MWE Gold 850 V2 White', 'Blanco', '1 Ventilador HDB 120mm', 'Full Modular, 80 Plus Gold, Cables planos blancos', 590.00, NULL, 7, 3, 23, 1, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(6, 4, '7750900000036', 'PSU-ASU-1000G', 'ASUS TUF Gaming 1000W 80 Plus Gold ATX 3.0', 'TUF-GAMING-1000G', 'Negro', '1 Ventilador Axial-tech', 'Capacitores japoneses, Revestimiento protector PCB, Modular', 820.00, 760.00, 5, 3, 19, 1, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),

-- 7. CASES / GABINETES (IDs 37..41)
(7, 5, '7750900000037', 'CASE-MSI-100R', 'MSI MAG Forge 100R Mid-Tower', 'MAG Forge 100R', 'Negro', '3 Ventiladores ARGB', 'Vidrio Templado 4mm, 2 Ventiladores ARGB Frontales + 1 Trasero', 280.00, 249.00, 18, 5, 95, 0, 0, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),
(7, 12, '7750900000038', 'CASE-DEP-CH370', 'DeepCool CH370 Micro-ATX Blanco', 'CH370 WH', 'Blanco', '1 Ventilador 120mm', 'Panel frontal magnético de alto flujo de aire, Soporte GPU integrado', 265.00, 239.00, 14, 4, 58, 0, 0, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),
(7, 13, '7750900000039', 'CASE-NZX-H6', 'NZXT H6 Flow RGB Mid-Tower Negro', 'H6 Flow RGB', 'Negro', '3 Ventiladores RGB 120mm', 'Diseño panorámico tipo pecera doble cámara, 3 Fans RGB incluidos', 530.00, 489.00, 9, 4, 47, 1, 1, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),
(7, 8, '7750900000040', 'CASE-COR-3500X', 'Corsair 3500X ARGB Vidrio Templado', '3500X ARGB', 'Negro', '3 Ventiladores RS120 ARGB', 'Sin pilar frontal, 3 Ventiladores RS120 ARGB, Compatible placas reversas', 490.00, NULL, 8, 4, 29, 1, 1, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),
(7, 18, '7750900000041', 'CASE-CM-TD500', 'Cooler Master MasterBox TD500 Mesh V2', 'TD500 Mesh V2', 'Negro', '3 Ventiladores CF120 ARGB', 'Frontal poligonal 3D, 3 Ventiladores CF120 ARGB, USB-C frontal', 440.00, 399.00, 10, 4, 41, 0, 0, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),

-- 8. REFRIGERACIÓN (IDs 42..45)
(8, 12, '7750900000042', 'COOL-DEP-AK400', 'DeepCool AK400 Zero Dark Plus', 'AK400 Zero Dark+', 'Negro Mate', '2 Ventiladores 120mm PWM', 'Disipador aire negro mate, Doble ventilador 120mm, 4 Heatpipes', 175.00, 155.00, 22, 5, 104, 0, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(8, 12, '7750900000043', 'COOL-DEP-AK620', 'DeepCool AK620 Digital CPU Cooler', 'AK620 Digital', 'Negro LCD', '2 Ventiladores 120mm FDB', 'Doble torre, Pantalla digital de temperatura y uso CPU en tiempo real', 320.00, 285.00, 11, 4, 62, 1, 1, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(8, 5, '7750900000044', 'COOL-MSI-240R', 'MSI MAG CoreLiquid M240 Refrigeración Líquida', 'CoreLiquid M240', 'Negro ARGB', '2 Ventiladores 120mm ARGB', 'Radiador 240mm, Doble ventilador ARGB, Compatible AM5 y LGA1700', 380.00, 345.00, 13, 4, 51, 0, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(8, 13, '7750900000045', 'COOL-NZX-K360', 'NZXT Kraken 360 RGB Líquida con Pantalla LCD', 'Kraken 360 RGB', 'Negro LCD', '3 Ventiladores F120 RGB', 'Radiador 360mm, Pantalla LCD personalizable con GIFs y temperaturas', 890.00, NULL, 4, 3, 17, 1, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),

-- 9. MONITORES GAMER (IDs 46..50)
(9, 17, '7750900000046', 'MON-AOC-24G4', 'Monitor AOC 24G4 24" Fast IPS 180Hz', '24G4', 'Negro/Rojo', 'Panel Fast IPS', 'Full HD 1080p, 0.5ms MPRT, Base ergonómica regulable en altura', 640.00, 589.00, 16, 5, 87, 1, 1, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600'),
(9, 16, '7750900000047', 'MON-LG-24GS60', 'Monitor LG UltraGear 24" IPS 180Hz 1ms', '24GS60F-B', 'Negro', 'Panel IPS 180Hz', 'HDR10, AMD FreeSync y NVIDIA G-Sync Compatible, Sin bordes', 670.00, 615.00, 14, 5, 76, 1, 0, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600'),
(9, 16, '7750900000048', 'MON-LG-27GP850', 'Monitor LG UltraGear 27" QHD 2K 180Hz', '27GP850-B', 'Negro/Rojo', 'Panel Nano IPS', 'Panel Nano IPS, 2560x1440, 1ms GtG, DCI-P3 98%', 1250.00, 1140.00, 8, 4, 53, 0, 1, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600'),
(9, 4, '7750900000049', 'MON-ASU-27VG', 'ASUS TUF Gaming VG27AQ3A 27" 2K 180Hz', 'VG27AQ3A', 'Negro', 'Panel Fast IPS', 'Fast IPS, ELMB Sync, Altavoces integrados, 1ms', 1180.00, 1090.00, 7, 4, 39, 0, 0, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600'),
(9, 10, '7750900000050', 'MON-SAM-G6OLED', 'Samsung Odyssey G6 27" QD-OLED 360Hz 2K', 'LS27DG600SL', 'Plata Metálico', 'Disipación Pulsating', '0.03ms respuesta, Contraste infinito, Diseño metálico ultradelgado', 3290.00, 2990.00, 3, 2, 11, 1, 1, 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600'),

-- 10. PERIFÉRICOS Y REDES (IDs 51..56)
(10, 14, '7750900000051', 'PER-LOG-G305', 'Mouse Logitech G305 Lightspeed Inalámbrico', 'G305', 'Negro', 'N/A', 'Sensor HERO 12K DPI, 250 horas de batería, Ultra ligero 99g', 175.00, 149.00, 35, 8, 185, 0, 1, 'https://images.unsplash.com/photo-1527814050087-3793815479db?w=600'),
(10, 14, '7750900000052', 'PER-LOG-GPX2', 'Mouse Logitech G Pro X Superlight 2 Negro', 'PRO X Superlight 2', 'Negro', 'N/A', 'Sensor HERO 2 32,000 DPI, Switches híbridos, 60 gramos, USB-C', 620.00, 569.00, 10, 4, 59, 1, 1, 'https://images.unsplash.com/photo-1527814050087-3793815479db?w=600'),
(10, 21, '7750900000053', 'PER-RED-K630', 'Teclado Mecánico Redragon Dragonborn K630 60%', 'K630RGB', 'Negro RGB', 'N/A', 'Switches Brown táctiles intercambiables, Iluminación RGB, USB-C', 165.00, 139.00, 28, 6, 124, 0, 0, 'https://images.unsplash.com/photo-1595225476474-87563907a212?w=600'),
(10, 15, '7750900000054', 'PER-RAZ-BWV4', 'Teclado Mecánico Razer BlackWidow V4 X', 'BlackWidow V4 X', 'Negro Chroma', 'N/A', 'Switches Green táctiles, 6 teclas macro dedicadas, Razer Chroma RGB', 520.00, 479.00, 9, 4, 32, 1, 0, 'https://images.unsplash.com/photo-1595225476474-87563907a212?w=600'),
(10, 14, '7750900000055', 'PER-LOG-G435', 'Audífonos Logitech G435 Lightspeed Bluetooth', 'G435', 'Negro/Neón', 'N/A', 'Inalámbricos ultraligeros 165g, Doble micrófono integrado, Azul/Frambuesa', 290.00, 259.00, 19, 5, 84, 0, 0, 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?w=600'),
(11, 22, '7750900000056', 'RED-TPL-TX55E', 'Tarjeta PCIe Wi-Fi 6 + Bluetooth 5.2 TP-Link', 'Archer TX55E', 'Negro/Rojo', 'Disipador aluminio', 'Archer TX55E AX3000, Doble antena alta ganancia, Baja latencia gaming', 160.00, 139.00, 20, 5, 73, 0, 0, 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?w=600'),

-- 12. COMBOS Y PCS ARMADAS (IDs 57..60)
(12, 1, '7750900000057', 'PC-COMBO-5600GT', 'PC Gamer Potencia Sin Límites - Ryzen 5 5600GT', 'Combo 5600GT', 'Negro RGB', '4 Ventiladores ARGB', 'Ryzen 5 5600GT + Placa A520M + 16GB RAM 3200MHz + SSD NVMe 500GB + Case RGB 600W', 1350.00, 1250.00, 10, 3, 78, 0, 1, 'https://images.unsplash.com/photo-1587202372634-32705e3bf49c?w=600'),
(12, 1, '7750900000058', 'PC-COMBO-RTX3050', 'PC Gamer Juega Como Profesional - Ryzen 5 5500 + RTX 3050', 'Combo 5500-3050', 'Negro RGB', '4 Ventiladores ARGB', 'Ryzen 5 5500 + RTX 3050 6GB + Placa B550M + 16GB RAM + SSD 1TB + Fuente 650W Bronze', 2490.00, 2325.00, 7, 3, 54, 1, 1, 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=600'),
(12, 1, '7750900000059', 'PC-COMBO-RTX4060', 'PC Streamer Pro - Ryzen 7 5700X3D + RTX 4060 8GB', 'Combo 5700X3D-4060', 'Negro ARGB', 'Líquida 240mm + 3 Fans', 'Ryzen 7 5700X3D + RTX 4060 8GB + B550M + 32GB RAM + SSD 1TB NVMe + Líquida 240mm', 3890.00, 3650.00, 5, 2, 31, 1, 1, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600'),
(12, 2, '7750900000060', 'PC-COMBO-I5-4070S', 'PC Ultra 2K - Intel Core i5-14600K + RTX 4070 SUPER', 'Combo 14600K-4070S', 'Negro/Gris', 'Líquida 360mm + 3 Fans', 'Core i5-14600K + RTX 4070 SUPER 12GB + B760M WiFi + 32GB DDR5 + SSD 1TB Gen4 + 850W Gold', 5690.00, 5350.00, 4, 2, 19, 1, 0, 'https://images.unsplash.com/photo-1587202372775-e229f172b9d7?w=600');

-- ============================================================================
-- PEDIDOS HISTÓRICOS, PAGOS, KARDEX Y AUDITORÍA DE EJEMPLO
-- ============================================================================
INSERT INTO pedidos (codigo_pedido, usuario_id, cliente_nombre, cliente_documento, cliente_telefono, cliente_correo, tipo_entrega, direccion_envio, subtotal, descuento, costo_envio, total, estado) VALUES
('PED-2026-0001', 3, 'Juan Pérez Mamani', '71234567', '987654321', 'juan.perez@gmail.com', 'envio_domicilio', 'Jr. Lima 450, Puno', 1798.00, 0.00, 0.00, 1798.00, 'entregado'),
('PED-2026-0002', 4, 'María Quispe Condori', '74561230', '912345678', 'maria.qc@gmail.com', 'recojo_tienda', 'Recojo en Sede Central', 1250.00, 0.00, 0.00, 1250.00, 'pagado'),
('PED-2026-0003', NULL, 'Diego Huamán Flores', '45896321', '965432187', 'diego.hf@hotmail.com', 'envio_domicilio', 'Av. Ejército 820, Arequipa', 3029.00, 100.00, 0.00, 2929.00, 'ensamblando');

INSERT INTO pedido_detalles (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 9, 1, 1299.00, 1299.00),
(1, 1, 1, 499.00, 499.00),
(2, 57, 1, 1250.00, 1250.00),
(3, 11, 1, 2780.00, 2780.00),
(3, 27, 1, 249.00, 249.00);

INSERT INTO pagos (pedido_id, metodo_pago_id, monto, codigo_operacion, estado_pago, verificado_en) VALUES
(1, 1, 1798.00, 'YAPE-894512', 'verificado', NOW()),
(2, 2, 1250.00, 'BCP-00451298', 'verificado', NOW()),
(3, 1, 2929.00, 'PLIN-774125', 'pendiente', NULL);

INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, stock_anterior, stock_nuevo, referencia, observacion) VALUES
(9, 1, 'salida_venta', 1, 16, 15, 'PED-2026-0001', 'Venta inicial histórica'),
(1, 1, 'salida_venta', 1, 26, 25, 'PED-2026-0001', 'Venta inicial histórica'),
(57, 2, 'salida_venta', 1, 11, 10, 'PED-2026-0002', 'Venta inicial histórica'),
(11, 2, 'salida_venta', 1, 6, 5, 'PED-2026-0003', 'Venta inicial histórica');

INSERT INTO auditoria (usuario_id, entidad, entidad_id, accion, detalle, ip_origen) VALUES
(1, 'Sistema', NULL, 'SEED_INICIAL', 'Base de datos tienda_pc_db inicializada correctamente con arquitectura POO2.', '127.0.0.1'),
(1, 'Pedido', 1, 'PEDIDO_ENTREGADO', 'Pedido PED-2026-0001 marcado como entregado.', '127.0.0.1');

SET FOREIGN_KEY_CHECKS = 1;
