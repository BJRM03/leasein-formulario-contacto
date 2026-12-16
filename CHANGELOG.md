# Changelog

Todos los cambios importantes del proyecto se registran en este archivo.

El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el proyecto usa [Versionado Semántico](https://semver.org/lang/es/).

## [1.0.0] - 2026-12-15

Primera versión estable, la que se entrega para el reto técnico.

### Cambiado

- Identidad visual de Leasein en el bloque y la demo ([#15](https://github.com/BJRM03/leasein-formulario-contacto/pull/15)):
  - Bordes neutros, foco y botón en negro, con la flecha naranja `#FF5500` de la marca.
  - Errores en rojo sin íconos y un mensaje de éxito más limpio.
  - Variables CSS nuevas `--lsn-acento` y `--lsn-oscuro`.
  - La demo usa Montserrat (incluida con su licencia SIL OFL), un texto comercial y no tiene pie de página.
- Al enviar, el script cambia solo el texto del botón (`[data-enviar-texto]`), para no borrar la flecha. ([#15](https://github.com/BJRM03/leasein-formulario-contacto/pull/15))

## [0.1.2] - 2026-12-15

### Agregado

- Enlace de la demo desplegada en Render, con el aviso de arranque en frío del plan gratuito. ([#12](https://github.com/BJRM03/leasein-formulario-contacto/pull/12))

## [0.1.1] - 2026-12-15

### Agregado

- Blueprint de Render (`render.yaml`) para desplegar el `Dockerfile` con la base de datos en TiDB Cloud Starter, compatible con MySQL y con conexión cifrada. ([#9](https://github.com/BJRM03/leasein-formulario-contacto/pull/9))

### Documentación

- Pasos de despliegue en Render y TiDB Cloud, y alternativa con un hosting PHP compartido. ([#9](https://github.com/BJRM03/leasein-formulario-contacto/pull/9))

## [0.1.0] - 2026-12-15

### Agregado

- Tabla `contactos` (`id`, `nombre`, `email`, `mensaje`, `fecha_envio`) y `bin/migrar.php` para crearla. ([#1](https://github.com/BJRM03/leasein-formulario-contacto/pull/1))
- `POST /api/contacto.php`: valida los datos y los guarda en MySQL con sentencias preparadas. ([#1](https://github.com/BJRM03/leasein-formulario-contacto/pull/1))
  - Responde `201` con "Gracias por contactarnos", `422` con el error de cada campo, y `400`, `405`, `413` o `500` en los demás casos.
  - Incluye un campo trampa contra bots y CORS para los dominios de `ALLOWED_ORIGINS`.
  - `fecha_envio` queda en hora de Lima.
- Formulario de contacto en HTML, CSS y JavaScript puro. ([#2](https://github.com/BJRM03/leasein-formulario-contacto/pull/2))
  - Valida en el navegador y marca los errores en rojo.
  - Muestra la ayuda flotante "No compartas datos sensibles" y un contador de caracteres.
  - Se adapta al ancho de su columna.
- Cabeceras de seguridad en Apache (`Content-Security-Policy`, `X-Content-Type-Options`, `Referrer-Policy`). ([#2](https://github.com/BJRM03/leasein-formulario-contacto/pull/2))
- `elementor/bloque-contacto.html` y `npm run bloque`: el bloque en un solo fragmento para un widget HTML de Elementor. ([#3](https://github.com/BJRM03/leasein-formulario-contacto/pull/3))
- Docker con Apache y PHP 8.4, y Docker Compose con MySQL 8.4. La tabla se crea al arrancar. ([#4](https://github.com/BJRM03/leasein-formulario-contacto/pull/4))
- CI con GitHub Actions: PHPUnit con MySQL real, PSR-12, sintaxis en PHP 8.2, tests de JavaScript y revisión del bloque generado. ([#5](https://github.com/BJRM03/leasein-formulario-contacto/pull/5))

### Documentación

- README con instalación, API, reglas de validación, uso en Elementor, decisiones técnicas y flujo de Git. ([#6](https://github.com/BJRM03/leasein-formulario-contacto/pull/6))

[1.0.0]: https://github.com/BJRM03/leasein-formulario-contacto/releases/tag/v1.0.0
[0.1.2]: https://github.com/BJRM03/leasein-formulario-contacto/releases/tag/v0.1.2
[0.1.1]: https://github.com/BJRM03/leasein-formulario-contacto/releases/tag/v0.1.1
[0.1.0]: https://github.com/BJRM03/leasein-formulario-contacto/releases/tag/v0.1.0
