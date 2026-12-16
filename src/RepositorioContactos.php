<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/** Guarda los mensajes de contacto. */
interface RepositorioContactos
{
    /** Guarda el contacto y devuelve su id. */
    public function guardar(Contacto $contacto): int;
}
