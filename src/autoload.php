<?php

declare(strict_types=1);

/*
 * Autocarga de las clases del proyecto (PSR-4 sin Composer).
 *
 * En producción el backend no tiene dependencias: basta con este archivo.
 * Composer solo se usa en desarrollo para PHPUnit y PHP_CodeSniffer.
 */
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'Leasein\\Contacto\\';

    if (!str_starts_with($clase, $prefijo)) {
        return;
    }

    $ruta = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';

    if (is_file($ruta)) {
        require $ruta;
    }
});
