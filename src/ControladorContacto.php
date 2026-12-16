<?php

declare(strict_types=1);

namespace Leasein\Contacto;

use Closure;
use JsonException;
use Throwable;

/**
 * Procesa POST /api/contacto.php: valida, guarda y responde en JSON.
 *
 * No depende de variables globales: recibe la Solicitud y devuelve una
 * Respuesta, así se puede probar sin servidor web ni base de datos.
 */
final class ControladorContacto
{
    public const MAX_BYTES = 10_000;
    public const MENSAJE_EXITO = 'Gracias por contactarnos';

    /** Campo trampa: las personas no lo ven; los bots que lo llenan se ignoran. */
    public const CAMPO_TRAMPA = 'sitio_web';

    /** @var Closure(): RepositorioContactos */
    private readonly Closure $crearRepositorio;

    /** @var Closure(Throwable): void */
    private readonly Closure $registrarError;

    /**
     * @param Closure(): RepositorioContactos $crearRepositorio Se llama solo si hay que guardar,
     *                                                          así un envío inválido no abre la base de datos.
     * @param list<string>                    $origenesPermitidos Orígenes que pueden llamar al endpoint
     *                                                          desde otro dominio (CORS), p. ej. el sitio WordPress.
     * @param (Closure(Throwable): void)|null $registrarError
     */
    public function __construct(
        private readonly ValidadorContacto $validador,
        Closure $crearRepositorio,
        private readonly array $origenesPermitidos = [],
        ?Closure $registrarError = null,
    ) {
        $this->crearRepositorio = $crearRepositorio;
        $this->registrarError = $registrarError ?? static function (Throwable $error): void {
            error_log(sprintf('[contacto] %s: %s', $error::class, $error->getMessage()));
        };
    }

    public function manejar(Solicitud $solicitud): Respuesta
    {
        return $this->procesar($solicitud)->conCabeceras($this->cabecerasCors($solicitud));
    }

    private function procesar(Solicitud $solicitud): Respuesta
    {
        if ($solicitud->metodo === 'OPTIONS') {
            return new Respuesta(204, null, ['Allow' => 'POST, OPTIONS']);
        }

        if ($solicitud->metodo !== 'POST') {
            return Respuesta::json(
                405,
                ['ok' => false, 'mensaje' => 'Método no permitido. Envía el formulario con POST.'],
                ['Allow' => 'POST, OPTIONS'],
            );
        }

        if (strlen($solicitud->cuerpo) > self::MAX_BYTES) {
            return Respuesta::json(413, ['ok' => false, 'mensaje' => 'El contenido enviado es demasiado grande.']);
        }

        $datos = $this->leerDatos($solicitud);
        if ($datos === null) {
            return Respuesta::json(400, [
                'ok' => false,
                'mensaje' => 'El cuerpo de la solicitud no es un JSON válido.',
            ]);
        }

        if (!self::esUtf8($datos)) {
            return Respuesta::json(400, [
                'ok' => false,
                'mensaje' => 'Los datos enviados deben estar codificados en UTF-8.',
            ]);
        }

        if (is_string($datos[self::CAMPO_TRAMPA] ?? null) && trim($datos[self::CAMPO_TRAMPA]) !== '') {
            // Respuesta idéntica a un envío correcto para no darle pistas al bot.
            return $this->exito();
        }

        $resultado = $this->validador->validar($datos);
        if (!$resultado->esValido()) {
            return Respuesta::json(422, [
                'ok' => false,
                'mensaje' => 'Revisa los campos marcados.',
                'errores' => $resultado->errores,
            ]);
        }

        try {
            ($this->crearRepositorio)()->guardar($resultado->contacto);
        } catch (Throwable $error) {
            ($this->registrarError)($error);

            return Respuesta::json(500, [
                'ok' => false,
                'mensaje' => 'No pudimos guardar tu mensaje. Inténtalo de nuevo en unos minutos.',
            ]);
        }

        return $this->exito();
    }

    private function exito(): Respuesta
    {
        return Respuesta::json(201, ['ok' => true, 'mensaje' => self::MENSAJE_EXITO]);
    }

    /**
     * @return array<string, mixed>|null null si el JSON no es un objeto válido.
     */
    private function leerDatos(Solicitud $solicitud): ?array
    {
        if (!$solicitud->esJson()) {
            return $solicitud->formulario;
        }

        try {
            $datos = json_decode($solicitud->cuerpo, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($datos) && !array_is_list($datos) ? $datos : null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private static function esUtf8(array $datos): bool
    {
        foreach ($datos as $valor) {
            if (is_string($valor) && !mb_check_encoding($valor, 'UTF-8')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function cabecerasCors(Solicitud $solicitud): array
    {
        $origen = rtrim($solicitud->cabecera('origin'), '/');
        if ($origen === '' || !in_array($origen, $this->origenesPermitidos, true)) {
            return [];
        }

        $cabeceras = ['Access-Control-Allow-Origin' => $origen, 'Vary' => 'Origin'];

        if ($solicitud->metodo === 'OPTIONS') {
            $cabeceras += [
                'Access-Control-Allow-Methods' => 'POST, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Accept',
                'Access-Control-Max-Age' => '86400',
            ];
        }

        return $cabeceras;
    }
}
