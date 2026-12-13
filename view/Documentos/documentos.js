/* Documentos por área con versiones. Texto de la base siempre con .text(). */
var URL_DOC = '../../controller/documento_area.php?op=';
var ini = { espacios: [], editor: false, editables: [], abre: [] }, actual = null, docs = [], permisos = {};

function claveEsp(e) { return e.area_id + '-' + (e.sede_id || ''); }
function nombreEsp(e) { return e.area_nom + (e.sede_nom ? ' · ' + e.sede_nom : ''); }
function ext(nombre) { return String(nombre || '').split('.').pop().toLowerCase(); }
function tamano(b) { b = Number(b) || 0; return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
function urlVer(ver, descargar) { return URL_DOC + 'ver&ver=' + encodeURIComponent(ver) + (descargar ? '&descargar=1' : ''); }

$(function () {
    $('#espacios').on('click', '[data-esp]', function () { elegir($(this).attr('data-esp')); });
    $('#buscar').on('input', pintarDocs);
    $('#btn_subir').on('click', function () { abrirSubir(null); });
    $('#documentos').on('click', '[data-accion]', accion);
    $('#form_subir').on('submit', subir);
    $('#comp_sede, #comp_area').on('change', pintarPersonas);
    $('#comp_buscar').on('input', pintarPersonas);
    $('#comp_lista').on('click', '[data-usu]', function () {
        $('#comp_usu').val($(this).attr('data-usu'));
        $(this).attr('aria-selected', 'true').siblings().attr('aria-selected', 'false');
    });
    $('#btn_compartir').on('click', abrirCompartir);
    $('#form_compartir').on('submit', function (e) {
        e.preventDefault();
        if (!$('#comp_usu').val()) { Copeba.aviso('Elige a la persona.'); return; }
        var $b = $(this).find('[type=submit]').prop('disabled', true).text('Compartiendo…');
        var que = $('#comp_que option:selected').text();
        Copeba.enviar(URL_DOC + 'compartir', $(this).serialize() + '&area_id=' + actual.area_id + '&sede_id=' + (actual.sede_id || ''), 'No se pudo compartir.')
            .done(function () { Copeba.toast('Ya puede ver: ' + que + '.', { tipo: 'exito', titulo: 'Compartido', segundos: 3 }); abrirCompartir(); })
            .always(function () { $b.prop('disabled', false).text('Compartir'); });
    });
    $('#accesos').on('click', '[data-quitar-acc]', function () {
        var $b = $(this).prop('disabled', true).text('Quitando…'), $li = $b.closest('li').addClass('cp-quitando');
        Copeba.enviar(URL_DOC + 'dejar_de_compartir', { acc_id: $b.attr('data-quitar-acc') }, 'No se pudo quitar.')
            .done(function () { $li.slideUp(150); Copeba.toast('Acceso quitado.', { tipo: 'exito', segundos: 3 }); abrirCompartir(); })
            .fail(function () { $b.prop('disabled', false).text('Quitar'); $li.removeClass('cp-quitando'); });
    });
    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });

    $.post(URL_DOC + 'inicio').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.espacios) { Copeba.error('No se pudieron cargar las áreas.'); return; }
        ini = r;
        $('#aviso_editor').prop('hidden', r.editor);
        var $l = $('#espacios').empty();
        if (!r.espacios.length) { $l.append($('<li class="cp-vacio">').text('No perteneces a ningún área. Pide a Informática que te asigne una.')); return; }
        $.each(r.espacios, function (_, e) {
            $l.append($('<li>').append($('<button type="button" class="cp-sol-item">').attr('data-esp', claveEsp(e)).append(
                $('<div class="cp-fila-sb">').append($('<strong>').text(nombreEsp(e)), $('<span class="cp-mono">').text(e.documentos)),
                $('<small>').text(e.compartido
                    ? 'Compartida por ' + (e.compartio || '—') + ' · ' + (e.parcial ? 'solo algunos documentos' : (e.nivel === 'editar' ? 'puedes subir' : 'solo lectura'))
                    : ({ jefe: 'Responsable: sube, quita y comparte', editar: 'Puedes subir', ver: 'Solo lectura' }[e.nivel] || '')))));
        });
        Copeba.paginar($l, 10);
        elegir(claveEsp(r.espacios.filter(function (e) { return !e.compartido; })[0] || r.espacios[0]));
    });
});

