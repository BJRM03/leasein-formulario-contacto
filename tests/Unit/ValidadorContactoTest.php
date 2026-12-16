<?php

declare(strict_types=1);

namespace Leasein\Contacto\Tests\Unit;

use Leasein\Contacto\ValidadorContacto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidadorContactoTest extends TestCase
{
    private const ERROR_NOMBRE_LARGO = 'El nombre debe tener entre 2 y 100 caracteres.';
    private const ERROR_NOMBRE_FORMATO = 'El nombre solo puede tener letras, espacios, apóstrofos, puntos y guiones.';
    private const ERROR_EMAIL = 'Ingresa un email válido, por ejemplo nombre@empresa.com.';

    private const VALIDOS = [
        'nombre' => 'Ana Pérez',
        'email' => 'ana@empresa.com',
        'mensaje' => 'Necesito 20 laptops para mi equipo.',
    ];

    public function testAceptaDatosValidosYDevuelveElContacto(): void
    {
        $resultado = (new ValidadorContacto())->validar(self::VALIDOS);

        self::assertTrue($resultado->esValido());
        self::assertSame([], $resultado->errores);
        self::assertSame('Ana Pérez', $resultado->contacto?->nombre);
        self::assertSame('ana@empresa.com', $resultado->contacto?->email);
        self::assertSame('Necesito 20 laptops para mi equipo.', $resultado->contacto?->mensaje);
    }

    public function testNormalizaEspaciosSaltosDeLineaYCaracteresDeControl(): void
    {
        $resultado = (new ValidadorContacto())->validar([
            'nombre' => "  María   José\t Ñúñez ",
            'email' => '  maria.jose@empresa.pe ',
            'mensaje' => "\r\n  Hola,\r\nnecesito\u{0007} una cotización.  \n",
        ]);

        self::assertTrue($resultado->esValido());
        self::assertSame('María José Ñúñez', $resultado->contacto?->nombre);
        self::assertSame('maria.jose@empresa.pe', $resultado->contacto?->email);
        self::assertSame("Hola,\nnecesito una cotización.", $resultado->contacto?->mensaje);
    }

    public function testReportaTodosLosCamposVaciosALaVez(): void
    {
        $resultado = (new ValidadorContacto())->validar([]);

        self::assertFalse($resultado->esValido());
        self::assertNull($resultado->contacto);
        self::assertSame([
            'nombre' => 'Ingresa tu nombre.',
            'email' => 'Ingresa tu email.',
            'mensaje' => 'Escribe tu mensaje.',
        ], $resultado->errores);
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function datosInvalidos(): iterable
    {
        yield 'nombre solo con espacios' => ['nombre', "   \t ", 'Ingresa tu nombre.'];
        yield 'nombre de una letra' => ['nombre', 'A', self::ERROR_NOMBRE_LARGO];
        yield 'nombre demasiado largo' => ['nombre', str_repeat('a', 101), self::ERROR_NOMBRE_LARGO];
        yield 'nombre con números' => ['nombre', 'Ana 123', self::ERROR_NOMBRE_FORMATO];
        yield 'nombre con etiquetas HTML' => ['nombre', '<script>', self::ERROR_NOMBRE_FORMATO];
        yield 'nombre que no es texto' => ['nombre', ['Ana'], 'Ingresa tu nombre.'];
        yield 'email vacío' => ['email', '', 'Ingresa tu email.'];
        yield 'email sin arroba' => ['email', 'ana.empresa.com', self::ERROR_EMAIL];
        yield 'email sin dominio' => ['email', 'ana@', self::ERROR_EMAIL];
        yield 'email sin extensión' => ['email', 'ana@empresa', self::ERROR_EMAIL];
        yield 'email con espacio' => ['email', 'ana maria@empresa.com', self::ERROR_EMAIL];
        yield 'email con puntos seguidos' => ['email', 'ana..maria@empresa.com', self::ERROR_EMAIL];
        yield 'email que empieza con punto' => ['email', '.ana@empresa.com', self::ERROR_EMAIL];
        yield 'email con dos arrobas' => ['email', 'ana@@empresa.com', self::ERROR_EMAIL];
        yield 'email demasiado largo' => [
            'email',
            str_repeat('a', 245) . '@empresa.com',
            'El email no puede superar los 254 caracteres.',
        ];
        yield 'mensaje vacío' => ['mensaje', "  \n  ", 'Escribe tu mensaje.'];
        yield 'mensaje muy corto' => ['mensaje', 'Hola', 'El mensaje debe tener al menos 10 caracteres.'];
        yield 'mensaje demasiado largo' => [
            'mensaje',
            str_repeat('ñ', 1001),
            'El mensaje no puede superar los 1000 caracteres.',
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function testRechazaDatosInvalidosConUnMensajeClaro(string $campo, mixed $valor, string $error): void
    {
        $resultado = (new ValidadorContacto())->validar([$campo => $valor] + self::VALIDOS);

        self::assertFalse($resultado->esValido());
        self::assertSame([$campo => $error], $resultado->errores);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nombresValidos(): iterable
    {
        yield 'con tildes y ñ' => ['José Ñahui'];
        yield 'con apóstrofo' => ["D'Angelo"];
        yield 'con guion' => ['Ana-María'];
        yield 'con punto' => ['Ma. Fernanda'];
        yield 'en otro alfabeto' => ['Łukasz'];
    }

    #[DataProvider('nombresValidos')]
    public function testAceptaNombresReales(string $nombre): void
    {
        self::assertTrue((new ValidadorContacto())->validar(['nombre' => $nombre] + self::VALIDOS)->esValido());
    }

    public function testCuentaCaracteresNoBytes(): void
    {
        $mensaje = str_repeat('ñ', 1000);

        self::assertTrue((new ValidadorContacto())->validar(['mensaje' => $mensaje] + self::VALIDOS)->esValido());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function emailsValidos(): iterable
    {
        yield 'simple' => ['ana@empresa.com'];
        yield 'con subdominio' => ['ventas@lima.empresa.com.pe'];
        yield 'con más y punto' => ['ana.perez+leasein@empresa.io'];
        yield 'con guion en el dominio' => ['ana@mi-empresa.pe'];
    }

    #[DataProvider('emailsValidos')]
    public function testAceptaEmailsValidos(string $email): void
    {
        self::assertTrue(ValidadorContacto::esEmailValido($email));
    }
}
