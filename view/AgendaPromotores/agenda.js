/* Agenda de promotores: actividades día por día, con las columnas de la hoja de control.
   Todo texto de la base se inserta con .text(). El servidor vuelve a comprobar que
   el promotor solo marque las actividades donde está asignado. */
var URL_MER = '../../controller/mercadeo.php?op=';
var DIAS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
/* Color de cada estado que marca el promotor (clases de .cp-estado) */
var COLOR = { realizada: 'abierto', no_realizada: 'cerrado', reprogramada: 'pendiente' };
var datos = { filas: [], yo: 0, todos: false, estados: {}, hoy: '' };
var lista, marcando = null;
var ICONO_DESCARGA = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>';

function folio(id) { return 'SM-' + String(id).padStart(4, '0'); }
function diaTexto(f) {
    var p = String(f).split('-');
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return DIAS[d.getDay()] + ' ' + d.getDate() + ' de ' + MESES[d.getMonth()];
}
function estadoPromotor(r) { return r.smpe_estado ? (datos.estados[r.smpe_estado] || r.smpe_estado) : 'Sin marcar'; }
function esMia(r) { return Number(r.usu_id) === Number(datos.yo); }
function porConfirmar(r) { return ['pendiente', 'revision'].indexOf(r.smer_estado) !== -1; }

