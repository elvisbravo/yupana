// Notificaciones y mensajes de un cliente en el buzón SUNAT.
(function () {
    'use strict';

    var AJAX = { 'X-Requested-With': 'XMLHttpRequest' };
    var clienteId = document.getElementById('bz_avisos').dataset.cliente;
    var alerta = document.getElementById('bz_alerta');
    var vistas = document.getElementById('bz_vistas');
    var entrar = document.getElementById('bz_entrar');
    var vista = 'pendientes';
    var avisos = [];

    function esc(texto) {
        var d = document.createElement('div');
        d.textContent = texto == null ? '' : texto;
        return d.innerHTML;
    }

    // "2026-12-14 00:55:07" -> "14/12/2026 00:55"
    function fecha(f) {
        return f ? f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4) + ' ' + f.slice(11, 16) : '';
    }

    function avisar(mensaje) {
        alerta.innerHTML = mensaje ? '<div class="alert alert-warning py-2">' + esc(mensaje) + '</div>' : '';
    }

    function deVista(a, v) {
        return (a.estado === 'nueva') === (v === 'pendientes');
    }

    function fila(a) {
        var nota = a.estado === 'atendida'
            ? ' · Atendida el ' + fecha(a.atendida_at) + (a.atendida_por ? ' por ' + esc(a.atendida_por) : '')
            : '';
        var boton = '';
        if (a.estado === 'nueva') {
            boton = '<button type="button" class="btn btn-sm btn-light text-nowrap flex-shrink-0" data-id="' + a.id + '" data-valor="1"><i class="ti ti-check me-1"></i>Atendida</button>';
        } else if (a.estado === 'atendida') {
            boton = '<button type="button" class="btn btn-sm btn-light text-nowrap flex-shrink-0" data-id="' + a.id + '" data-valor="0">Volver a nueva</button>';
        }
        return '<li class="list-group-item d-flex align-items-center justify-content-between gap-3 py-2">'
            + '<div style="min-width:0;overflow-wrap:anywhere;"><div>' + esc(a.asunto)
            + (a.urgente ? ' <span class="badge badge-soft-danger">Urgente</span>' : '')
            + (a.etiqueta ? ' <span class="badge badge-soft-secondary">' + esc(a.etiqueta) + '</span>' : '')
            + '</div><div class="text-muted small">' + fecha(a.fecha) + nota + '</div></div>' + boton + '</li>';
    }

    function pintar() {
        vistas.querySelectorAll('button').forEach(function (b) {
            var activa = b.dataset.vista === vista;
            b.classList.toggle('btn-primary', activa);
            b.classList.toggle('btn-light', !activa);
            b.setAttribute('aria-pressed', activa);
            b.querySelector('span').textContent = avisos.filter(function (a) { return deVista(a, b.dataset.vista); }).length;
        });
        ['notificaciones', 'mensajes'].forEach(function (bandeja) {
            var lista = avisos.filter(function (a) { return a.bandeja === bandeja && deVista(a, vista); });
            // Llegan de la más reciente a la más antigua; en pendientes lo urgente va primero.
            if (vista === 'pendientes') lista.sort(function (a, b) { return b.urgente - a.urgente; });
            document.getElementById('bz_total_' + bandeja).textContent = lista.length;
            document.getElementById('bz_' + bandeja).innerHTML = lista.map(fila).join('')
                || '<li class="list-group-item text-muted">' + (vista === 'pendientes' ? 'Nada pendiente.' : 'Nada por aquí todavía.') + '</li>';
        });
    }

    function cargar() {
        return fetch('/buzon-sunat/listar/' + clienteId, { headers: AJAX })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.data) throw new Error(res.message);
                avisos = res.data;
                pintar();
            })
            .catch(function (e) { avisar('No se pudo cargar el buzón. ' + (e.message || '')); });
    }

    vistas.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        vista = b.dataset.vista;
        pintar();
    });

    document.getElementById('bz_avisos').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-id]');
        if (!b || b.disabled) return;
        avisar('');
        b.disabled = true;
        var datos = new FormData();
        datos.append('atendida', b.dataset.valor);
        fetch('/buzon-sunat/atender/' + b.dataset.id, { method: 'POST', body: datos, headers: AJAX })
            .then(function (r) { return r.json(); })
            .then(function (res) { if (!res.success) avisar(res.message); })
            .catch(function () { avisar('No se pudo guardar el cambio.'); })
            .finally(cargar);
    });

    if (entrar) {
        entrar.addEventListener('click', function () {
            avisar('');
            entrar.disabled = true; // un doble clic abriría dos pestañas de SUNAT
            window.entrarASol(clienteId)
                .catch(function (err) { avisar(err.message); })
                .finally(function () { setTimeout(function () { entrar.disabled = false; }, 2000); });
        });
    }

    // Vuelve a la lista tal como estaba (filtro y búsqueda) si se llegó desde ella.
    document.getElementById('bz_volver').addEventListener('click', function (e) {
        var previa = document.referrer && new URL(document.referrer);
        if (previa && previa.origin === location.origin && previa.pathname === '/buzon-sunat') {
            e.preventDefault();
            history.back();
        }
    });

    cargar();
})();
