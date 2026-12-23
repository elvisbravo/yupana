(function () {
    'use strict';

    var elTabla = document.getElementById('tablaBuzon');
    var puedeEntrar = elTabla.dataset.puedeEntrar === '1';
    var alerta = document.getElementById('bz_alerta');
    var filtros = ['estado', 'bandeja', 'cliente'];
    var AJAX = { 'X-Requested-With': 'XMLHttpRequest' };

    function esc(texto) {
        var d = document.createElement('div');
        d.textContent = texto == null ? '' : texto;
        return d.innerHTML.replace(/"/g, '&quot;');
    }

    // "2026-12-14 00:55:07" -> "14/12/2026 00:55"
    function fecha(f) {
        return f ? f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4) + ' ' + f.slice(11, 16) : '';
    }

    function avisar(mensaje) {
        alerta.innerHTML = mensaje ? '<div class="alert alert-warning py-2">' + esc(mensaje) + '</div>' : '';
    }

    function botonSol(clienteId) {
        return '<button type="button" class="btn btn-sm btn-soft-success text-nowrap bz-sol" data-id="' + clienteId
            + '" title="Entrar a SUNAT SOL"><i class="ti ti-login me-1"></i>SOL</button>';
    }

    function pintarResumen(res) {
        document.getElementById('bz_nuevas').textContent = res.nuevas;
        document.getElementById('bz_urgentes').textContent = res.urgentes;
        document.getElementById('bz_sin_revisar').textContent = res.sin_revisar.length;
        document.getElementById('bz_ultima').textContent = res.ultima_revision
            ? 'Última revisión: ' + fecha(res.ultima_revision) : 'Todavía no hay revisiones';
        document.getElementById('bz_pendientes').classList.toggle('d-none', !res.sin_revisar.length);
        document.getElementById('bz_pendientes_lista').innerHTML = res.sin_revisar.map(function (c) {
            return '<tr><td>' + esc(c.cliente) + '</td><td class="text-muted">' + esc(c.motivo) + '</td><td class="text-end">'
                + (puedeEntrar ? botonSol(c.id) : '') + '</td></tr>';
        }).join('');
    }

    var tabla = new DataTable(elTabla, {
        ajax: function (d, cb) {
            var q = new URLSearchParams();
            filtros.forEach(function (f) { q.set(f, document.getElementById('bz_' + f).value); });
            fetch('/buzon-sunat/listar?' + q, { headers: AJAX })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res.data) throw new Error(res.message);
                    pintarResumen(res);
                    cb(res);
                })
                .catch(function (e) {
                    avisar('No se pudo cargar el buzón. ' + (e.message || ''));
                    cb({ data: [] });
                });
        },
        responsive: true,
        pageLength: 25,
        order: [[0, 'desc']],
        orderFixed: { pre: [[5, 'desc']] }, // lo urgente siempre primero
        columns: [
            { data: 'fecha', className: 'text-nowrap', responsivePriority: 3, render: function (v, t) { return t === 'sort' || t === 'type' ? v : fecha(v); } },
            { data: 'razon_social', responsivePriority: 1, render: function (v, t) { return t === 'display' ? esc(v) : v; } },
            {
                data: 'asunto', responsivePriority: 2, render: function (v, t, f) {
                    if (t !== 'display') return v;
                    return (f.urgente ? '<span class="badge badge-soft-danger me-1">Urgente</span>' : '') + esc(v)
                        + (f.etiqueta ? ' <span class="badge badge-soft-secondary">' + esc(f.etiqueta) + '</span>' : '')
                        + (f.estado === 'atendida' ? '<div class="text-muted small">Atendida el ' + fecha(f.atendida_at)
                            + (f.atendida_por ? ' por ' + esc(f.atendida_por) : '') + '</div>' : '')
                        + (f.estado === 'historial' ? '<div class="text-muted small">Historial</div>' : '');
                },
            },
            { data: 'bandeja', responsivePriority: 5, render: function (v) { return v === 'mensajes' ? 'Mensaje' : 'Notificación'; } },
            {
                data: null, orderable: false, searchable: false, className: 'text-end text-nowrap', responsivePriority: 4,
                render: function (v, t, f) {
                    var html = puedeEntrar && f.tiene_clave ? botonSol(f.cliente_id) + ' ' : '';
                    if (f.estado === 'nueva') {
                        html += '<button type="button" class="btn btn-sm btn-soft-primary bz-atender" data-id="' + f.id + '" data-valor="1"><i class="ti ti-check me-1"></i>Atendida</button>';
                    } else if (f.estado === 'atendida') {
                        html += '<button type="button" class="btn btn-sm btn-soft-secondary bz-atender" data-id="' + f.id + '" data-valor="0">Volver a nueva</button>';
                    }
                    return html;
                },
            },
            { data: null, visible: false, searchable: false, render: function (v, t, f) { return f.urgente && f.estado === 'nueva' ? 1 : 0; } },
        ],
        language: {
            paginate: {
                first: '<i class="ti ti-chevrons-left"></i>', previous: '<i class="ti ti-chevron-left"></i>',
                next: '<i class="ti ti-chevron-right"></i>', last: '<i class="ti ti-chevrons-right"></i>',
            },
            search: 'Buscar:',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            infoEmpty: 'Mostrando 0 registros',
            infoFiltered: '(filtrado de _MAX_ registros totales)',
            lengthMenu: 'Mostrar _MENU_ registros',
            emptyTable: 'No hay notificaciones con estos filtros',
            zeroRecords: 'No se encontraron registros',
        },
    });

    filtros.forEach(function (f) {
        document.getElementById('bz_' + f).addEventListener('change', function () { avisar(''); tabla.ajax.reload(); });
    });

    document.addEventListener('click', function (e) {
        var sol = e.target.closest('.bz-sol');
        if (sol && !sol.disabled) {
            avisar('');
            sol.disabled = true; // un doble clic abriría dos pestañas de SUNAT
            window.entrarASol(sol.dataset.id)
                .catch(function (err) { avisar(err.message); })
                .finally(function () { setTimeout(function () { sol.disabled = false; }, 2000); });
        }

        var atender = e.target.closest('.bz-atender');
        if (atender && !atender.disabled) {
            avisar('');
            atender.disabled = true;
            var datos = new FormData();
            datos.append('atendida', atender.dataset.valor);
            fetch('/buzon-sunat/atender/' + atender.dataset.id, { method: 'POST', body: datos, headers: AJAX })
                .then(function (r) { return r.json(); })
                .then(function (res) { if (!res.success) avisar(res.message); })
                .catch(function () { avisar('No se pudo guardar el cambio.'); })
                .finally(function () { tabla.ajax.reload(null, false); });
        }
    });
})();
