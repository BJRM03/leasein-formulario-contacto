<?php

/*
 * POST /api/contacto.php
 *
 * Recibe nombre, email y mensaje (JSON o formulario), los valida y los guarda
 * en la tabla contactos. Responde siempre en JSON:
 *   201 {"ok": true,  "mensaje": "Gracias por contactarnos"}
 *   422 {"ok": false, "mensaje": "...", "errores": {"email": "..."}}
 */

declare(strict_types=1);

use Leasein\Contacto\BaseDeDatos;
use Leasein\Contacto\Config;
use Leasein\Contacto\ControladorContacto;
use Leasein\Contacto\RepositorioContactos;
use Leasein\Contacto\RepositorioContactosMysql;
use Leasein\Contacto\Respuesta;
use Leasein\Contacto\Solicitud;
use Leasein\Contacto\ValidadorContacto;

$raiz = dirname(__DIR__, 2);
require $raiz . '/src/autoload.php';

try {
    $config = Config::cargar($raiz);
} catch (Throwable $error) {
    error_log('[contacto] Configuración inválida: ' . $error->getMessage());
    Respuesta::json(500, ['ok' => false, 'mensaje' => 'El servicio no está disponible en este momento.'])->enviar();
    exit;
}

$controlador = new ControladorContacto(
    new ValidadorContacto(),
    static fn (): RepositorioContactos => new RepositorioContactosMysql(BaseDeDatos::conectar($config)),
    $config->origenesPermitidos,
);

$controlador->manejar(Solicitud::desdeGlobales(ControladorContacto::MAX_BYTES))->enviar();