function elegir(clave) {
    actual = ini.espacios.filter(function (e) { return claveEsp(e) === clave; })[0];
    if (!actual) { return; }
    $('#espacios .cp-sol-item').removeClass('activa').filter('[data-esp="' + clave + '"]').addClass('activa');
    $('#titulo_espacio').text(nombreEsp(actual));
    cargar();
}

function cargar() {
    $('#documentos').empty().append($('<p class="cp-vacio">').text('Cargando…'));
    $.post(URL_DOC + 'lista', { area_id: actual.area_id, sede_id: actual.sede_id || '' }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.documentos) { $('#documentos').empty().append($('<p class="cp-vacio">').text('No tienes acceso a esta área.')); return; }
        docs = r.documentos;
        permisos = r;
        $('#btn_subir').prop('hidden', !r.puede_editar);
        $('#btn_compartir').prop('hidden', !r.puede_quitar);
        var $c = $('#carpetas').empty(), vistas = {};
        $.each(docs, function (_, d) { if (d.doca_carpeta && !vistas[d.doca_carpeta]) { vistas[d.doca_carpeta] = 1; $c.append($('<option>').val(d.doca_carpeta)); } });
        pintarDocs();
    });
}

function pintarDocs() {
    var t = String($('#buscar').val() || '').toLowerCase();
    var lista = docs.filter(function (d) { return !t || [d.doca_titulo, d.doca_carpeta, d.doca_descrip, d.arch_nombre].join(' ').toLowerCase().indexOf(t) !== -1; });
    var $d = $('#documentos').empty();
    if (!lista.length) { $d.append($('<p class="cp-vacio">').text(docs.length ? 'Nada coincide con la búsqueda.' : 'Esta área aún no tiene documentos.')); return; }
    var $t = $('<table class="cp-tabla"><thead><tr><th>Documento</th><th>Versión</th><th>Último cambio</th><th></th></tr></thead><tbody></tbody></table>');
    var carpeta;
    $.each(lista, function (_, d) {
        if ((d.doca_carpeta || '') !== carpeta) {
            carpeta = d.doca_carpeta || '';
            if (carpeta) { $t.find('tbody').append($('<tr class="cp-doc-carpeta">').append($('<td colspan="4">').text(carpeta))); }
        }
        var e = ext(d.arch_nombre), $acc = $('<span class="cp-iconos-fila">');
        var editable = ini.editor && ini.editables.indexOf(e) !== -1 && permisos.puede_editar;
        if (ini.editor && ini.abre.indexOf(e) !== -1) {
            $acc.append($('<a class="cp-btn cp-btn-chico" target="_blank" rel="noopener">').addClass(editable ? 'cp-btn-primario' : 'cp-btn-borde')
                .attr('href', 'editor.php?id=' + encodeURIComponent(d.doca_id)).text(editable ? 'Editar en línea' : 'Abrir'));
        } else {
            $acc.append($('<a class="cp-btn cp-btn-borde cp-btn-chico" target="_blank" rel="noopener">').attr('href', urlVer(d.ver_actual)).text('Abrir'));
        }
        $acc.append($('<a class="cp-btn cp-btn-borde cp-btn-chico">').attr('href', urlVer(d.ver_actual, true)).text('Descargar'),
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr({ 'data-accion': 'versiones', 'data-id': d.doca_id }).text('Versiones'));
        if (permisos.puede_editar || d.puede_editar) { $acc.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr({ 'data-accion': 'version', 'data-id': d.doca_id }).text('Subir versión')); }
        if (permisos.puede_quitar) { $acc.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr({ 'data-accion': 'quitar', 'data-id': d.doca_id }).text('Quitar')); }
        $t.find('tbody').append($('<tr>').append(
            $('<td>').append($('<strong>').text(d.doca_titulo), $('<small class="cp-suave cp-bloque">').text([e.toUpperCase(), tamano(d.arch_tamano), d.doca_descrip].filter(Boolean).join(' · ')),
                d.compartio ? $('<small class="cp-doc-compartido">').text('Compartido por ' + d.compartio) : null),
            $('<td class="cp-mono">').text('v' + d.ver_numero),
            $('<td>').append($('<span>').text(d.autor_version || ''), $('<small class="cp-suave cp-bloque">').text(Copeba.fecha(d.fech_version) + ' ' + Copeba.hora(d.fech_version) + (d.ver_nota ? ' · ' + d.ver_nota : ''))),
            $('<td class="cp-der">').append($acc)));
    });
    $d.append($('<div class="cp-tabla-caja">').append($t));
}

