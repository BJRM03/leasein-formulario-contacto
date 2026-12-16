/**
 * Reglas de validación del formulario de contacto.
 *
 * Son las mismas reglas y los mismos mensajes que aplica el backend en
 * src/ValidadorContacto.php, para que el navegador y el servidor respondan igual.
 * No dependen del DOM: se prueban con Node (tests/js/validacion.test.js).
 */

export const LIMITES = Object.freeze({
  nombreMin: 2,
  nombreMax: 100,
  emailMax: 254,
  mensajeMin: 10,
  mensajeMax: 1000,
});

export const CAMPOS = Object.freeze(['nombre', 'email', 'mensaje']);

/** Letras de cualquier idioma (tildes, ñ), espacios, apóstrofos, puntos y guiones. */
const PATRON_NOMBRE = /^[\p{L}\p{M}][\p{L}\p{M} '.-]*$/u;

/** usuario@dominio.tld con un dominio de etiquetas válidas y un TLD de 2+ letras. */
const PATRON_EMAIL =
  /^[A-Za-z0-9._%+-]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/;

/** Cuenta caracteres reales (un emoji o una ñ cuentan como uno), igual que mb_strlen en PHP. */
export function contarCaracteres(texto) {
  return Array.from(texto).length;
}

/** Quita espacios de los extremos y deja un solo espacio entre palabras. */
export function normalizarLinea(valor) {
  return String(valor ?? '')
    .replace(/[\p{Cc}\p{Cf}]+/gu, ' ')
    .replace(/[\s\p{Z}]+/gu, ' ')
    .replace(/^[\s\p{Z}]+|[\s\p{Z}]+$/gu, '');
}

/** Conserva los saltos de línea del mensaje y quita los demás caracteres de control. */
export function normalizarMensaje(valor) {
  return String(valor ?? '')
    .replace(/\r\n?/g, '\n')
    .replace(/[^\P{Cc}\n\t]/gu, '')
    .replace(/^[\s\p{Z}]+|[\s\p{Z}]+$/gu, '');
}

export function esEmailValido(email) {
  if (!PATRON_EMAIL.test(email)) {
    return false;
  }

  const [usuario, dominio] = email.split('@');

  // Límites del estándar de email (RFC 5321), los mismos que revisa filter_var en PHP.
  return (
    !email.includes('..') &&
    !usuario.startsWith('.') &&
    !usuario.endsWith('.') &&
    usuario.length <= 64 &&
    dominio.split('.').every((etiqueta) => etiqueta.length <= 63)
  );
}

const REGLAS = {
  nombre(valor) {
    const nombre = normalizarLinea(valor);
    const largo = contarCaracteres(nombre);

    if (nombre === '') return 'Ingresa tu nombre.';
    if (largo < LIMITES.nombreMin || largo > LIMITES.nombreMax) {
      return `El nombre debe tener entre ${LIMITES.nombreMin} y ${LIMITES.nombreMax} caracteres.`;
    }
    if (!PATRON_NOMBRE.test(nombre)) {
      return 'El nombre solo puede tener letras, espacios, apóstrofos, puntos y guiones.';
    }
    return null;
  },

  email(valor) {
    const email = normalizarLinea(valor);

    if (email === '') return 'Ingresa tu email.';
    if (contarCaracteres(email) > LIMITES.emailMax) {
      return `El email no puede superar los ${LIMITES.emailMax} caracteres.`;
    }
    if (!esEmailValido(email)) return 'Ingresa un email válido, por ejemplo nombre@empresa.com.';
    return null;
  },

  mensaje(valor) {
    const mensaje = normalizarMensaje(valor);
    const largo = contarCaracteres(mensaje);

    if (mensaje === '') return 'Escribe tu mensaje.';
    if (largo < LIMITES.mensajeMin) {
      return `El mensaje debe tener al menos ${LIMITES.mensajeMin} caracteres.`;
    }
    if (largo > LIMITES.mensajeMax) {
      return `El mensaje no puede superar los ${LIMITES.mensajeMax} caracteres.`;
    }
    return null;
  },
};

/** Devuelve el mensaje de error del campo, o null si es válido. */
export function validarCampo(campo, valor) {
  const regla = REGLAS[campo];
  if (!regla) {
    throw new Error(`Campo desconocido: ${campo}`);
  }
  return regla(valor);
}

/** Valida todo el formulario y devuelve los errores por campo. */
export function validarContacto(datos) {
  const errores = {};

  for (const campo of CAMPOS) {
    const error = validarCampo(campo, datos[campo]);
    if (error) errores[campo] = error;
  }

  return { valido: Object.keys(errores).length === 0, errores };
}
