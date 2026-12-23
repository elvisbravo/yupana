// Lista de clientes del buzón SUNAT: filtro y búsqueda. Quedan en la dirección para conservarlos al volver de un cliente.
(function () {
    'use strict';

    var filtros = document.getElementById('bz_filtros');
    var buscar = document.getElementById('bz_buscar');
    var clientes = Array.from(document.querySelectorAll('#bz_clientes > a'));
    var url = new URL(location.href);
    var filtro = url.searchParams.get('filtro') || 'todos';
    if (!filtros.querySelector('[data-filtro="' + CSS.escape(filtro) + '"]')) filtro = 'todos';
    buscar.value = url.searchParams.get('q') || '';

    function aplicar() {
        var texto = buscar.value.trim().toLowerCase();
        var visibles = 0;
        clientes.forEach(function (c) {
            var ver = c.dataset.texto.includes(texto) && (filtro === 'todos' || c.dataset[filtro] === '1');
            c.classList.toggle('d-none', !ver);
            c.classList.toggle('d-flex', ver);
            if (ver) visibles++;
        });
        document.getElementById('bz_vacio').classList.toggle('d-none', visibles > 0);
        filtros.querySelectorAll('button').forEach(function (b) {
            var activo = b.dataset.filtro === filtro;
            b.classList.toggle('btn-primary', activo);
            b.classList.toggle('btn-light', !activo);
            b.setAttribute('aria-pressed', activo);
        });
        if (filtro === 'todos') url.searchParams.delete('filtro'); else url.searchParams.set('filtro', filtro);
        if (texto) url.searchParams.set('q', buscar.value.trim()); else url.searchParams.delete('q');
        history.replaceState(null, '', url);
    }

    filtros.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        filtro = b.dataset.filtro;
        aplicar();
    });
    buscar.addEventListener('input', aplicar);
    aplicar();
})();
