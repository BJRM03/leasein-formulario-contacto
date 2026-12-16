<?php

/*
 * Configuración para hosting compartido o instalación manual, donde no hay
 * variables de entorno. Cópialo como config.php (ignorado por Git) y completa
 * los datos de tu base de datos MySQL:
 *
 *   cp config.example.php config.php
 *
 * Con Docker o Render no hace falta: la configuración llega por variables de
 * entorno con estos mismos nombres.
 */

return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'leasein_contacto',
    'DB_USERNAME' => 'leasein',
    'DB_PASSWORD' => '',

    // Alternativa a los cinco valores anteriores, en una sola línea:
    // 'DB_URL' => 'mysql://usuario:clave@host:3306/base',

    // true para conexiones cifradas (obligatorio en TiDB Cloud y otros servicios en la nube).
    'DB_SSL' => 'false',

    // Zona horaria de fecha_envio. Lima es UTC-5 todo el año.
    'DB_TIMEZONE' => '-05:00',

    // Sitios que pueden enviar el formulario desde otro dominio (por ejemplo, el
    // WordPress donde se pega el bloque de Elementor), separados por comas.
    'ALLOWED_ORIGINS' => '',
];
