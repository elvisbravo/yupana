-- Buzon SOL de los clientes, llenado por el robot (proyecto yupana-buzon).
CREATE TABLE IF NOT EXISTS sunat_notificaciones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id INT UNSIGNED NOT NULL,
    bandeja ENUM('mensajes','notificaciones') NOT NULL,
    fecha DATETIME NOT NULL COMMENT 'fecha en que SUNAT la deposito',
    asunto VARCHAR(500) NOT NULL,
    etiqueta VARCHAR(100) DEFAULT NULL COMMENT 'etiqueta que le pone SUNAT, ej. fiscalizacion',
    leido_sunat TINYINT(1) DEFAULT NULL,
    huella CHAR(40) NOT NULL COMMENT 'evita guardar dos veces la misma',
    estado ENUM('nueva','atendida','historial') NOT NULL DEFAULT 'nueva' COMMENT 'historial: ya era antigua en la primera revision',
    atendida_por INT UNSIGNED DEFAULT NULL,
    atendida_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_huella (cliente_id, huella),
    KEY idx_estado_fecha (estado, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada intento de revision. 'ok' es el unico resultado que significa buzon leido completo.
CREATE TABLE IF NOT EXISTS sunat_revisiones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id INT UNSIGNED NOT NULL,
    resultado VARCHAR(30) NOT NULL,
    detalle VARCHAR(255) DEFAULT NULL,
    nuevas INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cliente (cliente_id, created_at),
    KEY idx_cliente_resultado (cliente_id, resultado, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entrada de menu "Buzon SUNAT" dentro de Clientes, para Administrador, Socio, Contador y Asistente.
SET NAMES utf8mb4;
INSERT INTO modulos (padre_id, codigo, nombre, descripcion, icono, ruta, orden, activo)
SELECT 2, 'clientes.buzon_sunat', 'Buzón SUNAT', 'Mensajes y notificaciones del buzón SOL de los clientes', 'inbox', '/buzon-sunat', 22, 1
WHERE NOT EXISTS (SELECT 1 FROM modulos WHERE codigo = 'clientes.buzon_sunat');

INSERT INTO roles_modulos (rol_id, modulo_id)
SELECT r.id, m.id FROM roles r JOIN modulos m ON m.codigo = 'clientes.buzon_sunat'
WHERE r.codigo IN ('ADMIN', 'SOCIO', 'CONTADOR', 'ASISTENTE')
    AND NOT EXISTS (SELECT 1 FROM roles_modulos x WHERE x.rol_id = r.id AND x.modulo_id = m.id);
