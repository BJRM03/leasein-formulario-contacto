<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/** Mensaje de contacto ya validado y normalizado. */
final class Contacto
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $email,
        public readonly string $mensaje,
    ) {
    }
}
