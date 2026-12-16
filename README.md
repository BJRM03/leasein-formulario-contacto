# Leasein · Formulario de contacto (Reto técnico, Parte 2)

Formulario de contacto hecho con **HTML, CSS y JavaScript puro** como un bloque personalizado de Elementor, con un **backend PHP** que valida los datos y los guarda en **MySQL**.

- **Bloque:** un fragmento independiente que se pega en un widget HTML de Elementor ([`elementor/bloque-contacto.html`](elementor/bloque-contacto.html)).
- **Backend:** un endpoint `POST /api/contacto.php` en PHP sin framework, con PDO y sentencias preparadas.

| | |
|---|---|
| **Demo desplegada** | https://leasein-formulario-contacto.onrender.com (plan gratuito: la primera carga tras un rato sin visitas puede tardar cerca de un minuto) |
| **Código** | https://github.com/BJRM03/leasein-formulario-contacto |

## Funcionalidades

- **Campos Nombre, Email y Mensaje** y un botón **Enviar**.
- **Validación con JavaScript puro:** nombre y mensaje no pueden estar vacíos y el email debe tener un formato válido.
  - Los campos con error se resaltan en rojo, con el mensaje debajo y un aviso general arriba.
  - El foco va al primer campo con error.
  - Un campo se valida al salir de él (si se escribió algo) o al pulsar Enviar. Desde ahí se vuelve a validar mientras se corrige.
