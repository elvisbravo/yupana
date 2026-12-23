-- El menu "Dashboard" apuntaba a /dashboard, que no existe: la pagina de inicio es /home.
UPDATE modulos SET ruta = '/home' WHERE codigo = 'dashboard' AND ruta = '/dashboard';

-- "Asignar Rol" (/usuarios/rol) nunca tuvo pantalla: el rol se elige al editar el usuario. Se oculta, no se borra.
UPDATE modulos SET activo = 0 WHERE codigo = 'usuarios.rol' AND ruta = '/usuarios/rol';
