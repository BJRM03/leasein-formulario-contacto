/**
 * Bloque de contacto: validación en vivo, ayuda flotante y envío al backend PHP.
 *
 * Es autocontenido para poder pegarlo en un widget HTML de Elementor:
 * - no crea variables globales;
 * - se activa en cada elemento [data-lsn-contacto] de la página;
 * - lee la URL del backend del atributo data-endpoint.
 */
import { CAMPOS, LIMITES, contarCaracteres, validarCampo, validarContacto } from './validacion.js';

const TEXTOS = Object.freeze({
  revisarCampos: 'Revisa los campos marcados en rojo.',
  sinConexion: 'No pudimos enviar tu mensaje. Revisa tu conexión e inténtalo de nuevo.',
  errorServidor: 'No pudimos guardar tu mensaje. Inténtalo de nuevo en unos minutos.',
  enviando: 'Enviando…',
});

/** Tiempo máximo de espera del envío (el servidor gratuito puede tardar en despertar). */
const TIEMPO_MAXIMO_MS = 30000;

class BloqueContacto {
  /** @param {HTMLElement} raiz */
  constructor(raiz) {
    this.raiz = raiz;
    this.formulario = raiz.querySelector('form');
    this.alerta = raiz.querySelector('[data-alerta]');
    this.exito = raiz.querySelector('[data-exito]');
    this.boton = raiz.querySelector('[data-enviar]');
    // El texto puede estar en su propio elemento, para no borrar el ícono del botón.
    this.etiquetaBoton = this.boton.querySelector('[data-enviar-texto]') ?? this.boton;
    this.textoBoton = this.etiquetaBoton.textContent;
    this.ayuda = raiz.querySelector('[data-ayuda]');
    this.contador = raiz.querySelector('[data-contador]');
    this.endpoint = raiz.dataset.endpoint || this.formulario.getAttribute('action');
    this.enviando = false;

    /** Campos que ya se validan en vivo (tras salir de ellos o tras intentar enviar). */
    this.tocados = new Set();

    this.controles = Object.fromEntries(
      CAMPOS.map((campo) => [campo, this.formulario.elements.namedItem(campo)]),
    );

    this.escuchar();
    this.actualizarContador();
  }

  escuchar() {
    this.formulario.addEventListener('submit', (evento) => {
      evento.preventDefault();
      this.enviar();
    });

    for (const [campo, control] of Object.entries(this.controles)) {
      control.addEventListener('input', () => {
        if (this.tocados.has(campo)) this.validar(campo);
      });
      control.addEventListener('blur', () => {
        if (control.value.trim() !== '') this.tocados.add(campo);
        if (this.tocados.has(campo)) this.validar(campo);
      });
    }

    const mensaje = this.controles.mensaje;
    mensaje.addEventListener('input', () => {
      this.actualizarContador();
      this.mostrarAyuda(mensaje.value !== '');
    });
    mensaje.addEventListener('blur', () => this.mostrarAyuda(false));
    mensaje.addEventListener('keydown', (evento) => {
      if (evento.key === 'Escape') this.mostrarAyuda(false);
    });

    this.raiz.querySelector('[data-reiniciar]')?.addEventListener('click', () => this.reiniciar());
  }

  /** Valida un campo y pinta o limpia su error. Devuelve true si es válido. */
  validar(campo) {
    const error = validarCampo(campo, this.controles[campo].value);
    this.pintarError(campo, error);
    if (!this.hayErrores()) this.ocultarAlerta();
    return error === null;
  }

  pintarError(campo, error) {
    const control = this.controles[campo];
    const contenedor = control.closest('[data-campo]');
    const mensaje = contenedor.querySelector('[data-error]');

    contenedor.classList.toggle('lsn-contacto__campo--error', Boolean(error));
    control.setAttribute('aria-invalid', error ? 'true' : 'false');
    mensaje.textContent = error ?? '';
    mensaje.hidden = !error;
  }

  hayErrores() {
    return this.raiz.querySelector('.lsn-contacto__campo--error') !== null;
  }

  datos() {
    const datos = Object.fromEntries(CAMPOS.map((campo) => [campo, this.controles[campo].value]));
    datos.sitio_web = this.formulario.elements.namedItem('sitio_web')?.value ?? '';
    return datos;
  }

  async enviar() {
    if (this.enviando) return;

    CAMPOS.forEach((campo) => this.tocados.add(campo));
    const { valido, errores } = validarContacto(this.datos());
    CAMPOS.forEach((campo) => this.pintarError(campo, errores[campo] ?? null));

    if (!valido) {
      this.mostrarAlerta(TEXTOS.revisarCampos);
      this.controles[CAMPOS.find((campo) => errores[campo])].focus();
      return;
    }

    this.ocultarAlerta();
    this.marcarEnviando(true);

    try {
      const respuesta = await fetch(this.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(this.datos()),
        signal: AbortSignal.timeout(TIEMPO_MAXIMO_MS),
      });
      const cuerpo = await respuesta.json().catch(() => null);

      if (respuesta.ok && cuerpo?.ok) {
        this.mostrarExito();
      } else if (respuesta.status === 422 && cuerpo?.errores) {
        this.mostrarErroresDelServidor(cuerpo.errores);
      } else {
        this.mostrarAlerta(cuerpo?.mensaje ?? TEXTOS.errorServidor);
      }
    } catch {
      this.mostrarAlerta(TEXTOS.sinConexion);
    } finally {
      this.marcarEnviando(false);
    }
  }

  /** El servidor siempre vuelve a validar; si rechaza algo, se muestra en su campo. */
  mostrarErroresDelServidor(errores) {
    CAMPOS.forEach((campo) => this.pintarError(campo, errores[campo] ?? null));
    this.mostrarAlerta(TEXTOS.revisarCampos);
    const primero = CAMPOS.find((campo) => errores[campo]);
    if (primero) this.controles[primero].focus();
  }

  marcarEnviando(enviando) {
    this.enviando = enviando;
    this.boton.disabled = enviando;
    this.etiquetaBoton.textContent = enviando ? TEXTOS.enviando : this.textoBoton;
    this.formulario.setAttribute('aria-busy', String(enviando));
  }

  mostrarAlerta(texto) {
    this.alerta.textContent = texto;
    this.alerta.hidden = false;
  }

  ocultarAlerta() {
    this.alerta.hidden = true;
    this.alerta.textContent = '';
  }

  mostrarAyuda(visible) {
    this.ayuda.classList.toggle('lsn-contacto__ayuda--visible', visible);
  }

  actualizarContador() {
    const largo = contarCaracteres(this.controles.mensaje.value);
    this.contador.textContent = `${largo}/${LIMITES.mensajeMax}`;
    this.contador.classList.toggle('lsn-contacto__contador--limite', largo > LIMITES.mensajeMax * 0.9);
  }

  mostrarExito() {
    this.formulario.hidden = true;
    this.exito.hidden = false;
    this.exito.focus();
  }

  reiniciar() {
    this.formulario.reset();
    this.tocados.clear();
    CAMPOS.forEach((campo) => this.pintarError(campo, null));
    this.ocultarAlerta();
    this.actualizarContador();
    this.exito.hidden = true;
    this.formulario.hidden = false;
    this.controles.nombre.focus();
  }
}

for (const raiz of document.querySelectorAll('[data-lsn-contacto]')) {
  if (raiz.dataset.lsnContactoListo) continue;
  raiz.dataset.lsnContactoListo = 'true';
  new BloqueContacto(raiz);
}
