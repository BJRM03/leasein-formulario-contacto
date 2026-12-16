<?php

declare(strict_types=1);

namespace Leasein\Contacto\Tests\Unit;

use Leasein\Contacto\Config;
use Leasein\Contacto\ConfigInvalida;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testLeeLasVariablesSueltas(): void
    {
        $config = Config::desdeValores([
            'DB_HOST' => 'db',
            'DB_PORT' => '3307',
            'DB_DATABASE' => 'leasein_contacto',
            'DB_USERNAME' => 'leasein',
            'DB_PASSWORD' => 'secreto',
        ]);

        self::assertSame('db', $config->dbHost);
        self::assertSame(3307, $config->dbPuerto);
        self::assertSame('leasein_contacto', $config->dbNombre);
        self::assertSame('leasein', $config->dbUsuario);
        self::assertSame('secreto', $config->dbClave);
        self::assertFalse($config->dbSsl);
        self::assertSame('-05:00', $config->zonaHoraria);
        self::assertSame([], $config->faltantesBaseDeDatos());
    }

    public function testLeeUnaUrlDeConexionConCaracteresEspecialesYSsl(): void
    {
        $config = Config::desdeValores([
            'DB_URL' => 'mysql://abc.root:p%40ss%3Aword@gateway01.us-east-1.prod.aws.tidbcloud.com:4000'
                . '/contactos?ssl=true',
        ]);

        self::assertSame('gateway01.us-east-1.prod.aws.tidbcloud.com', $config->dbHost);
        self::assertSame(4000, $config->dbPuerto);
        self::assertSame('contactos', $config->dbNombre);
        self::assertSame('abc.root', $config->dbUsuario);
        self::assertSame('p@ss:word', $config->dbClave);
        self::assertTrue($config->dbSsl);
    }

    public function testLasVariablesSueltasTienenPrioridadSobreLaUrl(): void
    {
        $config = Config::desdeValores([
            'DB_URL' => 'mysql://usuario:clave@host-url:3306/base_url?sslmode=require',
            'DB_DATABASE' => 'otra_base',
            'DB_SSL' => 'false',
        ]);

        self::assertSame('host-url', $config->dbHost);
        self::assertSame('otra_base', $config->dbNombre);
        self::assertFalse($config->dbSsl);
    }

    public function testSeparaLosOrigenesPermitidos(): void
    {
        $config = Config::desdeValores([
            'ALLOWED_ORIGINS' => ' https://leasein.pe/, https://www.leasein.pe ,, ',
        ]);

        self::assertSame(['https://leasein.pe', 'https://www.leasein.pe'], $config->origenesPermitidos);
    }

    public function testIndicaQueDatosDeConexionFaltan(): void
    {
        self::assertSame(['DB_HOST', 'DB_DATABASE', 'DB_USERNAME'], Config::desdeValores([])->faltantesBaseDeDatos());
    }

    public function testRechazaUnaUrlQueNoEsMysql(): void
    {
        $this->expectException(ConfigInvalida::class);

        Config::desdeValores(['DB_URL' => 'postgresql://usuario:clave@host/base']);
    }

    public function testRechazaUnaZonaHorariaConFormatoIncorrecto(): void
    {
        $this->expectException(ConfigInvalida::class);

        Config::desdeValores(['DB_TIMEZONE' => "-05:00'; DROP TABLE contactos; --"]);
    }
}