- **Mensaje "Gracias por contactarnos"** cuando el envío sale bien, con un botón para enviar otro mensaje.
- **Ayuda flotante "No compartas datos sensibles"** mientras se escribe el mensaje. Se oculta al salir del campo o con Escape.
- **Contador de caracteres** del mensaje (`0/1000`), que cambia de color cerca del límite.
- **Diseño responsive:** una columna en pantallas angostas y dos columnas (nombre y email lado a lado) cuando hay espacio.
- **Identidad visual de Leasein:** negro, blanco y naranja `#FF5500` como acento, como en [leasein.pe](https://leasein.pe). El bloque hereda la tipografía del sitio; la demo usa Montserrat, incluida en el repositorio con su licencia SIL OFL.
- **Guardado en MySQL** en la tabla `contactos` (`id`, `nombre`, `email`, `mensaje`, `fecha_envio`). El backend vuelve a validar los datos antes de guardarlos.
- **Accesible:** etiquetas `label`, `aria-invalid`, `aria-describedby` y mensajes con `role="alert"`. Respeta `prefers-reduced-motion`.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Frontend | HTML5, CSS3 (variables, container queries), JavaScript ES2022 (módulos, `fetch`) |
| Backend | PHP 8.2+ sin dependencias en producción, PDO MySQL |
| Base de datos | MySQL 8.4 (también funciona con MariaDB 10.6+) |
| Pruebas | PHPUnit 12 (con MySQL real), `node --test` (validación del frontend) |
| Calidad | PHP_CodeSniffer (PSR-12), GitHub Actions |
| Infraestructura | Docker (Apache + PHP 8.4), Docker Compose, Render + TiDB Cloud (despliegue) |

## Cómo levantar el proyecto

### Opción 1: con Docker (recomendada)

Requisitos: [Docker Desktop](https://www.docker.com/products/docker-desktop/), o Docker Engine con Compose.

```bash
git clone https://github.com/BJRM03/leasein-formulario-contacto.git
cd leasein-formulario-contacto
docker compose up -d --build
```

- Abre http://localhost:8081.
- MySQL queda en el puerto **3307** para no chocar con un MySQL instalado en la máquina.
- La tabla `contactos` se crea sola al arrancar ([`bin/migrar.php`](bin/migrar.php)).

Para ver los mensajes guardados:

```bash
docker compose exec db mysql -uleasein -pleasein leasein_contacto -e "SELECT * FROM contactos"
```

> El usuario y la clave `leasein` de `docker-compose.yml` son solo para desarrollo local.

### Opción 2: sin Docker

Requisitos: PHP 8.2 o superior con las extensiones `pdo_mysql` y `mbstring`, y MySQL 8 o MariaDB 10.6+.

1. Crea la base de datos y un usuario:

   ```sql
   CREATE DATABASE leasein_contacto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'leasein'@'localhost' IDENTIFIED BY 'cambia-esta-clave';
   GRANT ALL PRIVILEGES ON leasein_contacto.* TO 'leasein'@'localhost';
   ```

2. Copia la configuración y completa los datos de conexión. `config.php` está en `.gitignore`, así que la clave no se sube al repositorio.

   ```bash
   cp config.example.php config.php
   ```

3. Crea la tabla con `php bin/migrar.php`, o importa [`database/schema.sql`](database/schema.sql) desde phpMyAdmin.
4. Levanta el servidor de PHP y abre http://localhost:8000:

   ```bash
   php -S localhost:8000 -t public
   ```

### Configuración

Los valores se leen de variables de entorno o de `config.php`. Si existen los dos, gana `config.php`.

| Variable | Por defecto | Uso |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | puerto `3306` | Conexión a MySQL. |
| `DB_URL` | | Alternativa en una sola línea: `mysql://usuario:clave@host:3306/base?ssl=true`. Las variables `DB_*` sueltas tienen prioridad. |
| `DB_SSL`, `DB_SSL_CA` | `false` | Conexión cifrada y verificada, para bases de datos en la nube. `DB_SSL_CA` es la ruta del certificado; si falta, se usan los del sistema. |
| `DB_TIMEZONE` | `-05:00` | Zona horaria de `fecha_envio` (hora de Lima). |
| `ALLOWED_ORIGINS` | vacío | Dominios, separados por comas, que pueden llamar al endpoint desde otra web. Ver [Usar el bloque en Elementor](#usar-el-bloque-en-elementor). |
| `MIGRAR_AL_INICIAR` | `true` | Solo en Docker: crea la tabla al arrancar el contenedor. |

## Usar el bloque en Elementor

[`elementor/bloque-contacto.html`](elementor/bloque-contacto.html) contiene todo el bloque en un solo fragmento: el HTML, un `<style>` y un `<script type="module">`.

1. Genera el fragmento con la URL de tu backend. También puedes editar `TU-DOMINIO` a mano en el archivo.

   ```bash
   npm run bloque -- --endpoint=https://tu-backend.com/api/contacto.php
   ```

2. En Elementor, arrastra un widget **HTML** a la sección y pega el contenido del archivo.
3. Si WordPress está en otro dominio que el backend, agrega ese dominio en `ALLOWED_ORIGINS`, por ejemplo `https://www.tu-sitio.com`.

El fragmento se genera a partir de los archivos de `public/`, así que la demo y el bloque siempre tienen el mismo código. El CI falla si alguien cambia `public/` y olvida regenerarlo.

Para que el tema de WordPress no rompa el bloque:

- Todas las clases empiezan con `lsn-contacto`, así que no chocan con las del tema.
- Los colores, bordes y radios son variables CSS (`--lsn-acento`, `--lsn-oscuro`, `--lsn-error`, `--lsn-radio`, etc.) y se cambian en `.lsn-contacto` sin tocar el resto.
- El bloque se adapta al **ancho de la columna** donde se coloca (container queries), no al de la pantalla. En una columna angosta de escritorio también se ve en una sola columna.

Lo probé pegado en una página con un tema que cambia letras, bordes y botones (mayúsculas, espaciado, bordes con `!important`). El bloque se ve bien y envía al backend desde otro dominio. Solo una regla con `!important` del tema puede cambiar algún detalle, como el borde de los campos.

Los `id` del bloque son fijos, así que se puede usar **un bloque por página**.

## API

### `POST /api/contacto.php`

Recibe JSON. También acepta un formulario clásico (`application/x-www-form-urlencoded`).

```json
{ "nombre": "Ana Pérez", "email": "ana@empresa.com", "mensaje": "Necesito 20 laptops para mi equipo." }
```

| Código | Cuándo | Cuerpo |
|---|---|---|
| `201` | Se guardó el mensaje. | `{"ok": true, "mensaje": "Gracias por contactarnos"}` |
| `422` | Hay campos inválidos. | `{"ok": false, "mensaje": "Revisa los campos marcados.", "errores": {"email": "Ingresa un email válido, por ejemplo nombre@empresa.com."}}` |
| `400` | El JSON está mal formado o el texto no está en UTF-8. | `{"ok": false, "mensaje": "..."}` |
| `405` | El método no es `POST`. | Incluye la cabecera `Allow: POST, OPTIONS`. |
| `413` | El cuerpo pesa más de 10 KB. | |
| `500` | No se pudo guardar. | Mensaje genérico. El detalle queda solo en el log del servidor. |

Ejemplo:

```bash
curl -i -X POST http://localhost:8081/api/contacto.php \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Ana Pérez","email":"ana@empresa.com","mensaje":"Necesito 20 laptops para mi equipo."}'
```

### Reglas de validación

Son las mismas en el navegador ([`validacion.js`](public/assets/validacion.js)) y en el servidor ([`ValidadorContacto.php`](src/ValidadorContacto.php)), con los mismos mensajes.

| Campo | Reglas |
|---|---|
| Nombre | Obligatorio. De 2 a 100 caracteres. Letras (con tildes y ñ), espacios, apóstrofos, puntos y guiones. |
| Email | Obligatorio. Hasta 254 caracteres. Formato `usuario@dominio.ext`, sin espacios ni puntos seguidos. |
| Mensaje | Obligatorio. De 10 a 1000 caracteres. Conserva los saltos de línea. |

Antes de validar se quitan los espacios de los extremos y los caracteres de control. En el nombre y el email, los espacios repetidos se dejan en uno.

## Decisiones técnicas

- **Validación en dos capas con las mismas reglas.**
  - El navegador valida antes de enviar, para responder al instante.
  - El servidor vuelve a validar, porque el endpoint se puede llamar sin el formulario.
  - Si el servidor devuelve `422`, el bloque muestra cada error en su campo.
  - Los tests de JS y de PHP prueban los mismos casos.
- **Backend sin framework y sin dependencias en producción.** Corre en cualquier hosting con PHP, como los que se usan para WordPress. Tiene su propio autoloader PSR-4; Composer solo instala las herramientas de desarrollo (PHPUnit y PHP_CodeSniffer).
- **Código del backend separado por responsabilidad:**
  - `Config` lee la configuración.
  - `ValidadorContacto` limpia y valida los datos.
  - `ControladorContacto` decide la respuesta HTTP.
  - `RepositorioContactosMysql` guarda en la base de datos, detrás de la interfaz `RepositorioContactos`. Así el controlador se prueba sin MySQL.
- **Seguridad:**
  - Sentencias preparadas reales (`PDO::ATTR_EMULATE_PREPARES` en `false`).
  - El frontend escribe los mensajes con `textContent`, nunca con `innerHTML`.
  - El servidor web solo expone `public/`: `src/`, `database/` y `config.php` quedan fuera.
  - Cabeceras de seguridad en [`public/.htaccess`](public/.htaccess): `Content-Security-Policy`, `X-Content-Type-Options` y `Referrer-Policy`.
  - CORS solo para los dominios de `ALLOWED_ORIGINS`.
  - Límite de 10 KB por solicitud.
  - Los errores `500` no muestran detalles de la base de datos.
- **Campo trampa contra bots.** El formulario tiene un campo `sitio_web` oculto para las personas. Si llega lleno, el servidor responde como si todo estuviera bien pero no guarda nada.
- **`fecha_envio` en hora de Lima.** La columna usa `DEFAULT CURRENT_TIMESTAMP` y cada conexión fija la zona horaria (`DB_TIMEZONE`), así que la hora no depende de la configuración del servidor de base de datos.
- **`utf8mb4` en la tabla y en la conexión,** para guardar tildes, ñ y emojis.
- **Para producción agregaría:** un límite de envíos por IP, un captcha como Cloudflare Turnstile y un aviso por correo al equipo comercial con cada mensaje.

## Estructura

```
├── public/                     Lo único que expone el servidor web
│   ├── index.html              Página de demo que simula una sección de Elementor
│   ├── api/contacto.php        Endpoint POST
│   ├── assets/
│   │   ├── contacto.css        Estilos del bloque (prefijo lsn-contacto)
│   │   ├── contacto.js         Comportamiento del bloque
│   │   ├── validacion.js       Reglas de validación (las mismas que en PHP)
│   │   └── demo.css            Estilos de la página de demo
│   └── .htaccess               Cabeceras de seguridad
├── src/                        Backend (namespace Leasein\Contacto)
├── database/schema.sql         Tabla contactos
├── bin/migrar.php              Crea la tabla
├── elementor/                  Bloque listo para pegar en Elementor (generado)
├── scripts/generar-bloque.mjs  Genera el bloque a partir de public/
├── tests/
│   ├── Unit/                   Validador, configuración y controlador
│   ├── Integracion/            Repositorio contra MySQL real
│   └── js/                     Validación del frontend
├── config.example.php          Plantilla de config.php
├── Dockerfile
└── docker-compose.yml
```

## Pruebas

```bash
composer install
composer test        # PHPUnit
composer lint        # PSR-12
npm test             # validación del frontend (Node 22 o superior)
```

- Las herramientas de desarrollo necesitan PHP 8.3 o superior. El código del backend funciona desde PHP 8.2.
- Los tests de integración guardan filas en MySQL y se omiten si no hay base de datos configurada. Con el MySQL de Docker Compose:

  ```bash
  DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=leasein_contacto DB_USERNAME=leasein DB_PASSWORD=leasein composer test
  ```

El [CI](.github/workflows/ci.yml) corre en cada pull request:

- PHP_CodeSniffer y PHPUnit con PHP 8.4 y un MySQL 8.4 real.
- Una revisión de sintaxis con PHP 8.2, la versión mínima.
- Los tests de JavaScript, y una revisión de que `elementor/bloque-contacto.html` esté al día con `public/`.

## Despliegue

La demo corre en **Render** con el mismo `Dockerfile`. La base de datos está en **TiDB Cloud Starter**, un servicio gratuito compatible con MySQL.

1. **Crear la base de datos.**
   - En TiDB Cloud, crea un clúster **Starter** en AWS N. Virginia, la misma región del servicio de Render.
   - En el SQL Editor, ejecuta `CREATE DATABASE leasein_contacto;`.
   - En **Connect**, genera una contraseña y anota el host, el usuario y la contraseña.
2. **Crear el servicio en Render.** Ve a **New → Blueprint**, elige este repositorio y Render leerá [`render.yaml`](render.yaml).
   - Completa `DB_HOST`, `DB_USERNAME` y `DB_PASSWORD`.
   - El puerto `4000`, el nombre de la base y `DB_SSL=true` ya vienen en el Blueprint.
3. **Desplegar.** Render construye la imagen. Al arrancar, el contenedor crea la tabla `contactos` y luego levanta Apache.

Para usar el bloque desde un WordPress en otro dominio, agrega la variable `ALLOWED_ORIGINS` en Render con el dominio del sitio.

**Por qué TiDB:** Aiven dejó de ofrecer MySQL gratis en noviembre de 2026, y TiDB Cloud Starter es gratuito y no expira.

- TiDB usa el mismo protocolo que MySQL, así que el código no cambia; solo la configuración.
- Exige conexión cifrada, y el backend verifica el certificado del servidor con los certificados del sistema.
- En local y en el CI se usa MySQL 8.4 real. La tabla también se probó con MariaDB 10.6.

**Sin Docker**, se puede subir a un hosting PHP compartido:

1. Sube `public/` como raíz del sitio, y `src/`, `database/` y `bin/` un nivel más arriba.
2. Crea `config.php` en esa misma carpeta.
3. Importa `database/schema.sql` desde phpMyAdmin.

> En el plan gratuito de Render, el servicio se apaga tras unos minutos sin visitas. La primera carga después de eso puede tardar alrededor de un minuto.

## Flujo de trabajo con Git

- **`main`:** versión estable y desplegada.
- **`develop`:** rama de integración.
- **Cada cambio en su rama**, por ejemplo `feature/backend-php`, `feature/formulario`, `build/docker-mysql`, `ci/github-actions`, `feature/bloque-elementor` o `docs/readme`. Entra a `develop` mediante un **pull request** ([ver PRs](https://github.com/BJRM03/leasein-formulario-contacto/pulls?q=is%3Apr)).
- **Commits** con el formato [Conventional Commits](https://www.conventionalcommits.org/es/v1.0.0/): `feat`, `fix`, `test`, `build`, `ci`, `docs`.
- **Versiones** con [Versionado Semántico](https://semver.org/lang/es/). Cada versión sale de una rama `release/vX.Y.Z` que entra a `main` por pull request. Luego se crea el tag `vX.Y.Z` con su [GitHub Release](https://github.com/BJRM03/leasein-formulario-contacto/releases), y la misma rama vuelve a `develop`. Los cambios de cada versión están en el [CHANGELOG](CHANGELOG.md).
