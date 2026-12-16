<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/** Datos de la petición HTTP que necesita el controlador. */
final class Solicitud
{
    /**
     * @param array<string, string> $cabeceras  Nombres en minúsculas.
     * @param array<string, mixed>  $formulario Campos de un envío application/x-www-form-urlencoded o multipart.
     */
    public function __construct(
        public readonly string $metodo,
        public readonly array $cabeceras = [],
        public readonly string $cuerpo = '',
        public readonly array $formulario = [],
    ) {
    }

    public static function desdeGlobales(int $maxBytes): self
    {
        $cabeceras = [];
        foreach ($_SERVER as $clave => $valor) {
            if (str_starts_with($clave, 'HTTP_')) {
                $cabeceras[strtolower(str_replace('_', '-', substr($clave, 5)))] = (string) $valor;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $cabeceras['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        // Lee como máximo un byte más del límite: alcanza para saber si lo supera.
        $cuerpo = (string) file_get_contents('php://input', false, null, 0, $maxBytes + 1);

        return new self(
            metodo: strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            cabeceras: $cabeceras,
            cuerpo: $cuerpo,
            formulario: $_POST,
        );
    }

    public function cabecera(string $nombre): string
    {
        return $this->cabeceras[strtolower($nombre)] ?? '';
    }

    public function esJson(): bool
    {
        return str_starts_with(strtolower($this->cabecera('content-type')), 'application/json');
    }
}