function buscarDoc(id) { return docs.filter(function (d) { return Number(d.doca_id) === Number(id); })[0]; }

function accion() {
    var id = $(this).data('id'), d = buscarDoc(id);
    switch ($(this).data('accion')) {
        case 'version': abrirSubir(d); break;
        case 'versiones': verVersiones(d); break;
        case 'quitar':
            Copeba.confirmar('¿Quitar "' + d.doca_titulo + '"? Deja de verse en la lista, pero sus versiones se conservan.', function () {
                Copeba.enviar(URL_DOC + 'quitar', { doca_id: id }, 'No se pudo quitar.').done(function () { Copeba.exito('Documento quitado.'); cargar(); });
            }, { peligro: true });
            break;
    }
}

function abrirSubir(d) {
    $('#form_subir')[0].reset();
    $('#sub_doca').val(d ? d.doca_id : '');
    $('#dlg_subir_t').text(d ? 'Nueva versión de "' + d.doca_titulo + '"' : 'Subir documento a ' + nombreEsp(actual));
    $('#form_subir [data-solo="nuevo"]').prop('hidden', !!d);
    $('#form_subir [data-solo="version"]').prop('hidden', !d);
    $('#sub_enviar').text(d ? 'Subir versión ' + (Number(d.ver_numero) + 1) : 'Subir');
    Copeba.dialogo('dlg_subir');
}

function subir(e) {
    e.preventDefault();
    if (!$('#sub_archivo')[0].files.length) { Copeba.aviso('Elige el archivo.'); return; }
    var fd = new FormData(this);
    fd.append('area_id', actual.area_id);
    fd.append('sede_id', actual.sede_id || '');
    var $b = $('#sub_enviar').prop('disabled', true);
    Copeba.enviar(URL_DOC + 'subir', fd, 'No se pudo subir el archivo.').done(function (r) {
        Copeba.dialogo('dlg_subir', false);
        Copeba.toast(r.version ? 'Ahora es la versión ' + r.version + '.' : 'Ya lo ve toda el área.', { tipo: 'exito', titulo: 'Documento guardado' });
        cargar();
    }).always(function () { $b.prop('disabled', false); });
}

function verVersiones(d) {
    $('#dlg_ver_t').text('Versiones de "' + d.doca_titulo + '"');
    var $v = $('#versiones').empty().append($('<p class="cp-vacio">').text('Cargando…'));
    Copeba.dialogo('dlg_versiones');
    $.post(URL_DOC + 'versiones', { doca_id: d.doca_id }).done(function (r) {
        r = Copeba.leer(r);
        $v.empty();
        if (!r || !r.versiones) { $v.append($('<p class="cp-vacio">').text('No se pudieron cargar.')); return; }
        var $l = $('<ul class="cp-pasos-hist">');
        $.each(r.versiones, function (i, x) {
            $l.append($('<li>').append(
                $('<strong>').text('Versión ' + x.ver_numero + (i === 0 ? ' (actual)' : '') + ' · ' + x.autor),
                $('<span class="cp-bloque">').text(x.ver_nota || ''),
                $('<small>').text(Copeba.fecha(x.fech_crea) + ' ' + Copeba.hora(x.fech_crea) + ' · ' + tamano(x.arch_tamano) + ' '),
                $('<a class="cp-btn cp-btn-borde cp-btn-chico" target="_blank" rel="noopener">').attr('href', urlVer(x.ver_id)).text('Abrir'), ' ',
                $('<a class="cp-btn cp-btn-borde cp-btn-chico">').attr('href', urlVer(x.ver_id, true)).text('Descargar')));
        });
        $v.append($l);
    });
}

