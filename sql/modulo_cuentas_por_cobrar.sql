-- Entrada de menu "Cuentas por Cobrar" dentro de Cobros y Pagos (visible para los mismos roles que Deuda Acumulada).
INSERT INTO modulos (id, padre_id, codigo, nombre, descripcion, icono, ruta, orden, activo)
VALUES (101, 6, 'cobros.cuentas', 'Cuentas por Cobrar', 'Saldo de facturas por cliente y registro de pagos', 'wallet', '/cobros/cuentas', 35, 1);

INSERT INTO roles_modulos (rol_id, modulo_id) VALUES (1, 101), (2, 101), (3, 101), (4, 101);
