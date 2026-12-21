# Guía de Despliegue en Servidor y Uso con HeidiSQL

## 1. Uso Local con XAMPP y HeidiSQL
1. Copia la carpeta `tienda_pc_v2` dentro de `C:\xampp\htdocs\tienda_pc_v2`.
2. Inicia **Apache** y **MySQL** en el panel de XAMPP.
3. Abre **HeidiSQL**, conéctate a `127.0.0.1` (usuario `root`, sin contraseña por defecto).
4. Abre el archivo `config/database_v2.sql` (`Archivo -> Cargar archivo SQL`) y ejecútalo con **F9**.
   - Se creará la base de datos `tienda_pc_db` con 15 tablas, 3 vistas SQL, 60 productos, pedidos de ejemplo y usuarios.
5. Copia `.env.example` como `.env` (opcional en local, ya trae los valores por defecto de XAMPP).
6. Abre en tu navegador:
   - Tienda pública: `http://localhost/tienda_pc_v2/`
   - Panel Admin: `http://localhost/tienda_pc_v2/admin/login.php`
   - Credenciales iniciales de prueba: usuario `admin` / contraseña `123456` (o `vendedor1` / `123456`).

---

## 2. Subir a un Hosting Compartido (cPanel, Hostinger, BanaHosting, Namecheap, InfinityFree)
1. **Crear Base de Datos en el Hosting:**
   - En cPanel / hPanel entra a **Bases de datos MySQL** -> crea una base de datos (ej. `u123456_tienda_pc`), un usuario MySQL y asígnale **Todos los privilegios**.
2. **Importar SQL (sin error de permisos):**
   - Entra a **phpMyAdmin** (o conecta HeidiSQL de forma remota si tu hosting habilita MySQL remoto), selecciona la base de datos creada e importa el archivo **`config/database_hosting.sql`** *(este archivo omite `CREATE DATABASE` para evitar errores de permisos en hosting compartido)*.
3. **Configurar variables de producción (`.env`):**
   - Crea un archivo `.env` en la raíz del proyecto con los datos que te dio tu proveedor:
     ```ini
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=https://tudominio.com

     DB_HOST=localhost
     DB_PORT=3306
     DB_NAME=u123456_tienda_pc
     DB_USER=u123456_admin
     DB_PASS=TuClaveSeguraAqui
     DB_CHARSET=utf8mb4
     ```
4. **Subir los archivos:**
   - Comprime el proyecto en `.zip` y súbelo por el **Administrador de Archivos** dentro de `public_html/` (o mediante **FileZilla / FTP**).
   - Verifica que PHP esté configurado en **PHP 8.1, 8.2 u 8.3** en el selector de PHP de tu cPanel/Hostinger, con las extensiones `pdo_mysql`, `mbstring` y `fileinfo` activas.
5. **Permisos de carpetas escribibles:**
   - Asegúrate de que `public/img/` y `storage/logs/` tengan permisos `755` o `775` para guardar fotos subidas y logs de auditoría/alertas.
6. **Seguridad:**
   - El archivo `.htaccess` incluido bloquea el acceso web directo a `.env`, `src/`, `config/` y `storage/`.
   - Cambia la contraseña del usuario `admin` después del primer acceso.

---

## 3. Subir a un VPS (Ubuntu 22.04/24.04 + Apache/Nginx + MariaDB + HTTPS)
1. Instala paquetes base:
   ```bash
   sudo apt update && sudo apt install -y apache2 mariadb-server php8.2 php8.2-mysql php8.2-mbstring php8.2-xml libapache2-mod-php8.2 unzip certbot python3-certbot-apache
   sudo a2enmod rewrite headers
   ```
2. Sube el proyecto a `/var/www/tienda_pc_v2`, asigna propietario y permisos:
   ```bash
   sudo chown -R www-data:www-data /var/www/tienda_pc_v2/public/img /var/www/tienda_pc_v2/storage
   sudo chmod -R 775 /var/www/tienda_pc_v2/public/img /var/www/tienda_pc_v2/storage
   ```
3. Importa `config/database_v2.sql` en MariaDB y configura `.env` con `APP_ENV=production` y `APP_DEBUG=false`.
4. Apunta el `DocumentRoot` del VirtualHost de Apache a `/var/www/tienda_pc_v2` con `AllowOverride All` y activa HTTPS gratis con:
   ```bash
   sudo certbot --apache -d tudominio.com
   ```

---

## 4. Subir con Docker (Local, VPS o Railway / Render / Coolify)
El proyecto incluye `Dockerfile` y `docker-compose.yml`:
```bash
docker compose up -d --build
```
Esto levanta automáticamente Apache + PHP 8.2 + MariaDB 10.11 con la base `config/database_v2.sql` precargada en el puerto `8080`.
