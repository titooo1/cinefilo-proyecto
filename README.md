# CINEFILO

**CINEFILO**
Es una aplicación web interactiva diseñada para ofrecer a los usuarios una experiencia fluida al consultar la cartelera de cine, explorar detalles de películas, seleccionar funciones y realizar la reserva de boletos y asientos en tiempo real.

Migrada a **PHP nativo + MySQL** (sin frameworks): las vistas `.php` mantienen el 100% del diseño original en CSS, y la dinámica (sesiones, precios, asientos, CinePoints) la resuelve el servidor con consultas preparadas (PDO).


## Tecnologías Utilizadas

- **Frontend:**
  - HTML5 (Estructura semántica / MPA)
  - CSS3 (Estilos personalizados, Responsive Design — intactos respecto al diseño original)
  - JavaScript (Vanilla JS — interfaz, interacción y `fetch()` a los endpoints JSON)
- **Backend & Base de Datos:**
  - PHP 8.x nativo (sin frameworks): sesiones, vistas con `include`, endpoints JSON
  - MySQL / MariaDB (XAMPP) con PDO y consultas preparadas
- **Control de Versiones y Entorno de trabajo:**
  - Git & GitHub
  - Visual Studio Code


## Requisitos e instalación (XAMPP)

1. Instalar [XAMPP](https://www.apachefriends.org/) con PHP ≥ 8.1 y MySQL/MariaDB.
2. Copiar/abrir el proyecto dentro de `C:\xampp\htdocs\cinefi proyecto` (o configurar el VirtualHost de tu preferencia).
3. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
4. Importar el esquema y los datos de demostración:
   - Desde **phpMyAdmin**: importar `cinefilos.sql`, o
   - Desde consola: `C:\xampp\mysql\bin\mysql.exe -u root < cinefilos.sql`
   - El archivo crea la base `cinefilos`, las tablas normalizadas y los datos de prueba (funciones de 7 días, asientos de 9 salas, boletos demo con los asientos D15/H4/H5/H6 ocupados, cupón `CINE2026`).
5. Abrir `http://localhost/cinefi%20proyecto/index.php` (o la ruta de tu VirtualHost).

La conexión está en `php/conexion.php`: base `cinefilos`, usuario `root`, sin contraseña en `localhost` (valores por defecto de XAMPP). No hay configuración adicional necesaria.


## Estructura del Proyecto

```text
cinefi proyecto/
├── assets/
│   └── img/               # Banners, pósters, avatares y recursos visuales
├── css/                   # Hojas de estilo (NO se modificaron en la migración)
│   ├── cartelera.css
│   ├── confirmar.css
│   ├── detalle.css
│   ├── formulario.css
│   ├── main.css
│   ├── pago.css
│   ├── perfil.css
│   └── reserva.css
├── js/                    # Lógica de cliente (Vanilla JS + fetch a la API)
│   ├── cartelera.js       # Carrusel y cartelera (sin cambios)
│   ├── confirmar.js       # Animación de carga, video e impresión
│   ├── detalle.js         # Selección cine/formato/fecha + horarios vía API
│   ├── pago.js            # Temporizador, paneles, cupón y pago vía API
│   ├── perfil.js          # CinePoints, premios, avatar vía API
│   ├── registro.js        # Login/registro vía API
│   └── reserva.js         # Boletos, mapa de asientos y orden vía API
├── php/                   # Núcleo del servidor (capas)
│   ├── conexion.php       # Singleton PDO (utf8mb4, excepciones, constantes)
│   ├── logica.php         # Lógica pura: totales, validaciones, fechas, códigos
│   ├── sesion.php         # Sesiones + utilidades de respuesta JSON
│   ├── consultas.php      # Capa de datos (consultas preparadas)
│   ├── header.php         # Partial reutilizable: barra-navegacion
│   └── header-pasos.php   # Partial reutilizable: pasos de compra
├── api/                   # Endpoints REST JSON (fetch)
│   ├── sesion.php         # GET  estado de sesión
│   ├── auth.php           # registro / login / logout / avatar
│   ├── horarios.php       # GET  horarios por película, sucursal, fecha y formato
│   ├── orden.php          # POST valida boletos+asientos y guarda la orden
│   ├── compra.php         # validar-cupon / quitar-cupon / confirmar (transacción)
│   └── cinepoints.php     # GET  saldo + historial de CinePoints
├── tests/
│   ├── unitarias.php      # 45 pruebas de lógica pura
│   ├── integracion.php    # 39 pruebas contra MySQL
│   └── e2e.ps1            # 40 pruebas fin a fin (servidor embebido + endpoints)
├── index.php              # Cartelera principal (carrusel + grid)
├── detalle.php            # Ficha técnica + filtros + horarios
├── reserva.php            # Selección de boletos y asientos
├── registro.php           # Ingreso / creación de cuenta
├── pago.php               # Pasarela de pago
├── confirmar.php          # Ticket de confirmación (paso 4)
├── perfil.php             # CinePoints, premios, actividad y avatar
├── cinefilos.sql          # Esquema normalizado + datos de demostración
└── README.md              # Documentación principal
```


## Flujo de compra (sesión del servidor)

1. **`index.php` → `detalle.php`**: cartelera y horarios reales desde `api/horarios.php`.
2. **`reserva.php`**: al avanzar, `api/orden.php` valida cantidades, precios (desde `tipo_sala`), que los asientos existan en la sala y que no estén ocupados; guarda la orden en `$_SESSION['orden']`.
3. **`pago.php`**: montos calculados **solo en el servidor** (`calcularTotales()`: boletos + cargo $0.40/boleto − cupón, subtotal, ITBMS 7%). El cupón `CINE2026` ($0.65) se valida con `api/compra.php`.
4. **`api/compra.php?accion=confirmar`**: transacción MySQL (boleto + asientos con restricción UNIQUE + CinePoints: **+15/boleto con tarjeta, +20/boleto con Yappy**).
5. **`confirmar.php`**: ticket con código de reserva `CF-2026-XXXX`, QR, asientos y recibo; **`perfil.php`** muestra saldo e historial desde `api/cinepoints.php`.


## Datos de demostración

- **Usuario demo:** cualquiera con los botones del modal de reserva (registro/ingreso); invitado también puede comprar.
- **Película destacada:** *Resident Evil: Noche Cero* — Metromall Sala 8, 15:50 (mañana o hoy según la hora), formato SUBTITLE.
- **Asientos ocupados:** D15, H4, H5, H6 (Resident Evil) y los de acompañante A9, A10.
- **Totales de referencia (1 boleto Premium + cargo):** $6.50 + $0.40 → subtotal $6.90, ITBMS $0.48, **total $7.38**.
- **Cupón:** `CINE2026` → −$0.65 (total $6.69).


## Pruebas

Con XAMPP en marcha y la base importada:

```bat
C:\xampp\php\php.exe tests\unitarias.php      :: lógica pura (sin BD)
C:\xampp\php\php.exe tests\integracion.php    :: consultas reales MySQL
powershell -ExecutionPolicy Bypass -File tests\e2e.ps1   :: flujo completo HTTP
```

Resultado verificado: **124 comprobaciones (45 + 39 + 40), 0 fallos**, con PHP 8.2.12 y MySQL de XAMPP.


## Reglas de desarrollo (AGENTS.md)

- **El CSS y la estructura visual son sagrados**: ningún archivo `.css` se modifica.
- **JS** = experiencia de cliente (interacciones, `fetch`).
- **PHP + BD** = servidor, sesiones, validaciones de negocio, endpoints JSON limpios y PDO con consultas preparadas.
- Cero frameworks: código nativo puro; componentes repetitivos (headers) modularizados con `include`.
