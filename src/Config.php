<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/**
 * Configuración de la aplicación.
 *
 * Se lee de variables de entorno (Docker, Render) y, si existe, de un archivo
 * config.php en la raíz del proyecto (hosting compartido sin variables de
 * entorno). Los valores del archivo tienen prioridad.
 */
final class Config
{
    /** Variables que reconoce la aplicación. */
    public const CLAVES = [
        'DB_URL',
        'DB_HOST',
        'DB_PORT',
        'DB_DATABASE',
        'DB_USERNAME',
        'DB_PASSWORD',
        'DB_SSL',
        'DB_SSL_CA',
        'DB_TIMEZONE',
        'ALLOWED_ORIGINS',
    ];

    /**
     * @param list<string> $origenesPermitidos
     */
    public function __construct(
        public readonly string $dbHost = '',
        public readonly int $dbPuerto = 3306,
        public readonly string $dbNombre = '',
        public readonly string $dbUsuario = '',
        public readonly string $dbClave = '',
        public readonly bool $dbSsl = false,
        public readonly ?string $dbSslCa = null,
        public readonly string $zonaHoraria = '-05:00',
        public readonly array $origenesPermitidos = [],
    ) {
    }

    /**
     * Carga la configuración del entorno y del config.php de la raíz, si existe.
     */
    public static function cargar(string $raizProyecto): self
    {
        $valores = [];

        foreach (self::CLAVES as $clave) {
            $valor = getenv($clave);
            if ($valor !== false) {
                $valores[$clave] = $valor;
            }
        }

        $archivo = $raizProyecto . '/config.php';
        if (is_file($archivo)) {
            $desdeArchivo = require $archivo;
            if (is_array($desdeArchivo)) {
                $valores = array_merge($valores, $desdeArchivo);
            }
        }

        return self::desdeValores($valores);
    }

    /**
     * Crea la configuración a partir de un arreglo con las claves de CLAVES.
     *
     * DB_URL (mysql://usuario:clave@host:puerto/base?ssl=true) completa los
     * datos de conexión; las variables DB_* sueltas tienen prioridad sobre ella.
     *
     * @param array<string, mixed> $valores
     */
    public static function desdeValores(array $valores): self
    {
        $texto = static fn (string $clave): string => trim((string) ($valores[$clave] ?? ''));
        $url = self::leerUrl($texto('DB_URL'));

        $puerto = $texto('DB_PORT') !== '' ? (int) $texto('DB_PORT') : ($url['puerto'] ?? 3306);
        $ssl = $texto('DB_SSL') !== '' ? self::esVerdadero($texto('DB_SSL')) : ($url['ssl'] ?? false);
        $zona = $texto('DB_TIMEZONE') !== '' ? $texto('DB_TIMEZONE') : '-05:00';

        if (preg_match('/^[+-](0\d|1[0-4]):[0-5]\d$/', $zona) !== 1) {
            throw new ConfigInvalida('DB_TIMEZONE debe tener el formato ±HH:MM, por ejemplo -05:00.');
        }

        $origenes = array_values(array_filter(array_map(
            static fn (string $origen): string => rtrim(trim($origen), '/'),
            explode(',', $texto('ALLOWED_ORIGINS')),
        )));

        return new self(
            dbHost: $texto('DB_HOST') !== '' ? $texto('DB_HOST') : ($url['host'] ?? ''),
            dbPuerto: $puerto,
            dbNombre: $texto('DB_DATABASE') !== '' ? $texto('DB_DATABASE') : ($url['base'] ?? ''),
            dbUsuario: $texto('DB_USERNAME') !== '' ? $texto('DB_USERNAME') : ($url['usuario'] ?? ''),
            // La clave no se recorta: los espacios pueden ser parte de ella.
            dbClave: self::claveDe($valores, $url),
            dbSsl: $ssl,
            dbSslCa: $texto('DB_SSL_CA') !== '' ? $texto('DB_SSL_CA') : null,
            zonaHoraria: $zona,
            origenesPermitidos: $origenes,
        );
    }

    /**
     * Datos de conexión que faltan para poder abrir la base de datos.
     *
     * @return list<string>
     */
    public function faltantesBaseDeDatos(): array
    {
        $faltantes = [];
        if ($this->dbHost === '') {
            $faltantes[] = 'DB_HOST';
        }
        if ($this->dbNombre === '') {
            $faltantes[] = 'DB_DATABASE';
        }
        if ($this->dbUsuario === '') {
            $faltantes[] = 'DB_USERNAME';
        }

        return $faltantes;
    }

    /**
     * @return array{host?: string, puerto?: int, base?: string, usuario?: string, clave?: string, ssl?: bool}
     */
    private static function leerUrl(string $url): array
    {
        if ($url === '') {
            return [];
        }

        $partes = parse_url($url);
        if ($partes === false || !in_array($partes['scheme'] ?? '', ['mysql', 'mariadb'], true)) {
            throw new ConfigInvalida('DB_URL debe tener el formato mysql://usuario:clave@host:puerto/base.');
        }

        parse_str($partes['query'] ?? '', $consulta);
        $modoSsl = strtolower((string) ($consulta['ssl-mode'] ?? $consulta['sslmode'] ?? ''));
        $ssl = self::esVerdadero((string) ($consulta['ssl'] ?? ''))
            || in_array($modoSsl, ['required', 'require', 'verify_ca', 'verify_identity', 'verify-full'], true);

        return array_filter([
            'host' => $partes['host'] ?? null,
            'puerto' => $partes['port'] ?? null,
            'base' => isset($partes['path']) ? ltrim($partes['path'], '/') : null,
            'usuario' => isset($partes['user']) ? urldecode($partes['user']) : null,
            'clave' => isset($partes['pass']) ? urldecode($partes['pass']) : null,
            'ssl' => $ssl,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');
    }

    /**
     * @param array<string, mixed>                  $valores
     * @param array{clave?: string, ...<string, mixed>} $url
     */
    private static function claveDe(array $valores, array $url): string
    {
        $clave = (string) ($valores['DB_PASSWORD'] ?? '');

        return $clave !== '' ? $clave : ($url['clave'] ?? '');
    }

    private static function esVerdadero(string $valor): bool
    {
        return in_array(strtolower($valor), ['1', 'true', 'yes', 'on', 'si', 'sí'], true);
    }
}
