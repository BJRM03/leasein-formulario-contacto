<?php

declare(strict_types=1);

namespace Leasein\Contacto;

use PDO;

/** Abre la conexión PDO a MySQL con opciones seguras. */
final class BaseDeDatos
{
    /** Ruta del almacén de certificados raíz en Debian/Ubuntu (imagen Docker). */
    private const CERTIFICADOS_DEBIAN = '/etc/ssl/certs/ca-certificates.crt';

    public static function conectar(Config $config): PDO
    {
        $faltantes = $config->faltantesBaseDeDatos();
        if ($faltantes !== []) {
            throw new ConfigInvalida('Falta configurar la base de datos: ' . implode(', ', $faltantes) . '.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config->dbHost,
            $config->dbPuerto,
            $config->dbNombre,
        );

        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Sentencias preparadas reales en el servidor, no emuladas por PDO.
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];

        if ($config->dbSsl) {
            // Conexión cifrada verificando el certificado del servidor (TiDB Cloud, Aiven, etc.).
            $opciones[self::atributoMysql('SSL_CA')] = $config->dbSslCa ?? self::certificadosDelSistema();
            $opciones[self::atributoMysql('SSL_VERIFY_SERVER_CERT')] = true;
        }

        $pdo = new PDO($dsn, $config->dbUsuario, $config->dbClave, $opciones);

        // fecha_envio usa CURRENT_TIMESTAMP: fija la zona horaria de la sesión
        // para que no dependa de la configuración del servidor. Config ya
        // validó el formato ±HH:MM, por eso es seguro interpolarlo.
        $pdo->exec("SET time_zone = '{$config->zonaHoraria}'");

        return $pdo;
    }

    /**
     * Constante de PDO para MySQL compatible con PHP 8.2 a 8.5+
     * (PHP 8.4 agregó Pdo\Mysql::ATTR_* y PHP 8.5 deprecó PDO::MYSQL_ATTR_*).
     */
    private static function atributoMysql(string $nombre): int
    {
        $nueva = 'Pdo\\Mysql::ATTR_' . $nombre;

        return defined($nueva) ? (int) constant($nueva) : (int) constant('PDO::MYSQL_ATTR_' . $nombre);
    }

    private static function certificadosDelSistema(): string
    {
        if (is_file(self::CERTIFICADOS_DEBIAN)) {
            return self::CERTIFICADOS_DEBIAN;
        }

        return openssl_get_cert_locations()['default_cert_file'];
    }
}
