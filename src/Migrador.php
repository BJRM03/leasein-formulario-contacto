<?php

declare(strict_types=1);

namespace Leasein\Contacto;

use PDO;
use RuntimeException;

/** Aplica el esquema SQL del proyecto (database/schema.sql). */
final class Migrador
{
    /**
     * Ejecuta cada sentencia del archivo y devuelve cuántas ejecutó.
     * Las sentencias se separan por un punto y coma al final de la línea.
     */
    public static function aplicar(PDO $pdo, string $archivoSql): int
    {
        $sql = @file_get_contents($archivoSql);
        if ($sql === false) {
            throw new RuntimeException("No se pudo leer el esquema: {$archivoSql}");
        }

        $sentencias = array_filter(
            array_map('trim', preg_split('/;\s*$/m', $sql) ?: []),
            static fn (string $sentencia): bool => self::tieneCodigo($sentencia),
        );

        foreach ($sentencias as $sentencia) {
            $pdo->exec($sentencia);
        }

        return count($sentencias);
    }

    /** Descarta los fragmentos que solo tienen comentarios o espacios. */
    private static function tieneCodigo(string $fragmento): bool
    {
        return trim((string) preg_replace('/^\s*--.*$/m', '', $fragmento)) !== '';
    }
}
