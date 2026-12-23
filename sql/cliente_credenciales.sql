-- Usuario y clave SOL de cada cliente. La clave se guarda cifrada con encryption.key (.env):
-- si esa llave se pierde o cambia, las claves guardadas no se pueden recuperar.
CREATE TABLE IF NOT EXISTS cliente_credenciales (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id INT UNSIGNED NOT NULL,
    tipo VARCHAR(20) NOT NULL DEFAULT 'sol',
    usuario VARCHAR(100) NOT NULL,
    clave_cifrada TEXT NOT NULL,
    usuario_id INT UNSIGNED DEFAULT NULL COMMENT 'quien la actualizo por ultima vez',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cliente_tipo (cliente_id, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de quien vio, copio o cambio las claves (no guarda la clave).
CREATE TABLE IF NOT EXISTS cliente_credenciales_accesos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id INT UNSIGNED NOT NULL,
    tipo VARCHAR(20) NOT NULL DEFAULT 'sol',
    accion ENUM('ver','copiar','crear','editar','ingresar','robot') NOT NULL,
    usuario_id INT UNSIGNED DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cliente (cliente_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Para quien ya habia creado la tabla sin las acciones 'ingresar' (Entrar a SOL) y 'robot' (buzon SOL).
ALTER TABLE cliente_credenciales_accesos
    MODIFY accion ENUM('ver','copiar','crear','editar','ingresar','robot') NOT NULL;
