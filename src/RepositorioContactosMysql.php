<?php

declare(strict_types=1);

namespace Leasein\Contacto;

use PDO;

/** Guarda los contactos en la tabla contactos de MySQL. */
final class RepositorioContactosMysql implements RepositorioContactos
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function guardar(Contacto $contacto): int
    {
        // Sentencia preparada: los datos nunca se concatenan en el SQL.
        // fecha_envio toma el valor por defecto CURRENT_TIMESTAMP de la tabla.
        $sentencia = $this->pdo->prepare(
            'INSERT INTO contactos (nombre, email, mensaje) VALUES (:nombre, :email, :mensaje)'
        );

        $sentencia->execute([
            'nombre' => $contacto->nombre,
            'email' => $contacto->email,
            'mensaje' => $contacto->mensaje,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
