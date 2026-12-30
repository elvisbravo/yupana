// Puente entre la página de Yupana y la extensión.
document.documentElement.dataset.yupanaSol = chrome.runtime.getManifest().version;

window.addEventListener('message', function (e) {
    if (e.source !== window || e.origin !== location.origin) return;
    if (!e.data || e.data.tipo !== 'YUPANA_SOL_ENTRAR') return;
    pedirEntrada(e.data.datos, false);
});

function pedirEntrada(datos, confirmado) {
    chrome.runtime.sendMessage({ tipo: 'entrar', datos: datos, confirmado: confirmado }, function (r) {
        if (chrome.runtime.lastError || !r || r.error) {
            alert('Yupana: no se pudo abrir SUNAT. Recarga la página y vuelve a intentar.');
            return;
        }
        if (r.confirmar && confirm('Tienes SUNAT abierto en ' + r.confirmar + (r.confirmar === 1 ? ' pestaña' : ' pestañas')
            + '. Para entrar con el RUC ' + datos.ruc + ' se cerrará esa sesión y se perderá lo que no hayas enviado.\n\n¿Continuar?')) {
            pedirEntrada(datos, true);
        }
    });
}
