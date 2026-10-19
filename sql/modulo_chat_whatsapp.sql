-- Entrada de menu "Chat WhatsApp" dentro de Mensajes (visible para los mismos roles que Crear/Listado de Mensajes).
INSERT INTO modulos (id, padre_id, codigo, nombre, descripcion, icono, ruta, orden, activo)
VALUES (102, 90, 'whatsapp.chat', 'Chat WhatsApp', 'Conversaciones de WhatsApp con clientes y contactos', 'message-circle', '/chat-web-whatsapp', 4, 1);

INSERT INTO roles_modulos (rol_id, modulo_id) VALUES (1, 102), (2, 102), (3, 102), (4, 102);
