// Puente entre la página de Yupana y la extensión.
document.documentElement.dataset.yupanaSol = chrome.runtime.getManifest().version;

window.addEventListener('message', function (e) {
    if (e.source !== window || e.origin !== location.origin) return;
    if (!e.data || e.data.tipo !== 'YUPANA_SOL_ENTRAR') return;
    chrome.runtime.sendMessage({ tipo: 'entrar', datos: e.data.datos });
});
