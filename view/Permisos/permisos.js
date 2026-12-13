/* Permisos personalizados. Cada casilla = permiso efectivo; "Por su área" marca lo que trae
   de base. Al guardar, el servidor solo anota las diferencias con esa base. */
var URL_PER = '../../controller/permiso.php?op=';
var datos = { permisos: [], personas: [] }, actual = null, permisoActual = null;

$(function () {
    $('#vistas').on('click', 'button', function () {
        $(this).addClass('activa').siblings().removeClass('activa');
        $('[data-panel]').prop('hidden', true).filter('[data-panel="' + $(this).data('vista') + '"]').prop('hidden', false);
    });
    $('#buscar').on('input', function () { $('#personas').removeData('cp-pagina'); pintarPersonas(); });
    $('#f_sede, #f_area').on('change', function () { $('#personas').removeData('cp-pagina'); pintarPersonas(); });
    $('#personas').on('click', '[data-id]', function () { abrir(Number($(this).attr('data-id'))); });
    $('#permisos').on('click', '[data-clave]', function () { verPermiso($(this).attr('data-clave')); });
    $('#detalle').on('click', '[data-todo]', function () {
        var modo = $(this).data('todo'), p = buscar(actual);
        $('#detalle input[type=checkbox]').each(function () {
            this.checked = modo === 'base' ? p.base.indexOf(this.value) !== -1 : modo === 'todo';
        });
        marcarCambios();
    });
    $('#detalle').on('change', 'input[type=checkbox]', marcarCambios);
    $('#detalle').on('submit', 'form', guardar);
    $('#quienes').on('click', '[data-ir]', function () {
        $('#vistas [data-vista="persona"]').trigger('click');
        abrir(Number($(this).attr('data-ir')));
    });
    cargar();
});

function cargar(despues) {
    $('#personas').empty().append($('<li class="cp-vacio">').text('Cargando…'));
    $.post(URL_PER + 'lista').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.personas) { Copeba.error('No se pudieron cargar los permisos.'); return; }
        datos = r;
        /* Los administradores del sistema siempre primero; los demás, por nombre (orden del servidor) */
        datos.personas = r.personas.filter(function (p) { return p.admin; }).concat(r.personas.filter(function (p) { return !p.admin; }));
        filtros();
        pintarPersonas();
        pintarPermisos();
        if (actual) { abrir(actual); }
        if (permisoActual) { verPermiso(permisoActual); }
        if (despues) { despues(); }
    });
}

function buscar(id) { return datos.personas.filter(function (p) { return p.id === id; })[0]; }
function extras(p) { return p.tiene.filter(function (k) { return p.base.indexOf(k) === -1; }).length + p.base.filter(function (k) { return p.tiene.indexOf(k) === -1; }).length; }

/* "Área · Sede / Área · Sede" -> [[área, sede], ...] */
function membresias(p) { return String(p.areas || '').split(' / ').filter(Boolean).map(function (m) { return m.split(' · '); }); }

/* Opciones de agencia/sede y área: catálogo completo de la base (conserva lo elegido) */
function filtros() {
    $.each([['#f_sede', datos.sedes || [], 'Todas las agencias y sedes'], ['#f_area', datos.areas || [], 'Todas las áreas']], function (_, x) {
        var $s = $(x[0]), v = $s.val();
        $s.empty().append($('<option value="">').text(x[2]));
        $.each(x[1].slice().sort(function (a, b) { return a.localeCompare(b, 'es'); }), function (_, n) { $s.append($('<option>').val(n).text(n)); });
        $s.val(v || '');
    });
}

function pintarPersonas() {
    var t = String($('#buscar').val() || '').toLowerCase(), sede = $('#f_sede').val(), area = $('#f_area').val(), $l = $('#personas').empty();
    $.each(datos.personas, function (_, p) {
        if (t && [p.nombre, p.usuario].join(' ').toLowerCase().indexOf(t) === -1) { return; }
        var ms = membresias(p);
        /* Sede y área se cumplen en la MISMA membresía */
        if ((sede || area) && !ms.some(function (m) { return (!sede || m[1] === sede) && (!area || m[0] === area); })) { return; }
        var n = p.admin ? 0 : extras(p);
        $l.append($('<li>').append($('<button type="button" class="cp-sol-item">').attr('data-id', p.id).toggleClass('activa', p.id === actual).append(
            $('<div class="cp-fila-sb">').append($('<strong>').text(p.nombre),
                p.admin ? $('<span class="cp-estado revisada">').text('Admin') : (n ? $('<span class="cp-estado proceso">').text(n + ' personal' + (n > 1 ? 'es' : '')) : null)),
            $('<small>').text(p.usuario + (p.areas ? ' · ' + p.areas : ' · sin área')),
            $('<small>').text(p.admin ? 'Todos los permisos' : p.tiene.length + ' de ' + datos.permisos.length + ' permisos'))));
    });
    if (!$l.children().length) { $l.append($('<li class="cp-vacio">').text('Nadie coincide con los filtros.')); }
    Copeba.paginar($l, 8);
}

