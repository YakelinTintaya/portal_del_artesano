# Portal del Artesano — Cusco

Plataforma web de comercio justo, trazabilidad cultural y logística regional desarrollada con **Laravel 11**, **PHP 8.2+** y **MySQL / MariaDB** para conectar directamente a talleres artesanales del Cusco con compradores locales e internacionales sin intermediarios.

## Funcionalidades Principales

- **Catálogo de Obras y Delimitación Estricta por Categorías:** Textiles, Platería, Cerámica, Imaginería, Decoración y Ofertas con buscador AJAX, filtros dinámicos, certificación digital de autenticidad y conversión de moneda en tiempo real (`S/ PEN` ↔ `$ USD`) + selector de idioma (`ES` / `EN`).
- **Personalizador de Regalos 1-Click & Dedicatoria QR:** Empaque artesanal cusqueño con código QR único vinculado al pedido.
- **Geolocalización y Trazabilidad GPS:** Selector interactivo de dirección y coordenadas con Leaflet/OpenStreetMap + integración con Google Maps y Radar GPS en vivo.
- **Pagos Completos y Despacho con Adelanto (50%):** Verificación y habilitación de despacho desde el HUB Logístico.
- **Chat en Vivo (Cliente ↔ Repartidor) + Resumen Ejecutivo HUB:** Mensajería en vivo por AJAX polling + Web Audio API exclusiva entre cliente y repartidor, con resumen automático y alertas visibles solo para el Administrador HUB.
- **Paneles por Rol (`RoleMiddleware`):**
  - **Cliente:** compras, seguimiento de pedidos, radar GPS y chat con repartidor.
  - **Maestro Artesano:** registro, edición y eliminación de piezas, subtipo automático por categoría y gestión de órdenes del taller.
  - **Repartidor Express Cusco:** disponibilidad dinámica en tiempo real, recojo con PIN, GPS, evidencia fotográfica y chat con cliente.
  - **Administrador HUB:** dashboard ejecutivo con Chart.js, validación de talleres y piezas, habilitación de adelantos, resumen de chats y **CMS Personalizar Inicio** (carrusel, promociones, imágenes y barra de anuncios).
- **Optimización SQL y Seguridad Web:** Eager Loading, índices compuestos MySQL, caché de consultas, consultas parametrizadas PDO, escape automático Blade contra XSS, protección CSRF y control de acceso por roles/IDOR.

## Stack Tecnológico

- **Backend:** PHP 8.2+, Laravel 11, Eloquent ORM, MySQL / MariaDB
- **Frontend:** Blade, CSS3 responsivo, JavaScript ES6, Chart.js 4, Leaflet.js
- **Pruebas:** PHPUnit (`tests/Feature/`)

## Instalación Local

```bash
# 1. Clonar el repositorio
git clone <URL_DE_TU_REPOSITORIO>
cd artesano

# 2. Instalar dependencias PHP
composer install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate
```

Configura las credenciales de tu base de datos en `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) y ejecuta:

```bash
# 4. Migrar tablas y cargar datos iniciales
php artisan migrate --seed

# 5. Iniciar servidor local
php artisan serve
```

Abre `http://127.0.0.1:8000` en tu navegador.

## Cuentas Demo (Seeder)

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Administrador HUB | `admin@portalartesano.pe` | `secret123` |
| Maestro Artesano | `edwin@portalartesano.pe` | `secret123` |
| Repartidor Express | `repartidor@portalartesano.pe` | `secret123` |
| Cliente | `turista@gmail.com` | `secret123` |

## Pruebas Automatizadas

```bash
php artisan test
```
