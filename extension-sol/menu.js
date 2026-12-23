// Si se llega al menú de SUNAT sin haber pasado por el ingreso, hay una sesión abierta de antes,
// que puede ser de otro contribuyente.
setTimeout(function () {
    chrome.runtime.sendMessage({ tipo: 'quedo_pendiente' }, function (quedo) {
        if (!quedo) return;
        var aviso = document.createElement('div');
        aviso.textContent = 'Yupana: ya había una sesión de SUNAT abierta y puede ser de OTRO cliente. Cierra sesión y vuelve a pulsar "Entrar a SOL".';
        aviso.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:99999;padding:14px;background:#b02a37;color:#fff;text-align:center;font:bold 15px sans-serif';
        document.body.appendChild(aviso);
    });
}, 3000);
