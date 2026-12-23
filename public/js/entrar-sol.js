// Entra a SUNAT SOL con la extensión "Yupana - Entrar a SOL" (carpeta extension-sol), que marca la página al cargarse.
window.entrarASol = function (clienteId) {
    'use strict';

    if (!document.documentElement.dataset.yupanaSol) {
        return Promise.reject(new Error('Falta la extensión "Yupana - Entrar a SOL" en este navegador. '
            + 'Instálala y recarga la página, o copia los datos desde Clientes > Claves SOL.'));
    }
    var datos = new FormData();
    datos.append('accion', 'ingresar');
    return fetch('/clientes/claves-sol/' + clienteId + '/revelar', {
        method: 'POST', body: datos, headers: { 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.success) throw new Error(res.message || 'No se pudo obtener la clave.');
            window.postMessage({
                tipo: 'YUPANA_SOL_ENTRAR',
                datos: { ruc: res.ruc, usuario: res.usuario, clave: res.clave },
            }, location.origin);
        });
};