/* ===== Compartir el área ===== */
function abrirCompartir() {
    $.post(URL_DOC + 'accesos', { area_id: actual.area_id, sede_id: actual.sede_id || '' }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.accesos) { Copeba.error('No se pudo cargar con quién se comparte.'); return; }
        $('#dlg_comp_t').text('Compartir documentos de ' + nombreEsp(actual));
        var $l = $('#accesos').empty();
        if (!r.accesos.length) { $l.append($('<li class="cp-suave">').text('Solo la ve tu área (quienes tienen el permiso "Usar Documentos").')); }
        $.each(r.accesos, function (_, a) {
            var alcance = a.doca_id ? 'Documento: ' + (a.doca_titulo || '—') : (a.acc_carpeta ? 'Carpeta: ' + a.acc_carpeta : 'Toda el área');
            $l.append($('<li style="display:flex;justify-content:space-between;gap:8px;align-items:center">').append(
                $('<span>').append($('<strong>').text(a.nombre), $('<small class="cp-suave cp-bloque">').text(alcance + ' · ' + (Number(a.acc_editar) ? 'puede subir versiones' : 'solo ver') + ' · compartió ' + a.compartio)),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr('data-quitar-acc', a.acc_id).text('Quitar')));
        });
        personas = r.personas;
        var sedes = [], areas = [];
        $.each(personas, function (_, p) {
            $.each(String(p.lugares || '').split('|'), function (_, l) {
                var x = l.split('~'); if (x.length < 2) { return; }
                if (areas.indexOf(x[0]) === -1) { areas.push(x[0]); }
                if (sedes.indexOf(x[1]) === -1) { sedes.push(x[1]); }
            });
        });
        var opciones = function (sel, lista, todo) { var $s = $(sel).empty().append($('<option value="">').text(todo)); $.each(lista.sort(), function (_, v) { $s.append($('<option>').val(v).text(v)); }); };
        opciones('#comp_sede', sedes, 'Todas las agencias'); opciones('#comp_area', areas, 'Todas las áreas');
        $('#comp_buscar').val(''); $('#comp_usu').val('');
        pintarPersonas();
        $('#form_compartir [name=editar]').prop('checked', false);
        /* Qué compartir: toda el área, una carpeta o un documento */
        var $q = $('#comp_que').empty().append($('<option value="area">').text('Toda el área (' + docs.length + ' documentos)'));
        var carpetas = [];
        $.each(docs, function (_, d) { if (d.doca_carpeta && carpetas.indexOf(d.doca_carpeta) === -1) { carpetas.push(d.doca_carpeta); } });
        if (carpetas.length) { var $g = $('<optgroup label="Una carpeta">'); $.each(carpetas, function (_, c) { $g.append($('<option>').val('c:' + c).text('Carpeta: ' + c)); }); $q.append($g); }
        if (docs.length) { var $g2 = $('<optgroup label="Un solo documento">'); $.each(docs, function (_, d) { $g2.append($('<option>').val('d:' + d.doca_id).text(d.doca_titulo + (d.doca_carpeta ? ' (' + d.doca_carpeta + ')' : ''))); }); $q.append($g2); }
        if (!document.getElementById('dlg_compartir').open) { Copeba.dialogo('dlg_compartir'); }
    });
}

var personas = [];
function pintarPersonas() {
    var sede = $('#comp_sede').val(), area = $('#comp_area').val();
    var q = String($('#comp_buscar').val() || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    var elegido = $('#comp_usu').val();
    var lista = personas.filter(function (p) {
        var l = String(p.lugares || '');
        if (sede && l.indexOf('~' + sede) === -1) { return false; }
        if (area && l.indexOf(area + '~') === -1) { return false; }
        var t = (p.usu_nom + ' ' + p.usu_ape + ' ' + p.usu_usuario).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        return !q || t.indexOf(q) !== -1;
    });
    var $l = $('#comp_lista').empty();
    if (!lista.length) { $l.append($('<li class="cp-suave">').text('Nadie coincide con los filtros.')); return; }
    $.each(lista.slice(0, 60), function (_, p) {
        var lugar = String(p.lugares || '').split('|').map(function (x) { return x.replace('~', ' · '); }).join(' / ');
        $l.append($('<li role="option" tabindex="0">').attr({ 'data-usu': p.usu_id, 'aria-selected': String(String(p.usu_id) === elegido) }).append(
            $('<strong>').text(p.usu_nom + ' ' + p.usu_ape), $('<small class="cp-suave cp-bloque">').text(p.usu_usuario + (lugar ? ' · ' + lugar : ''))));
    });
    if (lista.length > 60) { $l.append($('<li class="cp-suave">').text('Hay ' + (lista.length - 60) + ' más: usa los filtros.')); }
}
$(document).on('keydown', '#comp_lista [data-usu]', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });
