-- Tabla donde se guardan los mensajes del formulario de contacto.
-- Es idempotente: se puede ejecutar varias veces sin perder datos.
-- Compatible con MySQL 8, MariaDB 10.4+ y TiDB.

CREATE TABLE IF NOT EXISTS contactos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contactos_fecha_envio (fecha_envio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
