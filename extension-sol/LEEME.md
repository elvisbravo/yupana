# Extensión "Yupana - Entrar a SOL"

## Instalar (en cada computadora)
1. Copia esta carpeta `extension-sol` a un lugar fijo (si la borras o la mueves, la extensión deja de funcionar).
2. En Chrome abre `chrome://extensions` (en Edge, `edge://extensions`).
3. Activa **Modo de desarrollador**.
4. Pulsa **Cargar descomprimida** (en Edge, **Cargar desempaquetada**) y elige la carpeta.
5. Recarga la página de Yupana.

## Usar
En Clientes, abre el menú de un cliente con clave registrada y pulsa **Entrar a SOL**.

Antes de entrar, la extensión cierra la sesión de SUNAT del cliente anterior. Si quedan pestañas de SUNAT abiertas,
pide confirmación y las cierra: se pierde lo que no se haya enviado en ellas.

Para tener dos clientes abiertos a la vez, usa dos perfiles de Chrome, cada uno con la extensión instalada.

## Actualizar
Después de cambiar los archivos, pulsa el botón de recargar de la extensión y recarga Yupana.

La extensión funciona en `groupyupana.com` y en `localhost`. No guarda las claves: las tiene en memoria
solo hasta llenar el ingreso (60 segundos como máximo).
