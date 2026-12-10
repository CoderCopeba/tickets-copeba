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
    $('#btn_compartir').on('click', abrirCompartir);
    $('#form_compartir').on('submit', function (e) {
        e.preventDefault();
        if (!$('#comp_usu').val()) { Copeba.aviso('Elige a la persona.'); return; }
        Copeba.enviar(URL_DOC + 'compartir', $(this).serialize() + '&area_id=' + actual.area_id + '&sede_id=' + (actual.sede_id || ''), 'No se pudo compartir.')
            .done(function () { Copeba.toast('Ya puede ver los documentos de ' + nombreEsp(actual) + '.', { tipo: 'exito', titulo: 'Compartido' }); abrirCompartir(); });
    });
    $('#accesos').on('click', '[data-quitar-acc]', function () {
        Copeba.enviar(URL_DOC + 'dejar_de_compartir', { acc_id: $(this).attr('data-quitar-acc') }, 'No se pudo quitar.').done(abrirCompartir);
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
                $('<small>').text((e.compartido ? 'Compartida contigo · ' : '') + ({ jefe: 'Responsable: sube, quita y comparte', editar: 'Puedes subir', ver: 'Solo lectura' }[e.nivel] || '')))));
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
        $('#btn_subir').prop('disabled', !r.puede_editar);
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
        if (permisos.puede_editar) { $acc.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr({ 'data-accion': 'version', 'data-id': d.doca_id }).text('Subir versión')); }
        if (permisos.puede_quitar) { $acc.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr({ 'data-accion': 'quitar', 'data-id': d.doca_id }).text('Quitar')); }
        $t.find('tbody').append($('<tr>').append(
            $('<td>').append($('<strong>').text(d.doca_titulo), $('<small class="cp-suave cp-bloque">').text([e.toUpperCase(), tamano(d.arch_tamano), d.doca_descrip].filter(Boolean).join(' · '))),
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
            $l.append($('<li style="display:flex;justify-content:space-between;gap:8px;align-items:center">').append(
                $('<span>').append($('<strong>').text(a.nombre), $('<small class="cp-suave cp-bloque">').text((Number(a.acc_editar) ? 'Puede subir' : 'Solo ver') + ' · compartió ' + a.compartio)),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr('data-quitar-acc', a.acc_id).text('Quitar')));
        });
        var $s = $('#comp_usu').empty().append($('<option value="">').text('Elegir…'));
        $.each(r.personas, function (_, p) { $s.append($('<option>').val(p.usu_id).text(p.usu_nom + ' ' + p.usu_ape + ' (' + p.usu_usuario + ')')); });
        $('#form_compartir [name=editar]').prop('checked', false);
        if (!document.getElementById('dlg_compartir').open) { Copeba.dialogo('dlg_compartir'); }
    });
}
