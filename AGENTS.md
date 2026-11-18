# Directrices de Migración y Desarrollo - CINEFILO

Este archivo establece las reglas estrictas de desarrollo para los agentes de IA (OpenCode CLI) que operan en este repositorio.

## 1. Regla de Oro del Diseño (Intocable)
- **EL DISEÑO CSS Y LA ESTRUCTURA VISUAL SON SAGRADOS.** Queda estrictamente prohibido alterar selectores CSS, clases, estilos, márgenes, proporciones o la apariencia visual de la interfaz.
- Los archivos de estilo (`.css`) se mantienen intactos. La migración a PHP solo dota de dinamismo al servidor y manejo de sesiones.

## 2. División de Responsabilidades (JS vs PHP)
- **JavaScript (`/js/`):** Maneja exclusivamente la experiencia de cliente: interacciones en tiempo real, efectos visuales, apertura de modales, scroll suave, validación previa en formularios y peticiones asíncronas (`fetch`).
- **PHP y Base de Datos (`/php/` y vistas `.php`):** Maneja el servidor, sesiones (`session_start()`), validaciones de negocio en el backend, endpoints JSON limpios y la conexión a MySQL mediante **PDO** con consultas preparadas para máxima seguridad.

## 3. Base de Datos Normalizada y Simple (XAMPP / MySQL)
- El esquema derivado de `cinefilos.sql` debe normalizarse de forma limpia, estándar y relacional (tablas para usuarios, cines, películas, funciones, asientos y puntos/CinePoints).
- Usar exclusivamente restricciones SQL estándar (`PRIMARY KEY`, `FOREIGN KEY`, `NOT NULL`, `UNIQUE`, `DEFAULT`, `CHECK`) evitando funciones propietarias o procedimientos almacenados complejos.

## 4. Simplicidad Absoluta
- Cero frameworks. Código nativo puro, limpio y estructurado. Modularizar componentes repetitivos (como el header) mediante includes de PHP.