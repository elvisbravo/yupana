// Guarda las claves solo en memoria (storage.session), atadas a la pestaña que se abre para SUNAT,
// y las entrega una sola vez. Si SUNAT las rechaza no hay reintento.
var SUNAT_INICIO = 'https://e-menu.sunat.gob.pe/cl-ti-itmenu/MenuInternet.htm';
var VIGENCIA_MS = 60000;

var ORIGENES_YUPANA = /^(https:\/\/(www\.)?groupyupana\.com|http:\/\/localhost(:\d+)?)\//;
var ORIGEN_LOGIN = /^https:\/\/api-seguridad\.sunat\.gob\.pe\/v1\/clientessol\//;

function llaveDe(tabId) {
    return 'sol_' + tabId;
}

async function abrir(datos) {
    // Primero en blanco: así las claves ya están guardadas cuando cargue la página de SUNAT.
    var pestana = await chrome.tabs.create({ url: 'about:blank' });
    await chrome.storage.session.set({
        [llaveDe(pestana.id)]: {
            ruc: String(datos.ruc),
            usuario: String(datos.usuario),
            clave: String(datos.clave),
            vence: Date.now() + VIGENCIA_MS,
        },
    });
    await chrome.tabs.update(pestana.id, { url: SUNAT_INICIO });
}

async function pendiente(tabId) {
    var llave = llaveDe(tabId);
    var datos = (await chrome.storage.session.get(llave))[llave];
    if (datos && datos.vence < Date.now()) {
        await chrome.storage.session.remove(llave);
        return null;
    }
    return datos || null;
}

chrome.runtime.onMessage.addListener(function (mensaje, remitente, responder) {
    var url = remitente.url || '';

    if (mensaje.tipo === 'entrar' && ORIGENES_YUPANA.test(url)) {
        abrir(mensaje.datos).then(function () { responder({ ok: true }); });
        return true;
    }

    if (mensaje.tipo === 'pedir' && remitente.tab && ORIGEN_LOGIN.test(url)) {
        pendiente(remitente.tab.id).then(async function (datos) {
            if (datos) await chrome.storage.session.remove(llaveDe(remitente.tab.id));
            responder(datos);
        });
        return true;
    }

    if (mensaje.tipo === 'quedo_pendiente' && remitente.tab) {
        pendiente(remitente.tab.id).then(function (datos) { responder(Boolean(datos)); });
        return true;
    }
});

chrome.tabs.onRemoved.addListener(function (tabId) {
    chrome.storage.session.remove(llaveDe(tabId));
});
