<?php

declare(strict_types=1);

namespace Leasein\Contacto\Tests\Integracion;

use DateTimeImmutable;
use DateTimeZone;
use Leasein\Contacto\BaseDeDatos;
use Leasein\Contacto\Config;
use Leasein\Contacto\Contacto;
use Leasein\Contacto\Migrador;
use Leasein\Contacto\RepositorioContactosMysql;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Prueba contra un MySQL real. Se omite si no hay base de datos configurada
 * (variables DB_* o DB_URL); en CI corre contra el servicio MySQL de GitHub Actions.
 */
final class RepositorioContactosMysqlTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $config = Config::cargar(dirname(__DIR__, 2));
        if ($config->faltantesBaseDeDatos() !== []) {
            self::markTestSkipped('Sin base de datos MySQL configurada (DB_HOST, DB_DATABASE, DB_USERNAME).');
        }

        $this->pdo = BaseDeDatos::conectar($config);
        Migrador::aplicar($this->pdo, dirname(__DIR__, 2) . '/database/schema.sql');
        $this->pdo->exec('DELETE FROM contactos');
    }

    public function testElEsquemaSePuedeAplicarVariasVeces(): void
    {
        self::assertSame(1, Migrador::aplicar($this->pdo, dirname(__DIR__, 2) . '/database/schema.sql'));
    }

    public function testGuardaElContactoConSuFechaDeEnvioEnHoraDeLima(): void
    {
        $repositorio = new RepositorioContactosMysql($this->pdo);

        $id = $repositorio->guardar(new Contacto(
            'José Ñahui',
            'jose@empresa.pe',
            "Hola,\nnecesito 10 monitores. Gracias 🙂",
        ));

        $fila = $this->pdo->query("SELECT * FROM contactos WHERE id = {$id}")->fetch();

        self::assertIsArray($fila);
        self::assertSame('José Ñahui', $fila['nombre']);
        self::assertSame('jose@empresa.pe', $fila['email']);
        self::assertSame("Hola,\nnecesito 10 monitores. Gracias 🙂", $fila['mensaje']);

        $lima = new DateTimeZone('America/Lima');
        $fecha = new DateTimeImmutable($fila['fecha_envio'], $lima);
        self::assertLessThan(120, abs((new DateTimeImmutable('now', $lima))->getTimestamp() - $fecha->getTimestamp()));
    }

    public function testLosIdsSonIncrementales(): void
    {
        $repositorio = new RepositorioContactosMysql($this->pdo);
        $contacto = new Contacto('Ana', 'ana@empresa.com', 'Mensaje de prueba.');

        self::assertGreaterThan($repositorio->guardar($contacto), $repositorio->guardar($contacto));
        self::assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM contactos')->fetchColumn());
    }
}
