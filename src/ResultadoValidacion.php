<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/** Resultado de validar los datos del formulario. */
final class ResultadoValidacion
{
    /**
     * @param array<string, string> $errores Mensaje de error por campo.
     */
    public function __construct(
        public readonly ?Contacto $contacto,
        public readonly array $errores,
    ) {
    }

    public function esValido(): bool
    {
        return $this->errores === [] && $this->contacto !== null;
    }
}
