// Pone en Geist Mono los códigos y números de las tablas (RUC, comprobantes, importes, teléfonos).
// Las fechas y los textos que solo contienen algún número quedan en Geist.
(function () {
    const NUMERO = /^[-+]?\s*(S\/\.?|US\$|\$|€|PEN|USD)?\s*[-+]?\d[\d.,\s]*%?$/;
    const CODIGO = /^[A-Z]{1,4}\d{0,4}(-\d+)+$|^[A-Z]{1,2}\d{2,}$/;

    function marcar(raiz) {
        const textos = document.createTreeWalker(raiz, NodeFilter.SHOW_TEXT);
        const encontrados = [];
        while (textos.nextNode()) {
            const nodo = textos.currentNode;
            const texto = nodo.data.trim();
            if (!texto || !(NUMERO.test(texto) || CODIGO.test(texto))) continue;
            if (!nodo.parentElement.closest('tbody, tfoot')) continue;
            if (nodo.parentElement.closest('.font-monospace, #debug-bar, .badge, button, select, script, .fc')) continue;
            encontrados.push(nodo);
        }
        encontrados.forEach(function (nodo) {
            const padre = nodo.parentElement;
            if (padre.childNodes.length === 1) {
                padre.classList.add('font-monospace');
                return;
            }
            const span = document.createElement('span');
            span.className = 'font-monospace';
            nodo.replaceWith(span);
            span.appendChild(nodo);
        });
    }

    marcar(document.body);
    // Las tablas se llenan después de cargar la página.
    new MutationObserver(function (cambios) {
        cambios.forEach(function (cambio) {
            cambio.addedNodes.forEach(function (nodo) {
                if (!nodo.isConnected) return;
                if (nodo.nodeType === Node.ELEMENT_NODE) marcar(nodo);
                else if (nodo.nodeType === Node.TEXT_NODE && nodo.parentElement.closest('tbody, tfoot')) marcar(nodo.parentElement);
            });
        });
    }).observe(document.body, { childList: true, subtree: true });
})();
