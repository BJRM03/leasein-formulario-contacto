import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import {
  contarCaracteres,
  esEmailValido,
  normalizarLinea,
  normalizarMensaje,
  validarCampo,
  validarContacto,
} from '../../public/assets/validacion.js';

const VALIDOS = {
  nombre: 'Ana Pérez',
  email: 'ana@empresa.com',
  mensaje: 'Necesito 20 laptops para mi equipo.',
};

const ERROR_EMAIL = 'Ingresa un email válido, por ejemplo nombre@empresa.com.';

describe('validarContacto', () => {
  it('acepta datos válidos', () => {
    assert.deepEqual(validarContacto(VALIDOS), { valido: true, errores: {} });
  });

  it('reporta todos los campos vacíos a la vez, con los mismos mensajes que el backend', () => {
    assert.deepEqual(validarContacto({}), {
      valido: false,
      errores: {
        nombre: 'Ingresa tu nombre.',
        email: 'Ingresa tu email.',
        mensaje: 'Escribe tu mensaje.',
      },
    });
  });

  it('ignora espacios alrededor de los valores', () => {
    const resultado = validarContacto({ nombre: '  Ana  ', email: ' ana@empresa.com ', mensaje: '  Hola, ¿cómo están?  ' });
    assert.equal(resultado.valido, true);
  });
});

describe('validarCampo', () => {
  const casosInvalidos = [
    ['nombre', '   ', 'Ingresa tu nombre.'],
    ['nombre', 'A', 'El nombre debe tener entre 2 y 100 caracteres.'],
    ['nombre', 'a'.repeat(101), 'El nombre debe tener entre 2 y 100 caracteres.'],
    ['nombre', 'Ana 123', 'El nombre solo puede tener letras, espacios, apóstrofos, puntos y guiones.'],
    ['nombre', '<script>', 'El nombre solo puede tener letras, espacios, apóstrofos, puntos y guiones.'],
    ['email', '', 'Ingresa tu email.'],
    ['email', 'ana.empresa.com', ERROR_EMAIL],
    ['email', 'ana@', ERROR_EMAIL],
    ['email', 'ana@empresa', ERROR_EMAIL],
    ['email', 'ana maria@empresa.com', ERROR_EMAIL],
    ['email', 'ana..maria@empresa.com', ERROR_EMAIL],
    ['email', '.ana@empresa.com', ERROR_EMAIL],
    ['email', 'ana@@empresa.com', ERROR_EMAIL],
    ['email', `${'a'.repeat(245)}@empresa.com`, 'El email no puede superar los 254 caracteres.'],
    ['mensaje', ' \n ', 'Escribe tu mensaje.'],
    ['mensaje', 'Hola', 'El mensaje debe tener al menos 10 caracteres.'],
    ['mensaje', 'ñ'.repeat(1001), 'El mensaje no puede superar los 1000 caracteres.'],
  ];

  for (const [campo, valor, error] of casosInvalidos) {
    it(`rechaza ${campo} = ${JSON.stringify(valor.length > 30 ? `${valor.slice(0, 30)}…` : valor)}`, () => {
      assert.equal(validarCampo(campo, valor), error);
    });
  }

  for (const nombre of ['José Ñahui', "D'Angelo", 'Ana-María', 'Ma. Fernanda', 'Łukasz']) {
    it(`acepta el nombre ${nombre}`, () => {
      assert.equal(validarCampo('nombre', nombre), null);
    });
  }

  it('lanza un error ante un campo desconocido', () => {
    assert.throws(() => validarCampo('telefono', '999'), /Campo desconocido/);
  });
});

describe('esEmailValido', () => {
  for (const email of ['ana@empresa.com', 'ventas@lima.empresa.com.pe', 'ana.perez+leasein@empresa.io', 'ana@mi-empresa.pe']) {
    it(`acepta ${email}`, () => assert.equal(esEmailValido(email), true));
  }

  it('respeta los límites de longitud del estándar', () => {
    assert.equal(esEmailValido(`${'a'.repeat(65)}@empresa.com`), false);
    assert.equal(esEmailValido(`ana@${'a'.repeat(64)}.com`), false);
  });
});

describe('normalización', () => {
  it('cuenta caracteres reales, no unidades UTF-16', () => {
    assert.equal(contarCaracteres('ñ🙂'), 2);
    assert.equal(validarCampo('mensaje', '🙂'.repeat(1000)), null);
  });

  it('deja un solo espacio entre palabras en campos de una línea', () => {
    assert.equal(normalizarLinea('  María   José\t Ñúñez '), 'María José Ñúñez');
  });

  it('conserva los saltos de línea del mensaje y quita caracteres de control', () => {
    assert.equal(normalizarMensaje('\r\n  Hola,\r\nnecesito\u0007 una cotización.  \n'), 'Hola,\nnecesito una cotización.');
  });
});
