# CyberCore: Gestor de ventas de componentes de PC (POO2)

**Aplicación en línea:** https://cyber-core.infinityfree.io/

La versión final está en la carpeta `Cyber-Core/`. Las carpetas `tienda_pc`, `tienda_pc_v2` y `tienda_pc_lv3` son versiones anteriores que muestran la evolución del proyecto.

## Funciones
- Catálogo, carrito, cupones, compra y seguimiento de pedidos.
- Panel administrativo: pedidos, pagos, productos, stock, ofertas y banners.

## Tecnologías
PHP 8.1+, MySQL/MariaDB, PDO (sin ORM), Apache, Bootstrap 5.3.3 y Bootstrap Icons 1.11.3.

## Instalación
1. Crear una base de datos e importar los scripts de `Cyber-Core/Base_de_Datos.zip` (ver `LEEME.txt`).
2. Copiar `.env.example` como `.env` y completar los datos de conexión.
3. Publicar la carpeta en Apache (htdocs).

## Pruebas
Desde `Cyber-Core/`: `php tests/ejecutar_pruebas.php` (19 de 19 aprobadas con PHP 8.2.12).

## Link Funcional:
cyber-core.infinityfree.io
