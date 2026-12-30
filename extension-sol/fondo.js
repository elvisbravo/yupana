// Guarda las claves solo en memoria (storage.session), atadas a la pestaña que se abre para SUNAT,
// y las entrega una sola vez. Si SUNAT las rechaza no hay reintento.
var SUNAT_INICIO = 'https://e-menu.sunat.gob.pe/cl-ti-itmenu/MenuInternet.htm';
var VIGENCIA_MS = 60000;
var abriendo = Promise.resolve();

var ORIGENES_YUPANA = /^(https:\/\/(www\.)?groupyupana\.com|http:\/\/localhost(:\d+)?)\//;
var ORIGEN_LOGIN = /^https:\/\/api-seguridad\.sunat\.gob\.pe\/v1\/clientessol\//;

function llaveDe(tabId) {
    return 'sol_' + tabId;
}

function pestanasSunat() {
    return chrome.tabs.query({ url: 'https://*.sunat.gob.pe/*' });
}

// Todas las pestañas comparten la sesión de SUNAT: se cierran las que queden y se borran sus cookies,
// para que SUNAT pida el ingreso y no muestre al cliente anterior.
async function cerrarSesionAnterior() {
    var ids = (await pestanasSunat()).map(function (p) { return p.id; });
    if (ids.length) await chrome.tabs.remove(ids);

    var cookies = await chrome.cookies.getAll({ domain: 'sunat.gob.pe', partitionKey: {} });
    await Promise.all(cookies.map(function (c) {
        var cual = { url: 'https://' + c.domain.replace(/^\./, '') + c.path, name: c.name, storeId: c.storeId };
        if (c.partitionKey) cual.partitionKey = c.partitionKey;
        return chrome.cookies.remove(cual);
    }));
}

async function entrar(datos, confirmado) {
    var abiertas = (await pestanasSunat()).length;
    if (abiertas && !confirmado) return { confirmar: abiertas };
    await cerrarSesionAnterior();
    // Si SUNAT carga antes de guardar las claves, pendiente() espera a que estén.
    abriendo = abrir(datos);
    await abriendo;
    return { ok: true };
}

async function abrir(datos) {
    var pestana = await chrome.tabs.create({ url: SUNAT_INICIO });
    await chrome.storage.session.set({
        [llaveDe(pestana.id)]: {
            ruc: String(datos.ruc),
            usuario: String(datos.usuario),
            clave: String(datos.clave),
            vence: Date.now() + VIGENCIA_MS,
        },
    });
}

async function pendiente(tabId) {
    await abriendo.catch(function () {});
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
        entrar(mensaje.datos, mensaje.confirmado === true).then(responder, function (error) {
            responder({ error: String(error && error.message || error) });
        });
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
