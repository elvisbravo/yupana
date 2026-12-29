// Cartera: reparto de los clientes entre las personas del estudio.
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById('ca_' + id); };
    var personas = [];
    var clientes = [];
    var filtro = 'todos';
    var marcados = new Set();
    var ocupado = false;

    function esc(t) {
        var d = document.createElement('div');
        d.textContent = t;
        return d.innerHTML.replace(/"/g, '&quot;');
    }
    function persona(id) { return personas.find(function (p) { return p.id === id; }); }
    function nombre(id) { var p = persona(id); return p ? p.nombre : '—'; }
    function plural(n, uno, varios) { return n + ' ' + (n === 1 ? uno : varios); }
    function llevados(id) { return clientes.filter(function (c) { return c.responsable === id; }).length; }

    function avisar(texto, clase) {
        $('aviso').innerHTML = '<div class="alert alert-' + clase + ' alert-dismissible">' + esc(texto)
            + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>';
        if (clase !== 'success') $('aviso').scrollIntoView({ block: 'center' });
    }

    function pedir(ruta, datos) {
        if (ocupado) return Promise.resolve(null);
        ocupado = true;
        return fetch('/cartera/' + ruta, {
            method: datos ? 'POST' : 'GET',
            body: datos,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (!res.success) throw new Error(res.message || 'No se pudo guardar. Intenta de nuevo.');
            personas = res.personas;
            clientes = res.clientes;
            opciones();
            pintar();
            return res;
        }).catch(function (e) {
            avisar(e instanceof SyntaxError || e instanceof TypeError ? 'No se pudo conectar. Recarga la página e intenta de nuevo.' : e.message, 'danger');
            return null;
        }).finally(function () { ocupado = false; });
    }

    function llenar(select, lista, texto) {
        var valor = select.value;
        select.innerHTML = '<option value="">' + texto + '</option>' + lista.map(function (p) {
            return '<option value="' + p.id + '">' + esc(p.nombre + (p.activo ? '' : ' (inactivo)')) + '</option>';
        }).join('');
        select.value = valor;
        if (select.selectedIndex < 0) select.value = '';
    }

    function opciones() {
        var esApoyo = $('tipo').value === 'apoyo';
        llenar($('quien'), personas.filter(function (p) { return p.activo && (esApoyo || p.responsable); }), 'Elige a la persona');
        llenar($('de'), personas.filter(function (p) { return llevados(p.id) > 0; }), 'Elige a la persona');
        llenar($('a'), personas.filter(function (p) { return p.activo && p.responsable; }), 'Elige a la persona');
        resumen();
    }

    function visibles() {
        var texto = $('buscar').value.trim().toLowerCase();
        return clientes.filter(function (c) {
            var ver = filtro === 'todos' || (filtro === 'sin' ? !c.responsable : c.responsable === filtro || c.apoyos.includes(filtro));
            return ver && (c.nombre + ' ' + c.ruc).toLowerCase().includes(texto);
        });
    }

    function tarjeta(clave, titulo, detalle, n, clase) {
        return '<button type="button" class="ca-persona" data-filtro="' + clave + '" aria-pressed="' + (filtro === clave) + '">'
            + '<span class="d-block fw-semibold text-truncate" title="' + esc(titulo) + '">' + esc(titulo) + '</span>'
            + '<span class="d-block text-muted small text-truncate">' + esc(detalle) + '</span>'
            + '<span class="d-block fs-4 fw-semibold font-monospace ' + (clase || '') + '">' + n + '</span></button>';
    }

    function chip(c, id, clase, tipo) {
        return '<span class="badge ' + clase + ' ca-chip"><span class="text-truncate">' + esc(nombre(id)) + '</span>'
            + '<button type="button" class="ca-quitar" data-cliente="' + c.id + '" data-usuario="' + id + '" data-tipo="' + tipo + '" title="Quitar" aria-label="Quitar a '
            + esc(nombre(id)) + ' de ' + esc(c.nombre) + '"><i class="ti ti-x"></i></button></span>';
    }

    function pintar() {
        var sin = clientes.filter(function (c) { return !c.responsable; }).length;
        if (typeof filtro === 'number' && !persona(filtro)) filtro = 'todos';
        $('personas').innerHTML = tarjeta('todos', 'Todos', 'Clientes', clientes.length)
            + tarjeta('sin', 'Sin asignar', 'Por repartir', sin, sin ? 'text-warning' : '')
            + personas.map(function (p) {
                var n = clientes.filter(function (c) { return c.responsable === p.id || c.apoyos.includes(p.id); }).length;
                return tarjeta(p.id, p.nombre, p.activo ? p.rol : 'Inactivo', n);
            }).join('');

        var lista = visibles();
        $('lista').innerHTML = lista.map(function (c) {
            return '<div class="ca-fila"><input type="checkbox" class="form-check-input m-0" data-id="' + c.id + '" id="ca_c' + c.id + '"' + (marcados.has(c.id) ? ' checked' : '') + '>'
                + '<label for="ca_c' + c.id + '" style="min-width:0;"><span class="d-block fw-semibold">' + esc(c.nombre) + '</span><span class="text-muted small font-monospace">' + esc(c.ruc) + '</span></label>'
                + '<div style="min-width:0;">' + (c.responsable ? chip(c, c.responsable, 'badge-soft-primary', 'responsable') : '<span class="badge badge-soft-warning">Sin asignar</span>') + '</div>'
                + '<div class="d-flex flex-wrap gap-1" style="min-width:0;">' + (c.apoyos.map(function (id) { return chip(c, id, 'text-bg-light', 'apoyo'); }).join('') || '<span class="text-muted small">Sin apoyo</span>') + '</div></div>';
        }).join('') || '<div class="p-3 text-muted border-top">Ningún cliente coincide.</div>';
        $('cuenta').textContent = lista.length + ' de ' + clientes.length;
        contar(lista);
    }

    function contar(lista) {
        var n = lista.filter(function (c) { return marcados.has(c.id); }).length;
        $('marcados').textContent = plural(marcados.size, 'marcado', 'marcados');
        $('todos').checked = n > 0 && n === lista.length;
        $('todos').indeterminate = n > 0 && n < lista.length;
    }

    function resumen() {
        var de = Number($('de').value);
        var a = Number($('a').value);
        $('resumen').textContent = !personas.some(function (p) { return llevados(p.id) > 0; }) ? 'Todavía nadie tiene clientes como responsable.'
            : !de || !a ? 'Pasan los clientes de los que es responsable. Sus apoyos no cambian.'
            : de === a ? 'Elige dos personas distintas.'
            : 'Pasarán ' + plural(llevados(de), 'cliente', 'clientes') + ' de ' + nombre(de) + ' a ' + nombre(a) + '. Sus apoyos no cambian.';
    }

    $('personas').addEventListener('click', function (e) {
        var b = e.target.closest('[data-filtro]');
        if (!b) return;
        filtro = Number(b.dataset.filtro) || b.dataset.filtro;
        marcados.clear();
        pintar();
        $('personas').querySelector('[aria-pressed="true"]').focus();
    });
    // Al buscar se conservan solo los marcados que se ven, para no asignar clientes ocultos.
    $('buscar').addEventListener('input', function () {
        var ids = visibles().map(function (c) { return c.id; });
        marcados.forEach(function (id) { if (!ids.includes(id)) marcados.delete(id); });
        pintar();
    });
    $('tipo').addEventListener('change', opciones);
    $('de').addEventListener('change', resumen);
    $('a').addEventListener('change', resumen);

    $('lista').addEventListener('change', function (e) {
        var id = Number(e.target.dataset.id);
        if (e.target.checked) marcados.add(id); else marcados.delete(id);
        contar(visibles());
    });
    $('todos').addEventListener('change', function () {
        visibles().forEach(function (c) { if ($('todos').checked) marcados.add(c.id); else marcados.delete(c.id); });
        pintar();
    });

    $('lista').addEventListener('click', function (e) {
        var b = e.target.closest('.ca-quitar');
        if (!b) return;
        var c = clientes.find(function (x) { return x.id === Number(b.dataset.cliente); });
        var quien = nombre(Number(b.dataset.usuario));
        if (!confirm('¿Quitar a ' + quien + ' como ' + b.dataset.tipo + ' de ' + c.nombre + '?')) return;
        pedir('quitar', new URLSearchParams({ cliente_id: c.id, usuario_id: b.dataset.usuario })).then(function (res) {
            if (res) avisar(quien + ' ya no está en ' + c.nombre, 'success');
        });
    });

    $('form').addEventListener('submit', function (e) {
        e.preventDefault();
        var tipo = $('tipo').value;
        var id = Number($('quien').value);
        if (!marcados.size) return avisar('Marca al menos un cliente.', 'warning');
        if (!id) return avisar('Elige a la persona.', 'warning');
        var datos = new URLSearchParams({ tipo: tipo, usuario_id: id });
        marcados.forEach(function (c) { datos.append('clientes[]', c); });
        var total = marcados.size;
        pedir('asignar', datos).then(function (res) {
            if (!res) return;
            marcados.clear();
            pintar();
            var igual = total - res.cambios;
            avisar(nombre(id) + ': ' + plural(res.cambios, 'cliente asignado', 'clientes asignados') + ' como ' + tipo + '.'
                + (igual ? ' ' + plural(igual, 'ya estaba', 'ya estaban') + ' a su cargo' + '.' : ''), 'success');
        });
    });

    $('form_pasar').addEventListener('submit', function (e) {
        e.preventDefault();
        var de = Number($('de').value);
        var a = Number($('a').value);
        if (!de || !a || de === a) {
            $('resumen').textContent = !de || !a ? 'Elige a las dos personas.' : 'Elige dos personas distintas.';
            return;
        }
        var nombres = [nombre(de), nombre(a)];
        pedir('pasar', new URLSearchParams({ de: de, a: a })).then(function (res) {
            bootstrap.Modal.getOrCreateInstance($('modal')).hide();
            if (!res) return;
            marcados.clear();
            pintar();
            avisar(plural(res.cambios, 'cliente pasó', 'clientes pasaron') + ' de ' + nombres[0] + ' a ' + nombres[1] + '.', 'success');
        });
    });

    $('restringir').addEventListener('change', function () {
        var caja = this;
        var activa = caja.checked;
        var sin = clientes.filter(function (c) { return !c.responsable; }).length;
        var pregunta = activa
            ? '¿Activar que cada persona vea solo sus clientes?' + (sin ? '\n\n' + plural(sin, 'cliente no tiene', 'clientes no tienen') + ' responsable. Si tampoco tienen apoyo, solo los verán Administrador y Socio.' : '')
            : '¿Desactivar? Todos volverán a ver todos los clientes.';
        caja.checked = !activa; // cambia solo cuando el servidor confirma
        if (!confirm(pregunta)) return;
        pedir('restringir', new URLSearchParams({ activa: activa ? '1' : '0' })).then(function (res) {
            if (!res) return;
            caja.checked = res.activa;
            avisar(res.activa ? 'Activado: cada persona ve solo sus clientes.' : 'Desactivado: todos ven todos los clientes.', 'success');
        });
    });

    pedir('datos');
})();
