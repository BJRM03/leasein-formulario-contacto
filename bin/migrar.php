<?php

/*
 * Crea la tabla contactos si no existe (database/schema.sql).
 *
 *   php bin/migrar.php
 *
 * Reintenta la conexión unos segundos, por si la base de datos todavía está
 * arrancando (Docker Compose, despliegues). MIGRAR_INTENTOS cambia el número
 * de intentos (por defecto 15, cada 2 segundos).
 */

declare(strict_types=1);

use Leasein\Contacto\BaseDeDatos;
use Leasein\Contacto\Config;
use Leasein\Contacto\Migrador;

$raiz = dirname(__DIR__);
require $raiz . '/src/autoload.php';

$config = Config::cargar($raiz);
$intentos = max(1, (int) (getenv('MIGRAR_INTENTOS') ?: 15));

for ($intento = 1;; $intento++) {
    try {
        $pdo = BaseDeDatos::conectar($config);
        break;
    } catch (PDOException $error) {
        if ($intento >= $intentos) {
            fwrite(STDERR, "No se pudo conectar a la base de datos: {$error->getMessage()}\n");
            exit(1);
        }

        echo "La base de datos aún no responde (intento {$intento} de {$intentos}). Reintentando en 2 s...\n";
        sleep(2);
    }
}

$total = Migrador::aplicar($pdo, $raiz . '/database/schema.sql');
echo "Esquema aplicado ({$total} sentencia(s)): la tabla contactos está lista.\n";
