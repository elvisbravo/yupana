(function () {
    'use strict';

    var filtroTipo = document.getElementById('filtroTipo');
    var filtroPeriodo = document.getElementById('filtroPeriodo');
    var filtroAnio = document.getElementById('filtroAnio');
    var btnFiltrar = document.getElementById('btnFiltrar');

    var tabla = new DataTable('#tablaVentas', {
        ajax: function (data, cb, s) {
            var params = new URLSearchParams();
            if (filtroTipo.value) params.set('tipo', filtroTipo.value);
            if (filtroPeriodo.value) params.set('periodo', filtroPeriodo.value);
            if (filtroAnio.value) params.set('anio', filtroAnio.value);
            fetch('/comprobantes/ventas/listar?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (res) { cb(res); })
                .catch(function () { cb({ data: [] }); });
        },
        responsive: true,
        order: [], // el servidor ya entrega fecha de emisión descendente y, en el mismo día, el más nuevo primero
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        dom: "<'d-md-flex justify-content-between align-items-center my-2'lf>rt<'d-md-flex justify-content-between align-items-center mt-2'ip>",
        columns: [
            { data: 0 }, { data: 1 },
            { data: 2, render: function (data, type, row) {
                if (type !== 'display' || !data) return data;
                var p = data.split('-');
                return p.length === 3 ? (p[2] + '-' + p[1] + '-' + p[0]) : data;
            } },
            { data: 3, render: function (data, type, row) {
                if (type !== 'display' || !data) return data;
                var p = data.split('-');
                return p.length === 2 ? (p[1] + '-' + p[0]) : data;
            } },
            { data: 4, render: function (data, type, row) {
                if (type !== 'display') return data;
                return data + '<br><small class="text-muted">' + (row[5] || '') + '</small>';
            } },
            { data: 8, className: 'text-end fw-bold' },
            { data: 13, orderable: false, className: 'text-end' },
        ],
        columnDefs: [
            { responsivePriority: 1, targets: [0, 5] },
            { responsivePriority: 2, targets: [4] },
        ],
        language: {
            paginate: { first: '<i class="ti ti-chevrons-left"></i>', previous: '<i class="ti ti-chevron-left"></i>', next: '<i class="ti ti-chevron-right"></i>', last: '<i class="ti ti-chevrons-right"></i>' },
            search: 'Buscar:', info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Mostrando 0 registros',
            infoFiltered: '(filtrado de _MAX_ registros totales)', lengthMenu: 'Mostrar _MENU_ registros',
            emptyTable: 'No hay datos disponibles', zeroRecords: 'No se encontraron registros'
        }
    });

    btnFiltrar.addEventListener('click', function () { tabla.ajax.reload(); });

    // Si el período elegido no es del año elegido, se pasa el período a "Todos" para no dejar la tabla vacía.
    filtroAnio.addEventListener('change', function () {
        if (filtroAnio.value && filtroPeriodo.value && filtroPeriodo.value.slice(0, 4) !== filtroAnio.value) {
            filtroPeriodo.value = '';
        }
        tabla.ajax.reload();
    });
    filtroPeriodo.addEventListener('change', function () { tabla.ajax.reload(); });

    tabla.on('draw', function () { if (typeof lucide !== 'undefined') lucide.createIcons(); });

    document.querySelector('#tablaVentas tbody').addEventListener('click', function (e) {
        var btn = e.target.closest('.enviar-sunat');
        if (!btn) return;
        btn.disabled = true;
        fetch('/comprobantes/enviar-sunat/' + btn.getAttribute('data-id'), { method: 'POST' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                alert(res.mensaje || (res.success ? 'Enviado correctamente.' : 'No se pudo enviar.'));
                tabla.ajax.reload(null, false);
            })
            .catch(function () {
                alert('Error de conexión al enviar a SUNAT.');
                btn.disabled = false;
            });
    });
})();
