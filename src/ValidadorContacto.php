<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/**
 * Valida y normaliza los datos del formulario.
 *
 * Aplica las mismas reglas y mensajes que public/assets/validacion.js, para
 * que el navegador y el servidor respondan igual. El servidor no confía en la
 * validación del navegador: siempre vuelve a validar.
 */
final class ValidadorContacto
{
    public const NOMBRE_MIN = 2;
    public const NOMBRE_MAX = 100;
    public const EMAIL_MAX = 254;
    public const MENSAJE_MIN = 10;
    public const MENSAJE_MAX = 1000;

    /** Letras de cualquier idioma (tildes, ñ), espacios, apóstrofos, puntos y guiones. */
    private const PATRON_NOMBRE = "/^[\\p{L}\\p{M}][\\p{L}\\p{M} '.\\-]*$/u";

    /** usuario@dominio.tld con un dominio de etiquetas válidas y un TLD de 2+ letras. */
    private const PATRON_EMAIL = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?'
        . '(?:\.[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/';

    /**
     * @param array<string, mixed> $datos Datos recibidos (JSON o formulario).
     */
    public function validar(array $datos): ResultadoValidacion
    {
        $nombre = self::normalizarLinea($datos['nombre'] ?? null);
        $email = self::normalizarLinea($datos['email'] ?? null);
        $mensaje = self::normalizarMensaje($datos['mensaje'] ?? null);

        $errores = array_filter([
            'nombre' => self::errorNombre($nombre),
            'email' => self::errorEmail($email),
            'mensaje' => self::errorMensaje($mensaje),
        ]);

        if ($errores !== []) {
            return new ResultadoValidacion(null, $errores);
        }

        return new ResultadoValidacion(new Contacto($nombre, $email, $mensaje), []);
    }

    public static function esEmailValido(string $email): bool
    {
        if (preg_match(self::PATRON_EMAIL, $email) !== 1) {
            return false;
        }

        $usuario = strstr($email, '@', true);

        return !str_contains($email, '..')
            && !str_starts_with((string) $usuario, '.')
            && !str_ends_with((string) $usuario, '.')
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private static function errorNombre(string $nombre): ?string
    {
        $largo = mb_strlen($nombre);

        return match (true) {
            $nombre === '' => 'Ingresa tu nombre.',
            $largo < self::NOMBRE_MIN || $largo > self::NOMBRE_MAX => sprintf(
                'El nombre debe tener entre %d y %d caracteres.',
                self::NOMBRE_MIN,
                self::NOMBRE_MAX,
            ),
            preg_match(self::PATRON_NOMBRE, $nombre) !== 1 =>
                'El nombre solo puede tener letras, espacios, apóstrofos, puntos y guiones.',
            default => null,
        };
    }

    private static function errorEmail(string $email): ?string
    {
        return match (true) {
            $email === '' => 'Ingresa tu email.',
            mb_strlen($email) > self::EMAIL_MAX => sprintf(
                'El email no puede superar los %d caracteres.',
                self::EMAIL_MAX,
            ),
            !self::esEmailValido($email) => 'Ingresa un email válido, por ejemplo nombre@empresa.com.',
            default => null,
        };
    }

    private static function errorMensaje(string $mensaje): ?string
    {
        $largo = mb_strlen($mensaje);

        return match (true) {
            $mensaje === '' => 'Escribe tu mensaje.',
            $largo < self::MENSAJE_MIN => sprintf(
                'El mensaje debe tener al menos %d caracteres.',
                self::MENSAJE_MIN,
            ),
            $largo > self::MENSAJE_MAX => sprintf(
                'El mensaje no puede superar los %d caracteres.',
                self::MENSAJE_MAX,
            ),
            default => null,
        };
    }

    /** Texto de una línea: sin caracteres de control y con un solo espacio entre palabras. */
    private static function normalizarLinea(mixed $valor): string
    {
        $texto = self::textoSeguro($valor);
        $texto = (string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $texto);

        return self::recortar((string) preg_replace('/[\s\p{Z}]+/u', ' ', $texto));
    }

    /** Texto multilínea: conserva los saltos de línea y quita otros caracteres de control. */
    private static function normalizarMensaje(mixed $valor): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", self::textoSeguro($valor));
        $texto = (string) preg_replace('/[^\P{Cc}\n\t]/u', '', $texto);

        return self::recortar($texto);
    }

    private static function textoSeguro(mixed $valor): string
    {
        if (!is_string($valor) && !is_int($valor) && !is_float($valor)) {
            return '';
        }

        $texto = (string) $valor;

        return mb_check_encoding($texto, 'UTF-8') ? $texto : '';
    }

    private static function recortar(string $texto): string
    {
        return (string) preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $texto);
    }
}
