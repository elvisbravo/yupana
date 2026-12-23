-- Mensajes del formulario de contacto de la pagina web (pantalla /solicitudes).
-- No borra nada: solo crea la tabla si no existe.
CREATE TABLE IF NOT EXISTS solicitudes_contacto (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombres    VARCHAR(120) NOT NULL,
    apellidos  VARCHAR(120) NOT NULL,
    email      VARCHAR(180) NOT NULL,
    telefono   VARCHAR(20)  NULL,
    servicio   VARCHAR(120) NULL,
    mensaje    TEXT         NOT NULL,
    leido      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NULL,
    PRIMARY KEY (id),
    KEY idx_solicitudes_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Opcion "Solicitudes web" del menu, debajo de Clientes, solo para el Administrador.
INSERT INTO modulos (padre_id, codigo, nombre, descripcion, icono, ruta, orden, activo)
SELECT NULL, 'solicitudes', 'Solicitudes web', 'Mensajes del formulario de contacto de la página web', 'mail', '/solicitudes', 25, 1
WHERE NOT EXISTS (SELECT 1 FROM modulos WHERE codigo = 'solicitudes');

INSERT INTO roles_modulos (rol_id, modulo_id)
SELECT r.id, m.id FROM roles r JOIN modulos m ON m.codigo = 'solicitudes'
WHERE r.codigo = 'ADMIN'
    AND NOT EXISTS (SELECT 1 FROM roles_modulos x WHERE x.rol_id = r.id AND x.modulo_id = m.id);
