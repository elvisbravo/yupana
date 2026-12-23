// Página de ingreso de SUNAT: llena RUC, usuario y clave, y pulsa "Iniciar sesión".
(function () {
    'use strict';

    function escribir(campo, valor) {
        campo.focus();
        campo.value = valor;
        ['input', 'keyup', 'change'].forEach(function (evento) {
            campo.dispatchEvent(new Event(evento, { bubbles: true }));
        });
    }

    function avisar(texto) {
        var aviso = document.createElement('div');
        aviso.textContent = 'Yupana: ' + texto;
        aviso.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:99999;padding:12px;background:#fff3cd;color:#664d03;text-align:center;font:14px sans-serif';
        document.body.appendChild(aviso);
    }

    chrome.runtime.sendMessage({ tipo: 'pedir' }, function (datos) {
        if (!datos) return; // el usuario entró a SUNAT por su cuenta

        var porRuc = document.getElementById('btnPorRuc');
        var ruc = document.getElementById('txtRuc');
        var usuario = document.getElementById('txtUsuario');
        var clave = document.getElementById('txtContrasena');
        var entrar = document.getElementById('btnAceptar');
        if (!ruc || !usuario || !clave || !entrar) {
            avisar('SUNAT cambió su página de ingreso y no se pudo llenar. Ingresa los datos a mano.');
            return;
        }

        if (porRuc) porRuc.click();
        escribir(ruc, datos.ruc);
        escribir(usuario, datos.usuario);
        escribir(clave, datos.clave);
        // Un momento para que la página procese lo escrito.
        setTimeout(function () { entrar.click(); }, 300);
    });
})();
