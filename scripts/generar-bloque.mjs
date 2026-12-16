/**
 * Genera elementor/bloque-contacto.html: el bloque en un solo fragmento
 * (HTML + <style> + <script>) listo para pegar en un widget HTML de Elementor.
 *
 *   npm run bloque
 *   npm run bloque -- --endpoint=https://mi-sitio.com/api/contacto.php
 *
 * Toma el HTML entre los comentarios bloque:inicio y bloque:fin de
 * public/index.html, e inserta el CSS y el JS del bloque (validacion.js queda
 * dentro del mismo script, sin import).
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..');
const SALIDA = join(RAIZ, 'elementor', 'bloque-contacto.html');
const ENDPOINT_POR_DEFECTO = 'https://TU-DOMINIO/api/contacto.php';

const leer = (ruta) => readFile(join(RAIZ, ruta), 'utf8');

function extraerBloque(html) {
  const coincidencia = html.match(/<!-- bloque:inicio -->\n([\s\S]*?)\n\s*<!-- bloque:fin -->/);
  if (!coincidencia) {
    throw new Error('No se encontraron los comentarios bloque:inicio y bloque:fin en public/index.html.');
  }
  return quitarSangria(coincidencia[1]);
}

/** Quita la sangría común a todas las líneas. */
function quitarSangria(texto) {
  const lineas = texto.split('\n');
  const sangria = Math.min(
    ...lineas.filter((linea) => linea.trim() !== '').map((linea) => linea.match(/^ */)[0].length),
  );
  return lineas.map((linea) => linea.slice(sangria)).join('\n');
}

/** Convierte validacion.js en código local del script: quita los export. */
function validacionEnLinea(codigo) {
  return codigo.replace(/^export (const|function) /gm, '$1 ');
}

/** Quita el import de validacion.js, que pasa a estar en el mismo script. */
function contactoEnLinea(codigo) {
  const sinImport = codigo.replace(/^import \{[^}]+\} from '\.\/validacion\.js';\n/m, '');
  if (sinImport === codigo) {
    throw new Error('contacto.js ya no importa validacion.js como se esperaba: revisa el generador.');
  }
  return sinImport;
}

function sangrar(texto, espacios) {
  const prefijo = ' '.repeat(espacios);
  return texto
    .trimEnd()
    .split('\n')
    .map((linea) => (linea === '' ? '' : prefijo + linea))
    .join('\n');
}

const endpoint = process.argv.find((arg) => arg.startsWith('--endpoint='))?.split('=')[1] ?? ENDPOINT_POR_DEFECTO;

const [html, css, validacion, contacto] = await Promise.all([
  leer('public/index.html'),
  leer('public/assets/contacto.css'),
  leer('public/assets/validacion.js'),
  leer('public/assets/contacto.js'),
]);

const bloque = extraerBloque(html)
  .replaceAll('data-endpoint="api/contacto.php"', `data-endpoint="${endpoint}"`)
  .replaceAll('action="api/contacto.php"', `action="${endpoint}"`);

const fragmento = `<!--
  Bloque de contacto para un widget HTML de Elementor.
  Generado con "npm run bloque" a partir de public/: no lo edites a mano.

  Cómo usarlo:
  1. En Elementor, arrastra un widget "HTML" a la sección y pega todo este archivo.
  2. Cambia data-endpoint y action por la URL de tu backend (${ENDPOINT_POR_DEFECTO}).
  3. En el backend, agrega el dominio del sitio WordPress a ALLOWED_ORIGINS.
  Los colores se cambian con las variables CSS lsn-* de la clase .lsn-contacto.
-->
${bloque}

<style>
${sangrar(css, 2)}
</style>

<script type="module">
${sangrar(`// validacion.js\n${validacionEnLinea(validacion)}\n// contacto.js\n${contactoEnLinea(contacto)}`, 2)}
</script>
`;

await mkdir(dirname(SALIDA), { recursive: true });
await writeFile(SALIDA, fragmento);
console.log(`Bloque generado en elementor/bloque-contacto.html (endpoint: ${endpoint})`);
