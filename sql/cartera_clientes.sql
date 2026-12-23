-- Cartera: quien lleva a cada cliente (un responsable y varios apoyos), con historial. No borra nada.
CREATE TABLE IF NOT EXISTS cliente_responsables (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cliente_id   INT UNSIGNED NOT NULL,
    usuario_id   INT UNSIGNED NOT NULL,
    tipo         ENUM('responsable','apoyo') NOT NULL,
    desde        DATETIME NOT NULL,
    hasta        DATETIME NULL COMMENT 'NULL = vigente',
    asignado_por INT UNSIGNED NULL,
    cerrado_por  INT UNSIGNED NULL,
    PRIMARY KEY (id),
    KEY idx_cliente_vigente (cliente_id, hasta),
    KEY idx_usuario_vigente (usuario_id, hasta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Opcion "Cartera" dentro de Clientes, solo para Administrador y Socio.
INSERT INTO modulos (padre_id, codigo, nombre, descripcion, icono, ruta, orden, activo)
SELECT 2, 'clientes.cartera', 'Cartera', 'Reparto de clientes entre contadores y asistentes', 'users', '/cartera', 22, 1
WHERE NOT EXISTS (SELECT 1 FROM modulos WHERE codigo = 'clientes.cartera');

INSERT INTO roles_modulos (rol_id, modulo_id)
SELECT r.id, m.id FROM roles r JOIN modulos m ON m.codigo = 'clientes.cartera'
WHERE r.codigo IN ('ADMIN', 'SOCIO')
    AND NOT EXISTS (SELECT 1 FROM roles_modulos x WHERE x.rol_id = r.id AND x.modulo_id = m.id);
