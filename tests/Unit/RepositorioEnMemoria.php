<?php

declare(strict_types=1);

namespace Leasein\Contacto\Tests\Unit;

use Leasein\Contacto\Contacto;
use Leasein\Contacto\RepositorioContactos;

/** Repositorio falso para probar el controlador sin base de datos. */
final class RepositorioEnMemoria implements RepositorioContactos
{
    /** @var list<Contacto> */
    public array $guardados = [];

    public function guardar(Contacto $contacto): int
    {
        $this->guardados[] = $contacto;

        return count($this->guardados);
    }
}
