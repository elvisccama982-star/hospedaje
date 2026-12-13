<div align="center">

# 🏨 Hospedaje Pro

**Plataforma SaaS para gestionar hoteles y hospedajes: reservas, cobros, facturación SUNAT, app móvil y asistente con IA.**

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Expo](https://img.shields.io/badge/Expo-SDK_58-000020?style=for-the-badge&logo=expo&logoColor=white)

[Funciones](#-funciones) · [Capturas](#-capturas) · [Instalación](#-instalación) · [App móvil](#-app-móvil) · [Documentación](#-documentación)

<img src="docs/capturas/dashboard.png" alt="Panel principal de Hospedaje Pro" width="100%">

</div>

## ✨ Funciones

| Módulo | Qué incluye |
|---|---|
| 📅 **Reservas** | Calendario por habitación, disponibilidad, tarifas por temporada, check-in y check-out |
| 🧾 **Facturación** | Pagos parciales, boletas y facturas electrónicas SUNAT, notas de crédito, resumen diario y ticket térmico de 80 mm |
| 💵 **Caja** | Apertura, movimientos por método de pago y arqueo de cierre |
| 🛒 **Productos** | Consumos cargados a la habitación y control de stock con alertas |
| 🧹 **Housekeeping** | Tareas de limpieza por habitación y estado |
| 🌐 **Portal del huésped** | Reserva directa, check-in en línea, solicitudes y encuesta |
| 🤖 **Asistente IA** | Responde preguntas sobre los datos del hotel con Google Gemini, en modo de solo lectura |
| 📊 **Reportes** | Ocupación, ADR, RevPAR e ingresos, con exportación a CSV y PDF |
| 🔐 **Seguridad** | Roles y permisos por módulo, y verificación en dos pasos |
| 🏢 **Multiempresa** | Datos aislados por hotel, planes con límites y panel de plataforma |
| 📱 **App móvil** | App nativa para el personal, conectada por API |

## 📸 Capturas

| Reservas | Calendario |
|:---:|:---:|
| <img src="docs/capturas/reservas.png" alt="Listado de reservas"> | <img src="docs/capturas/calendario.png" alt="Calendario por habitación"> |
| **Asistente IA** | **Ticket térmico** |
| <img src="docs/capturas/asistente.png" alt="Asistente con IA"> | <img src="docs/capturas/ticket.png" alt="Ticket de 80 mm"> |
| **Reportes** | **Portal de reservas** |
| <img src="docs/capturas/reportes.png" alt="Reportes"> | <img src="docs/capturas/portal.png" alt="Portal público de reservas"> |

**App móvil**

<img src="docs/capturas/app-movil.png" alt="App móvil: inicio, reservas, habitaciones y cobros" width="100%">

<sub>Todas las capturas usan datos de demostración.</sub>

## 🚀 Instalación

**Requisitos:** PHP 8.2 o superior, Composer y MySQL o MariaDB (XAMPP y Laragon sirven).

1. Clona el proyecto e instala las dependencias:

   ```bash
   git clone https://github.com/elvisccama982-star/hospedaje.git
   cd hospedaje
   composer install
   ```

2. Crea el archivo de entorno (en Windows con CMD usa `copy` en lugar de `cp`):

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Crea la base de datos y, si hace falta, ajusta las variables `DB_*` en `.env`:

   ```sql
   CREATE DATABASE saas_hospedaje CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Crea las tablas con datos de demostración y levanta el servidor:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve --port=8081
   ```

Abre <http://127.0.0.1:8081>. El portal público de la demo está en `/reservar/hotel-demo`.

Para ver los gráficos con más movimiento, carga también:

```bash
php artisan db:seed --class=DemoDashboardSeeder
```

### Cuentas de demostración

| Rol | Correo | Contraseña |
|---|---|---|
| Plataforma | `superadmin@hospedaje.com` | `password` |
| Administrador | `admin@hospedaje.com` | `password` |
| Recepción | `recepcion@hospedaje.com` | `password` |

> [!WARNING]
> Estas cuentas son solo para desarrollo. Antes de publicar el sistema, cambia las contraseñas y usa `APP_ENV=production` y `APP_DEBUG=false`.

### Integraciones opcionales

| Servicio | Configuración |
|---|---|
| **Google Gemini** (asistente IA) | `GEMINI_API_KEY` en `.env` |
| **PeruDevs** (consulta de DNI) | `PERUDEVS_TOKEN` en `.env` |
| **SUNAT** (comprobantes electrónicos) | Desde el panel, en *Facturación Electrónica*. Consulta el [manual](docs/Manual_Facturacion_Electronica_SUNAT.pdf) |

El pago de las suscripciones de la plataforma es simulado: no hay una pasarela conectada.

## 📱 App móvil

Está en [`mobile/`](mobile), hecha con React Native, Expo y TypeScript. Incluye inicio, reservas, habitaciones, huéspedes, cobros, caja, housekeeping, analítica y asistente.

1. Levanta el servidor para que sea visible en tu red local:

   ```bash
   php artisan serve --host=0.0.0.0 --port=8081
   ```

2. Inicia la app:

   ```bash
   cd mobile
   npm install
   npx expo start
   ```

3. En la pantalla de acceso, escribe en **Servidor** la dirección de tu PC, por ejemplo `http://192.168.1.10:8081`. En el emulador de Android usa `http://10.0.2.2:8081`.

Para generar el APK en Windows, desde Git Bash, con Android Studio y CMake 3.31.6 instalados:

```bash
bash build-apk.sh
```

El archivo queda en `public/downloads/` y se ofrece en la página `/descargar`.

## 🗂 Estructura

```text
app/            Controladores, modelos y servicios (IA, facturación, operación)
database/       Migraciones y datos de demostración
docs/           Manuales y capturas
mobile/         App móvil (Expo)
public/         Estilos y scripts del panel
resources/      Vistas Blade
routes/         Rutas web y API v1
```

## 📚 Documentación

- [Guía del sistema](docs/Hospedaje_Pro_Documentacion.pdf)
- [Manual de facturación electrónica SUNAT](docs/Manual_Facturacion_Electronica_SUNAT.pdf)

---

<div align="center">
Desarrollado por <a href="https://github.com/elvisccama982-star">@elvisccama982-star</a>
</div>
