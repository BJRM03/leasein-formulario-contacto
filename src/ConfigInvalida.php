<?php

declare(strict_types=1);

namespace Leasein\Contacto;

use RuntimeException;

/** La configuración tiene un valor con formato incorrecto o le faltan datos. */
final class ConfigInvalida extends RuntimeException
{
}
