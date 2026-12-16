<?php

declare(strict_types=1);

namespace Leasein\Contacto\Tests\Unit;

use Leasein\Contacto\ControladorContacto;
use Leasein\Contacto\RepositorioContactos;
use Leasein\Contacto\Respuesta;
use Leasein\Contacto\Solicitud;
use Leasein\Contacto\ValidadorContacto;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

final class ControladorContactoTest extends TestCase
{
    private RepositorioEnMemoria $repositorio;

    private int $repositoriosCreados = 0;

    /** @var list<Throwable> */
    private array $erroresRegistrados = [];

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioEnMemoria();
    }

    public function testGuardaUnEnvioJsonValidoYAgradece(): void
    {
        $respuesta = $this->enviarJson([
            'nombre' => ' Ana Pérez ',
            'email' => 'ana@empresa.com',
            'mensaje' => 'Necesito 20 laptops para mi equipo.',
        ]);

        self::assertSame(201, $respuesta->estado);
        self::assertSame(['ok' => true, 'mensaje' => 'Gracias por contactarnos'], $respuesta->cuerpo);
        self::assertCount(1, $this->repositorio->guardados);
        self::assertSame('Ana Pérez', $this->repositorio->guardados[0]->nombre);
    }

    public function testTambienAceptaUnFormularioClasico(): void
    {
        $respuesta = $this->controlador()->manejar(new Solicitud(
            'POST',
            ['content-type' => 'application/x-www-form-urlencoded'],
            'nombre=Ana',
            ['nombre' => 'Ana', 'email' => 'ana@empresa.com', 'mensaje' => 'Hola, quiero una cotización.'],
        ));

        self::assertSame(201, $respuesta->estado);
        self::assertCount(1, $this->repositorio->guardados);
    }

    public function testDevuelveLosErroresPorCampoSinTocarLaBaseDeDatos(): void
    {
        $respuesta = $this->enviarJson(['nombre' => '', 'email' => 'no-es-un-email', 'mensaje' => 'Hola']);

        self::assertSame(422, $respuesta->estado);
        self::assertSame(false, $respuesta->cuerpo['ok'] ?? null);
        self::assertSame([
            'nombre' => 'Ingresa tu nombre.',
            'email' => 'Ingresa un email válido, por ejemplo nombre@empresa.com.',
            'mensaje' => 'El mensaje debe tener al menos 10 caracteres.',
        ], $respuesta->cuerpo['errores'] ?? null);
        self::assertSame(0, $this->repositoriosCreados);
    }

    public function testRechazaJsonMalFormado(): void
    {
        $respuesta = $this->controlador()->manejar(
            new Solicitud('POST', ['content-type' => 'application/json'], '{"nombre": "Ana",'),
        );

        self::assertSame(400, $respuesta->estado);
        self::assertSame(0, $this->repositoriosCreados);
    }

    public function testRechazaJsonQueNoEsUnObjeto(): void
    {
        $respuesta = $this->controlador()->manejar(
            new Solicitud('POST', ['content-type' => 'application/json; charset=utf-8'], '["Ana"]'),
        );

        self::assertSame(400, $respuesta->estado);
    }

    public function testRechazaUnFormularioQueNoEstaEnUtf8(): void
    {
        $respuesta = $this->controlador()->manejar(new Solicitud(
            'POST',
            ['content-type' => 'application/x-www-form-urlencoded'],
            '',
            ['nombre' => 'Ana', 'email' => 'ana@empresa.com', 'mensaje' => "Cotizaci\xF3n de laptops"],
        ));

        self::assertSame(400, $respuesta->estado);
        self::assertSame('Los datos enviados deben estar codificados en UTF-8.', $respuesta->cuerpo['mensaje'] ?? null);
        self::assertSame(0, $this->repositoriosCreados);
    }

    public function testRechazaCuerposDemasiadoGrandes(): void
    {
        $respuesta = $this->controlador()->manejar(new Solicitud(
            'POST',
            ['content-type' => 'application/json'],
            str_repeat('a', ControladorContacto::MAX_BYTES + 1),
        ));

        self::assertSame(413, $respuesta->estado);
    }

    public function testSoloPermitePost(): void
    {
        $respuesta = $this->controlador()->manejar(new Solicitud('GET'));

        self::assertSame(405, $respuesta->estado);
        self::assertSame('POST, OPTIONS', $respuesta->cabeceras['Allow'] ?? null);
    }

    public function testIgnoraEnSilencioLosEnviosQueLlenanElCampoTrampa(): void
    {
        $respuesta = $this->enviarJson([
            'nombre' => 'Bot',
            'email' => 'bot@spam.com',
            'mensaje' => 'Compra seguidores baratos.',
            'sitio_web' => 'https://spam.example',
        ]);

        self::assertSame(201, $respuesta->estado);
        self::assertSame([], $this->repositorio->guardados);
    }

    public function testResponde500SinDetallesSiFallaLaBaseDeDatos(): void
    {
        $controlador = new ControladorContacto(
            new ValidadorContacto(),
            static fn (): RepositorioContactos => throw new RuntimeException(
                'SQLSTATE[HY000] [2002] Connection refused',
            ),
            [],
            function (Throwable $error): void {
                $this->erroresRegistrados[] = $error;
            },
        );

        $respuesta = $controlador->manejar($this->solicitudJson([
            'nombre' => 'Ana',
            'email' => 'ana@empresa.com',
            'mensaje' => 'Necesito una cotización.',
        ]));

        self::assertSame(500, $respuesta->estado);
        self::assertStringNotContainsString('SQLSTATE', (string) json_encode($respuesta->cuerpo));
        self::assertCount(1, $this->erroresRegistrados);
    }

    public function testPermiteLaPreflightCorsDeUnOrigenAutorizado(): void
    {
        $respuesta = $this->controlador(['https://leasein.pe'])->manejar(
            new Solicitud('OPTIONS', ['origin' => 'https://leasein.pe']),
        );

        self::assertSame(204, $respuesta->estado);
        self::assertSame('https://leasein.pe', $respuesta->cabeceras['Access-Control-Allow-Origin'] ?? null);
        self::assertSame('POST, OPTIONS', $respuesta->cabeceras['Access-Control-Allow-Methods'] ?? null);
    }

    public function testNoAgregaCabecerasCorsParaOrigenesNoAutorizados(): void
    {
        $respuesta = $this->controlador(['https://leasein.pe'])->manejar(new Solicitud(
            'POST',
            ['origin' => 'https://otro-sitio.com', 'content-type' => 'application/json'],
            '{}',
        ));

        self::assertArrayNotHasKey('Access-Control-Allow-Origin', $respuesta->cabeceras);
    }

    /**
     * @param list<string> $origenes
     */
    private function controlador(array $origenes = []): ControladorContacto
    {
        $repositorio = $this->repositorio;

        return new ControladorContacto(
            new ValidadorContacto(),
            function () use ($repositorio): RepositorioContactos {
                $this->repositoriosCreados++;

                return $repositorio;
            },
            $origenes,
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function enviarJson(array $datos): Respuesta
    {
        return $this->controlador()->manejar($this->solicitudJson($datos));
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function solicitudJson(array $datos): Solicitud
    {
        return new Solicitud('POST', ['content-type' => 'application/json'], (string) json_encode($datos));
    }
}