function abrir(id) {
    var p = buscar(id);
    if (!p) { return; }
    actual = id;
    $('#personas .cp-sol-item').removeClass('activa').filter('[data-id="' + id + '"]').addClass('activa');
    var $d = $('#detalle').empty();
    $d.append($('<div>').append($('<small class="cp-suave">').text(p.usuario + (p.areas ? ' · ' + p.areas : '')),
                                $('<h2 class="cp-panel-titulo" style="margin:2px 0 12px">').text(p.nombre)));
    if (p.admin) { $d.append($('<p class="cp-ayuda-caja">').text('Es Administrador del sistema: tiene todos los permisos y no se pueden quitar. Para limitarlo, cambia su tipo de cuenta en Usuarios.')); }
    var $f = $('<form novalidate>'), grupo = null, $g;
    $.each(datos.permisos, function (_, x) {
        if (x.grupo !== grupo) { grupo = x.grupo; $g = $('<fieldset class="cp-permiso-grupo">').append($('<legend>').text(grupo)); $f.append($g); }
        var deBase = p.base.indexOf(x.clave) !== -1;
        $g.append($('<label class="cp-permiso-fila">').append(
            $('<input type="checkbox" name="permisos[]">').val(x.clave).prop({ checked: p.tiene.indexOf(x.clave) !== -1, disabled: p.admin }),
            $('<span>').append($('<strong>').text(x.texto), $('<small class="cp-bloque">').text(x.ayuda)),
            $('<span class="cp-permiso-marca">').attr('data-marca', x.clave).append(deBase ? $('<span class="cp-estado neutro">').attr('title', x.base).text('Por su área') : null)));
    });
    if (!p.admin) {
        $f.append($('<div class="cp-fila-sb" style="display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;margin-top:16px">').append(
            $('<div style="display:flex;gap:8px;flex-wrap:wrap">').append(
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-todo="base">').text('Solo lo de su área'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-todo="todo">').text('Marcar todo'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-todo="nada">').text('Quitar todo')),
            $('<button type="submit" class="cp-btn cp-btn-primario" id="btn_guardar">').text('Guardar permisos')));
    }
    $d.append($f);
    marcarCambios();
}

/* Muestra qué casillas son distintas a lo que trae su área */
function marcarCambios() {
    var p = buscar(actual);
    if (!p || p.admin) { return; }
    $('#detalle input[type=checkbox]').each(function () {
        var deBase = p.base.indexOf(this.value) !== -1, $m = $('#detalle [data-marca="' + this.value + '"]').empty();
        if (this.checked && !deBase) { $m.append($('<span class="cp-estado proceso">').text('Personal')); }
        else if (!this.checked && deBase) { $m.append($('<span class="cp-estado cerrado">').text('Quitado')); }
        else if (deBase) { $m.append($('<span class="cp-estado neutro">').text('Por su área')); }
    });
}

function guardar(e) {
    e.preventDefault();
    var p = buscar(actual), $b = $('#btn_guardar').prop('disabled', true);
    Copeba.enviar(URL_PER + 'guardar', $(this).serialize() + '&usu_id=' + p.id, 'No se pudieron guardar los permisos.')
        .done(function (r) {
            Copeba.toast(r.cambios ? r.cambios + ' cambio(s) aplicado(s). Aplica desde su siguiente clic.' : 'No había cambios.', { tipo: 'exito', titulo: p.nombre, segundos: 3 });
            cargar();
        })
        .always(function () { $b.prop('disabled', false); });
}

/* ===== Quién tiene cada permiso ===== */
function pintarPermisos() {
    var $l = $('#permisos').empty();
    $.each(datos.permisos, function (_, x) {
        var n = datos.personas.filter(function (p) { return p.tiene.indexOf(x.clave) !== -1; }).length;
        $l.append($('<li>').append($('<button type="button" class="cp-sol-item">').attr('data-clave', x.clave).toggleClass('activa', x.clave === permisoActual).append(
            $('<div class="cp-fila-sb">').append($('<strong>').text(x.texto), $('<span class="cp-mono">').text(n)),
            $('<small>').text(x.grupo))));
    });
}

function verPermiso(clave) {
    permisoActual = clave;
    $('#permisos .cp-sol-item').removeClass('activa').filter('[data-clave="' + clave + '"]').addClass('activa');
    var x = datos.permisos.filter(function (y) { return y.clave === clave; })[0], $q = $('#quienes').empty();
    $q.append($('<small class="cp-suave">').text(x.grupo), $('<h2 class="cp-panel-titulo" style="margin:2px 0 6px">').text(x.texto),
              $('<p class="cp-suave" style="font-size:13px">').text(x.ayuda + (x.base ? ' Por defecto: ' + x.base + '.' : ' Nadie lo tiene por defecto: se asigna a cada persona.')));
    var lista = datos.personas.filter(function (p) { return p.tiene.indexOf(clave) !== -1; });
    if (!lista.length) { $q.append($('<p class="cp-vacio">').text('Nadie (lo hace el Administrador del sistema).')); return; }
    var $t = $('<table class="cp-tabla"><thead><tr><th>Persona</th><th>Por qué</th><th></th></tr></thead><tbody></tbody></table>');
    $.each(lista, function (_, p) {
        $t.find('tbody').append($('<tr>').append(
            $('<td>').append($('<span>').text(p.nombre), $('<small class="cp-suave cp-bloque">').text(p.areas || p.usuario)),
            $('<td>').append(p.admin ? $('<span class="cp-estado revisada">').text('Admin') : (p.base.indexOf(clave) !== -1 ? $('<span class="cp-estado neutro">').text('Por su área') : $('<span class="cp-estado proceso">').text('Personal'))),
            $('<td class="cp-der">').append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-ir', p.id).text('Ver permisos'))));
    });
    $q.append($('<div class="cp-tabla-caja">').append($t));
}