$(function () {
    var columnas = [
        { titulo: 'Día', clase: 'cp-mono', orden: function (r) { return r.fech_evento + (r.hora_evento || ''); }, render: function (r) {
            return $('<div>').append($('<strong>').text(diaTexto(r.fech_evento)), $('<small class="cp-suave cp-bloque">').text(Copeba.fecha(r.fech_evento)),
                /* La programación de esa semana (lunes a domingo) de este promotor, en PDF */
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-ag-pdf">').attr({ 'data-semana': r.fech_evento, 'data-usu': r.usu_id, title: 'Descargar en PDF la programación de esa semana' })
                    .html(ICONO_DESCARGA + ' PDF de la semana'));
        } },
        { titulo: 'Hora', clase: 'cp-mono', render: function (r) { return r.hora_evento || '—'; } },
        { titulo: 'Institución, persona o grupo', render: function (r) {
            return $('<div>').append($('<strong>').text(r.smer_solicitante), $('<small class="cp-suave cp-bloque">').text(folio(r.smer_id)));
        } },
        { titulo: 'Nombre o tipo de actividad', render: function (r) {
            var $d = $('<div>').text(r.smer_titulo);
            if (porConfirmar(r)) { $d.append(' ', $('<span class="cp-estado pendiente">').text('Por confirmar').attr('title', 'A la solicitud aún le faltan vistos buenos')); }
            return $d;
        } },
        /* Estado y su observación, junto a la actividad para no tener que desplazarse (al exportar van al final, como en la hoja) */
        { titulo: 'Estado', orden: estadoPromotor, render: function (r) {
            var $d = $('<div class="cp-ag-estado">').append($('<span class="cp-estado">').addClass(COLOR[r.smpe_estado] || 'neutro').text(estadoPromotor(r)));
            if (esMia(r)) { $d.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr({ 'data-marcar': r.smer_id }).text('Marcar')); }
            return $d;
        } },
        { titulo: 'Observación sobre estado', render: function (r) { return $('<div class="cp-ag-largo">').text(r.smpe_obs || ''); } },
        { titulo: 'Agencia', render: function (r) { return r.sede_nom || '—'; } },
        { titulo: 'Descripción de la solicitud', render: function (r) { return $('<div class="cp-ag-largo">').text(r.smer_descrip || ''); } },
        { titulo: 'Lugar', render: function (r) { return r.smer_lugar || ''; } },
        { titulo: 'Contacto de la solicitud', render: function (r) { return [r.smer_contacto, r.smer_telefono].filter(Boolean).join(' · '); } },
        { titulo: 'Observación', render: function (r) { return $('<div class="cp-ag-largo">').text(r.smer_observacion || ''); } },
        { titulo: 'PDF de la solicitud', orden: false, render: function (r) {
            return r.arch_id ? $('<a class="cp-btn cp-btn-borde cp-btn-chico" target="_blank" rel="noopener">').attr('href', URL_MER + 'archivo&id=' + encodeURIComponent(r.arch_id)).text('Ver PDF') : '—';
        } }
    ];
    /* Mercadeo ve a todos: quién es el promotor, después de la institución */
    if (datos_todos()) {
        columnas.splice(3, 0, { titulo: 'Promotor', render: function (r) { return $('<div>').append($('<strong class="cp-mono">').text(r.usu_usuario), $('<small class="cp-suave cp-bloque">').text(r.promotor)); } });
    }

    lista = Copeba.listado('#agenda', {
        id: 'agenda_promotores',
        titulo: 'Actividades',
        descripcion: 'Día por día, de la más próxima a la más lejana.',
        pestanas: [
            { texto: 'Próximas', filtro: function (r) { return r.fech_evento >= datos.hoy; } },
            { texto: 'Por marcar', filtro: function (r) { return r.fech_evento <= datos.hoy && !r.smpe_estado; } },
            { texto: 'Anteriores', filtro: function (r) { return r.fech_evento < datos.hoy; } },
            { texto: 'Todas', filtro: null }
        ],
        buscar: function (r) { return [folio(r.smer_id), r.smer_solicitante, r.smer_titulo, r.sede_nom, r.smer_lugar, r.smer_contacto, r.usu_usuario, r.promotor, estadoPromotor(r)].join(' '); },
        placeholder: 'Buscar institución, actividad, lugar…',
        columnas: columnas,
        vacio: 'No hay actividades.',
        exportar: { archivo: 'agenda_promotores', campos: [
            { titulo: 'Día', valor: function (r) { return diaTexto(r.fech_evento); } },
            { titulo: 'Fecha', valor: function (r) { return r.fech_evento; } },
            { titulo: 'Hora', valor: function (r) { return r.hora_evento || ''; } },
            { titulo: 'Folio', valor: function (r) { return folio(r.smer_id); } },
            { titulo: 'Nombre de la institución, persona, grupo, etc', valor: function (r) { return r.smer_solicitante || ''; } },
            { titulo: 'Nombre o tipo de actividad', valor: function (r) { return r.smer_titulo || ''; } },
            { titulo: 'Agencia', valor: function (r) { return r.sede_nom || ''; } },
            { titulo: 'Descripción de la solicitud', valor: function (r) { return r.smer_descrip || ''; } },
            { titulo: 'Lugar', valor: function (r) { return r.smer_lugar || ''; } },
            { titulo: 'Contacto de la solicitud', valor: function (r) { return [r.smer_contacto, r.smer_telefono].filter(Boolean).join(' · '); } },
            { titulo: 'Observación', valor: function (r) { return r.smer_observacion || ''; } },
            { titulo: 'PDF de la solicitud', valor: function (r) { return r.arch_nombre || ''; } },
            { titulo: 'Promotor', valor: function (r) { return r.usu_usuario + ' · ' + r.promotor; } },
            { titulo: 'Estado', valor: estadoPromotor },
            { titulo: 'Observación sobre estado', valor: function (r) { return r.smpe_obs || ''; } }
        ], pdf: {
            /* En PDF, lo que cabe en una hoja horizontal (el Excel lleva todo) */
            titulo: datos_todos() ? 'Agenda de promotores' : 'Mi agenda de promotor',
            detalle: function () { var $p = $('#ag_promotor'); return $p.val() ? 'Promotor: ' + $p.find('option:selected').text() : ''; },
            campos: [
                { titulo: 'Día', valor: function (r) { return diaTexto(r.fech_evento) + '\n' + Copeba.fecha(r.fech_evento); } },
                { titulo: 'Hora', valor: function (r) { return r.hora_evento || ''; } },
                { titulo: 'Institución, persona o grupo', valor: function (r) { return (r.smer_solicitante || '') + '\n' + folio(r.smer_id); } },
                { titulo: 'Nombre o tipo de actividad', valor: function (r) { return (r.smer_titulo || '') + (porConfirmar(r) ? '\n(Por confirmar)' : ''); } },
                { titulo: 'Agencia', valor: function (r) { return r.sede_nom || ''; } },
                { titulo: 'Lugar', valor: function (r) { return r.smer_lugar || ''; } },
                { titulo: 'Contacto', valor: function (r) { return [r.smer_contacto, r.smer_telefono].filter(Boolean).join('\n'); } },
                { titulo: 'Descripción', valor: function (r) { return r.smer_descrip || ''; } },
                { titulo: 'Observación', valor: function (r) { return r.smer_observacion || ''; } },
                { titulo: 'Promotor', valor: function (r) { return r.promotor || r.usu_usuario; } },
                { titulo: 'Estado', valor: estadoPromotor },
                { titulo: 'Observación sobre estado', valor: function (r) { return r.smpe_obs || ''; } }
            ].filter(function (c) { return c.titulo !== 'Promotor' || datos_todos(); })   /* el promotor no necesita su propio nombre en cada fila */
        } },
        total: 'Actividades'
    });

    $('#agenda').on('click', '[data-marcar]', function () { abrirMarcar(Number($(this).attr('data-marcar'))); });
    $('#agenda').on('click', '[data-semana]', function () { bajarSemana($(this).attr('data-semana'), datos_todos() ? $(this).attr('data-usu') : ''); });
    $('#ag_promotor').on('change', mostrar);
    $('#form_marcar').on('submit', guardarMarca);
    $('#btn_semana').on('click', abrirSemana);
    $('#form_semana').on('submit', descargarSemana);
    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });
    cargar();
});

