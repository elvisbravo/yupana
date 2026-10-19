(function () {
    'use strict';

    var filtroAmbiente = document.getElementById('filtroAmbiente');
    var incluirAlDia = document.getElementById('incluirAlDia');
    var totalEl = document.getElementById('totalPorCobrar');
    var SIMBOLOS_MONEDA = { PEN: 'S/', USD: '$' };

    function actualizarTotal(rows) {
        var totales = {};
        (rows || []).forEach(function (row) {
            var moneda = row[7] || 'PEN';
            totales[moneda] = (totales[moneda] || 0) + (parseFloat(String(row[6]).replace(/,/g, '')) || 0);
        });
        var monedas = Object.keys(totales);
        totalEl.textContent = monedas.length ? monedas.map(function (m) {
            return (SIMBOLOS_MONEDA[m] || m) + ' ' + totales[m].toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }).join(' + ') : 'S/ 0.00';
    }

    var tabla = new DataTable('#tablaCuentas', {
        ajax: function (data, cb) {
            var params = new URLSearchParams({ ambiente: filtroAmbiente.value });
            if (incluirAlDia.checked) params.set('incluir_al_dia', '1');
            fetch('/cobros/cuentas/listar?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (res) { actualizarTotal(res.data); cb(res); })
                .catch(function () { actualizarTotal([]); cb({ data: [] }); });
        },
        responsive: true,
        order: [[6, 'desc']],
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        dom: "<'d-md-flex justify-content-between align-items-center my-2'lf>rt<'d-md-flex justify-content-between align-items-center mt-2'ip>",
        columns: [
            { data: 0 }, { data: 1 },
            { data: 2, orderable: false },
            { data: 3, className: 'text-end' },
            { data: 4, className: 'text-end' },
            { data: 5, className: 'text-end' },
            { data: 6, className: 'text-end fw-bold' },
            { data: 7 }, { data: 8 }, { data: 9 },
            { data: 10, orderable: false, className: 'text-end' },
        ],
        columnDefs: [
            { responsivePriority: 1, targets: [0, 2, 6, 10] },
            { responsivePriority: 2, targets: [8] },
        ],
        language: {
            paginate: { first: '<i class="ti ti-chevrons-left"></i>', previous: '<i class="ti ti-chevron-left"></i>', next: '<i class="ti ti-chevron-right"></i>', last: '<i class="ti ti-chevrons-right"></i>' },
            search: 'Buscar:', info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 registros',
            infoFiltered: '(filtrado de _MAX_ registros totales)', lengthMenu: 'Mostrar _MENU_ registros',
            emptyTable: 'No hay cuentas pendientes de cobro', zeroRecords: 'No se encontraron registros'
        }
    });

    filtroAmbiente.addEventListener('change', function () { tabla.ajax.reload(); });
    incluirAlDia.addEventListener('change', function () { tabla.ajax.reload(); });
})();
