<?php

declare(strict_types=1);

namespace Leasein\Contacto;

/** Respuesta HTTP inmutable; enviar() la escribe en la salida. */
final class Respuesta
{
    /**
     * @param array<string, mixed>|null $cuerpo
     * @param array<string, string>     $cabeceras
     */
    public function __construct(
        public readonly int $estado,
        public readonly ?array $cuerpo = null,
        public readonly array $cabeceras = [],
    ) {
    }

    /**
     * @param array<string, mixed>  $cuerpo
     * @param array<string, string> $cabeceras
     */
    public static function json(int $estado, array $cuerpo, array $cabeceras = []): self
    {
        return new self($estado, $cuerpo, $cabeceras);
    }

    /**
     * @param array<string, string> $cabeceras
     */
    public function conCabeceras(array $cabeceras): self
    {
        return new self($this->estado, $this->cuerpo, array_merge($this->cabeceras, $cabeceras));
    }

    public function enviar(): void
    {
        http_response_code($this->estado);
        header('Cache-Control: no-store');

        foreach ($this->cabeceras as $nombre => $valor) {
            header("{$nombre}: {$valor}");
        }

        if ($this->cuerpo !== null) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($this->cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
    }
}