/* El encargado (o el admin) ve a todos: lo dice la página por el selector de promotor */
function datos_todos() { return $('#ag_promotor').length > 0; }

function cargar() {
    lista.cargando();
    $.post(URL_MER + 'agenda').done(function (r) {
        r = Copeba.leer(r);
        if (!r || r.status !== 'ok') { Copeba.error((r && r.message) || 'No se pudo cargar la agenda.'); return; }
        datos = r;
        /* Promotores que aparecen, para el filtro */
        var $p = $('#ag_promotor'), elegido = $p.val(), vistos = {};
        $p.find('option:not(:first)').remove();
        $.each(r.filas, function (_, f) {
            if (vistos[f.usu_id]) { return; }
            vistos[f.usu_id] = true;
            $p.append($('<option>').val(f.usu_id).text(f.usu_usuario + ' · ' + f.promotor));
        });
        if (elegido && vistos[elegido]) { $p.val(elegido); }
        mostrar();
    }).fail(function (xhr) {
        var r = Copeba.leer(xhr.responseText);
        Copeba.error((r && r.message) || 'No se pudo cargar la agenda.');
    });
}

function mostrar() {
    var u = $('#ag_promotor').val();
    lista.datos(u ? datos.filas.filter(function (f) { return String(f.usu_id) === String(u); }) : datos.filas);
}

function abrirMarcar(smer_id) {
    marcando = datos.filas.filter(function (f) { return Number(f.smer_id) === smer_id && esMia(f); })[0];
    if (!marcando) { return; }
    var $e = $('#mc_estado').empty().append($('<option value="">').text('Sin marcar'));
    $.each(datos.estados, function (clave, texto) { $e.append($('<option>').val(clave).text(texto)); });
    $e.val(marcando.smpe_estado || (marcando.fech_evento <= datos.hoy ? 'realizada' : ''));
    $('#mc_obs').val(marcando.smpe_obs || '');
    $('#mc_sub').text(folio(marcando.smer_id) + ' · ' + marcando.smer_solicitante + ' · ' + diaTexto(marcando.fech_evento));
    Copeba.dialogo('dlg_marcar');
}

/* Programación semanal en PDF: del promotor elegido (Mercadeo) o la propia */
function abrirSemana() {
    $('#sm_dia').val(datos.hoy || new Date().toISOString().slice(0, 10)).trigger('cp-fecha');
    var $p = $('#ag_promotor');
    $('#sm_quien').text(datos_todos() ? ($p.val() ? 'De ' + $p.find('option:selected').text() + '.' : 'De todos los promotores: una hoja por cada uno.') : '');
    Copeba.dialogo('dlg_semana');
}

function descargarSemana(e) {
    e.preventDefault();
    var dia = $('#sm_dia').val();
    if (!dia) { Copeba.aviso('Elige un día de la semana.'); return; }
    Copeba.dialogo('dlg_semana', false);
    bajarSemana(dia, datos_todos() ? $('#ag_promotor').val() : '');
}

/* Descarga el PDF de la semana de ese día (usu vacío = el propio o, para Mercadeo, todos) */
function bajarSemana(dia, usu) {
    window.location.href = 'imprimir.php?semana=' + encodeURIComponent(dia) + (usu ? '&usu=' + encodeURIComponent(usu) : '');   /* llega como descarga: la agenda no se cierra */
}

function guardarMarca(e) {
    e.preventDefault();
    if (!marcando) { return; }
    Copeba.enviar(URL_MER + 'agenda_marcar', { smer_id: marcando.smer_id, estado: $('#mc_estado').val(), obs: $.trim($('#mc_obs').val()) }, 'No se pudo guardar.').done(function () {
        Copeba.dialogo('dlg_marcar', false);
        Copeba.exito('Estado guardado.');
        cargar();
    });
}
