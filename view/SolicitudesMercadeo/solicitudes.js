/* Solicitudes a Mercadeo: de actividad (institución, persona o grupo de fuera) o de trabajo interno.
   Todo texto de la base se inserta con .text(). Los botones solo son comodidad:
   el servidor vuelve a comprobar quién puede hacer cada paso y en qué estado. */
var URL_MER = '../../controller/mercadeo.php?op=';
var GESTIONA = Number($('#mer_solicitudes').data('gestiona')) === 1;
var TODAS = Number($('#mer_solicitudes').data('todas')) === 1;
var cat = { articulos: [], personas: [], apoyos: {}, promotores: [], autorizan: [], lista: [], yo: 0, hoy: '' };
var lista, actual = null, detalle = null;
var editando = null;   /* solicitud que se está editando, o null si es nueva */
var ICO_SOL = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>';

var ESTADOS = {
    pendiente: ['Pendiente', 'pendiente'], revision: ['En revisión', 'proceso'], confirmada: ['Confirmada', 'abierto'],
    reprogramada: ['Reprogramada', 'proceso'], entregada: ['Entregada', 'proceso'], proceso: ['En proceso', 'proceso'],
    completada: ['Completada', 'abierto'], rechazada: ['Rechazada', 'cerrado'], cancelada: ['Cancelada', 'neutro']
};
var MAX_INTENTOS = 2;   /* llamadas sin respuesta antes de llamar al respaldo (igual que Mercadeo::MAX_INTENTOS) */
var ABIERTAS = ['pendiente', 'revision', 'confirmada', 'reprogramada', 'entregada', 'proceso'];
/* Quién da cada visto bueno y qué apoyos aprueba (llegan del servidor en sol_inicio) */
var VISTOS = {}, APROBACION = {};

function folio(id) { return 'SM-' + String(id).padStart(4, '0'); }
function estadoTexto(s) { return (ESTADOS[s.smer_estado] || [s.smer_estado])[0]; }
function estado(s) {
    if (Number(s.atrasada) === 1) { return $('<span class="cp-estado cerrado">').text('Atrasada').attr('title', 'Pasó la fecha de devolución del equipo'); }
    var e = ESTADOS[s.smer_estado] || [s.smer_estado, 'neutro'];
    return $('<span class="cp-estado">').addClass(e[1]).text(e[0]);
}
function esActividad(s) { return s.smer_tipo === 'actividad'; }
/* Ya tiene respuesta y falta llamar al solicitante para informársela */
function porLlamar(s) { return s.por_llamar === true; }
function apoyosTexto(s) {
    return String(s.smer_apoyos || '').split(',').filter(Boolean).map(function (a) {
        return (cat.apoyos[a] || a) + (a === 'donacion' && s.smer_monto ? ' (' + quetzales(s.smer_monto) + ')' : '');
    }).join(', ');
}
function quetzales(n) { return 'Q' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function tieneApoyo(s, a) { return String(s.smer_apoyos || '').split(',').indexOf(a) !== -1; }
/* Vistos buenos que necesita según lo que piden (equipo o promotor: Mercadeo; lo demás: Administración) */
function requeridos(s) {
    var piden = String(s.smer_apoyos || '').split(',');
    return Object.keys(APROBACION).filter(function (q) { return APROBACION[q].some(function (a) { return piden.indexOf(a) !== -1; }); });
}
function cuantosVistos(s) { return requeridos(s).filter(function (q) { return s['vb_' + q + '_usu']; }).length; }
/* Actividad abierta a la que aún le faltan vistos buenos */
function porConfirmar(s) { return esActividad(s) && ['pendiente', 'revision', 'reprogramada'].indexOf(s.smer_estado) !== -1 && cuantosVistos(s) < requeridos(s).length; }
function fechaHora(f, h) { return f ? Copeba.fecha(f) + (h ? ' ' + h : '') : ''; }

$(function () {
    var pestanas = TODAS ? [
        { texto: 'Por confirmar', filtro: porConfirmar },
        { texto: 'Por llamar', filtro: porLlamar },
        { texto: 'Confirmadas', filtro: function (s) { return ['confirmada', 'reprogramada'].indexOf(s.smer_estado) !== -1 && !porConfirmar(s); } },
        { texto: 'Entregadas', filtro: function (s) { return s.smer_estado === 'entregada'; } },
        { texto: 'Trabajos', filtro: function (s) { return !esActividad(s) && ABIERTAS.indexOf(s.smer_estado) !== -1; } },
        { texto: 'Atrasadas', filtro: function (s) { return Number(s.atrasada) === 1; } },
        { texto: 'Cerradas', filtro: function (s) { return ABIERTAS.indexOf(s.smer_estado) === -1; } },
        { texto: 'Todas', filtro: null }
    ] : [
        { texto: 'Abiertas', filtro: function (s) { return ABIERTAS.indexOf(s.smer_estado) !== -1; } },
        { texto: 'Por llamar', filtro: porLlamar },
        { texto: 'Todas', filtro: null }
    ];
    var columnas = [
        { titulo: 'Folio', clase: 'cp-mono', orden: function (s) { return Number(s.smer_id); }, render: function (s) {
            return $('<div>').append($('<strong>').text(folio(s.smer_id)), $('<small class="cp-suave cp-bloque">').text(Copeba.fecha(s.fech_crea)));
        } },
        { titulo: 'Solicitud', render: function (s) {
            var sub = esActividad(s) ? [s.smer_titulo, apoyosTexto(s), s.smer_lugar] : ['Trabajo interno'];
            return $('<div>').append($('<strong>').text(esActividad(s) ? s.smer_solicitante : s.smer_titulo),
                                     $('<small class="cp-suave cp-bloque">').text(sub.filter(Boolean).join(' · ')));
        } },
        { titulo: 'Agencia', render: function (s) {
            return $('<div>').append($('<span>').text(s.sede_nom || '—'), $('<small class="cp-suave cp-bloque">').text(s.registro));
        } },
        { titulo: 'Actividad', clase: 'cp-mono', orden: function (s) { return (s.fech_evento || s.fech_requerida || '') + (s.hora_evento || ''); }, render: function (s) {
            return esActividad(s) ? fechaHora(s.fech_evento, s.hora_evento) : (s.fech_requerida ? 'Para ' + Copeba.fecha(s.fech_requerida) : '—');
        } },
        { titulo: 'Vistos', orden: cuantosVistos, render: function (s) {
            if (!esActividad(s)) { return $('<span class="cp-suave">').text('—'); }
            return $('<span class="cp-mono">').text(cuantosVistos(s) + ' / ' + requeridos(s).length)
                .attr('title', $.map(requeridos(s), function (q) { return VISTOS[q] + ': ' + (s['vb_' + q + '_usu'] ? 'sí' : 'pendiente'); }).join(' · '));
        } },
        { titulo: 'Estado', orden: function (s) { return s.smer_estado; }, render: function (s) {
            var $d = $('<div class="cp-sm-estado">').append(estado(s));
            /* A quién falta avisarle la respuesta, con el teléfono a mano */
            if (porLlamar(s)) {
                var n = Number(s.intentos) || 0, alRespaldo = n >= MAX_INTENTOS;
                $d.append($('<span class="cp-estado pendiente">').text(alRespaldo ? 'Llamar al respaldo' : 'Por llamar' + (n ? ' · ' + n + (n === 1 ? ' intento' : ' intentos') : ''))
                    .attr('title', 'Falta informarle al solicitante que su solicitud ' + (s.smer_estado === 'rechazada' ? 'no fue aceptada' : 'fue aceptada')),
                    alRespaldo ? $('<small class="cp-suave">').text(s.respaldos || 'Sin contacto de respaldo')
                               : s.smer_telefono ? $('<small class="cp-suave">').text([s.smer_contacto, s.smer_telefono].filter(Boolean).join(' · ')) : null);
            }
            return $d;
        } },
        { titulo: '', clase: 'cp-der', render: function (s) { return $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-ver', s.smer_id).text('Ver'); } }
    ];

    lista = Copeba.listado('#lista', {
        id: 'mer_solicitudes', titulo: 'Solicitudes', icono: ICO_SOL,
        descripcion: TODAS ? 'Todas las agencias: actividades y trabajos.' : 'Las que registraste y las de tu agencia.',
        pestanas: pestanas,
        placeholder: 'Buscar folio, institución, actividad, agencia, solicitante o usuario…',
        buscar: function (s) {
            return [folio(s.smer_id), s.smer_solicitante, s.smer_titulo, s.smer_lugar, s.smer_contacto, s.smer_telefono, s.respaldos,
                    s.sede_nom, s.registro, s.registro_usuario, apoyosTexto(s), s.equipo, s.promotores, s.personas, estadoTexto(s)].join(' ');
        },
        columnas: columnas,
        vacio: 'No hay solicitudes en esta vista.',
        total: 'Solicitudes',
        /* Mismas columnas que la hoja de control, más folio, vistos buenos y quién registró */
        exportar: { archivo: 'solicitudes_mercadeo', campos: [
            { titulo: 'Folio', valor: function (s) { return folio(s.smer_id); } },
            { titulo: 'Tipo', valor: function (s) { return esActividad(s) ? 'Actividad' : 'Trabajo'; } },
            { titulo: 'Fecha de registro', valor: function (s) { return String(s.fech_crea || '').substr(0, 10); } },
            { titulo: 'Agencia', valor: function (s) { return s.sede_nom || ''; } },
            { titulo: 'Institución, persona o grupo', valor: function (s) { return s.smer_solicitante || ''; } },
            { titulo: 'Solicitante', valor: function (s) { return s.smer_contacto || ''; } },
            { titulo: 'Teléfono', valor: function (s) { return s.smer_telefono || ''; } },
            { titulo: 'Solicitantes de respaldo', valor: function (s) { return s.respaldos || ''; } },
            { titulo: 'Nombre o tipo de actividad', valor: function (s) { return s.smer_titulo; } },
            { titulo: 'Qué piden', valor: apoyosTexto },
            { titulo: 'Monto de la donación (Q)', valor: function (s) { return s.smer_monto || ''; } },
            { titulo: 'Fecha requerida', valor: function (s) { return s.fech_requerida || ''; } },
            { titulo: 'Hora de entrega', valor: function (s) { return s.hora_entrega || ''; } },
            { titulo: 'Fecha de la actividad', valor: function (s) { return s.fech_evento || ''; } },
            { titulo: 'Hora de la actividad', valor: function (s) { return s.hora_evento || ''; } },
            { titulo: 'Fecha de devolución', valor: function (s) { return s.fech_devolver || ''; } },
            { titulo: 'Lugar', valor: function (s) { return s.smer_lugar || ''; } },
            { titulo: 'Descripción', valor: function (s) { return s.smer_descrip || ''; } },
            { titulo: 'Equipo', valor: function (s) { return s.equipo || ''; } },
            { titulo: 'Promotores', valor: function (s) { return s.promotores || ''; } },
            { titulo: 'Personal que va', valor: function (s) { return s.personas || ''; } },
            { titulo: 'Observación', valor: function (s) { return s.smer_observacion || ''; } },
            { titulo: 'Estado', valor: estadoTexto },
            { titulo: 'Observación del estado', valor: function (s) { return s.smer_estado_obs || ''; } },
            { titulo: 'Visto encargado de Mercadeo', valor: function (s) { return $.trim(s.vb_mercadeo || ''); } },
            { titulo: 'Visto Administración', valor: function (s) { return $.trim(s.vb_gerencia || ''); } },
            { titulo: 'Usuario que hizo la solicitud', valor: function (s) { return s.registro_usuario + ' · ' + s.registro; } }
        ] }
    });

    $('#lista, #calendario').on('click', '[data-ver]', function () { abrirDetalle(Number($(this).attr('data-ver'))); });
    $('#vista_sel').on('click', 'button', function () { cambiarVista($(this).attr('data-vista')); });
    $('#calendario').on('click', '[data-mes]', function () { moverMes(Number($(this).attr('data-mes'))); });
    /* Hasta que lleguen agencias y usuarios no se puede abrir: saldría con las listas vacías */
    $('#btn_nueva').prop('disabled', true).on('click', function () { abrirNueva(); });
    $('#btn_respaldo').on('click', respaldo);
    $('#nv_respaldos').on('click', '[data-quitar]', function () {
        $(this).closest('.cp-renglon').remove();
        $('#btn_respaldo').prop('hidden', false);
    });
    $('#nv_tipos').on('click', 'button', function () { cambiarTipo($(this).data('tipo')); });
    $('#nv_apoyos').on('change', 'input', mostrarSecciones);
    /* La Q ya está fija en el campo: si la escriben, se quita */
    $('#nv_monto').on('input', function () { if (/q/i.test(this.value)) { this.value = this.value.replace(/q/gi, ''); } });
    $('#btn_renglon').on('click', function () { renglon(); });
    $('#nv_renglones').on('click', '[data-quitar]', function () {
        if ($('#nv_renglones .cp-renglon').length > 1) { $(this).closest('.cp-renglon').remove(); }
    });
    $('#nv_evento').on('change cp-fecha', function () {
        /* Por comodidad: la fecha requerida se propone igual a la actividad y la devolución, al día siguiente */
        var v = $(this).val();
        if (!v) { return; }
        if (!$('#nv_requerida').val()) { $('#nv_requerida').val(v).trigger('cp-fecha'); }
        if (!$('#nv_devolver').val()) { $('#nv_devolver').val(diaSiguiente(v)).trigger('cp-fecha'); }
    });
    $('#form_nueva').on('input', 'input[type="tel"]', function () { this.value = this.value.replace(/[^\d]/g, '').slice(0, 8); });
    $('#form_nueva').on('submit', enviarNueva);
    $('#form_reprogramar').on('submit', enviarReprogramar);
    $('#form_permiso').on('submit', enviarPermiso);
    $('#det_acciones').on('click', '[data-accion]', function () { accion($(this).attr('data-accion'), $(this).attr('data-quien')); });
    $('#det_cuerpo').on('submit', '#form_nota', enviarNota);
    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });

    cargar(function () {
        var id = Number(Copeba.param('id'));
        if (id) { abrirDetalle(id); }
    });
});

function diaSiguiente(v) {
    var d = new Date(v + 'T00:00:00'); d.setDate(d.getDate() + 1);
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
}

function cargar(listo) {
    lista.cargando();
    $.post(URL_MER + 'sol_inicio').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.lista) { Copeba.error((r && r.message) || 'No se pudieron cargar las solicitudes.'); return; }
        cat = r;
        VISTOS = r.vistos; APROBACION = r.aprobacion;
        lista.datos(r.lista);
        if (!$('#calendario').prop('hidden')) { pintarCalendario(); }
        $('#btn_nueva').prop('disabled', false);
        if (listo) { listo(); }
    }).fail(function (xhr) {
        var r = Copeba.leer(xhr.responseText);
        Copeba.error((r && r.message) || 'No se pudieron cargar las solicitudes.');
    });
}

/* ---------- Nueva solicitud ---------- */

/* Sin datos: registrar. Con el detalle de una solicitud: editarla en el mismo formulario */
function abrirNueva(r) {
    editando = r ? r.solicitud : null;
    $('#form_nueva')[0].reset();
    $('#dlg_nueva_t').text(editando ? 'Editar ' + folio(editando.smer_id) : 'Nueva solicitud a Mercadeo');
    $('#nv_enviar').text(editando ? 'Guardar cambios' : 'Registrar solicitud').prop('disabled', false);
    $('#nv_tipos').prop('hidden', !!editando);
    $('#nv_requerida, #nv_evento, #nv_devolver, #nv_hora_entrega, #nv_hora_evento').val('').trigger('cp-fecha');

    var $ap = $('#nv_apoyos').empty();
    $.each(cat.apoyos, function (clave, texto) {
        $ap.append($('<label class="cp-check" style="margin:0">').append($('<input type="checkbox" name="apoyos">').val(clave), ' ', $('<span>').text(texto)));
    });

    /* Al editar, también se ofrece a quien ya iba como promotor aunque haya cambiado de puesto */
    var iban = r ? losDe(r, 'promotor') : [];
    var promotores = cat.personas.filter(function (u) { return cat.promotores.indexOf(Number(u.usu_id)) !== -1; });
    $.each(iban, function (_, p) {
        if (cat.promotores.indexOf(Number(p.usu_id)) === -1) { promotores.push({ usu_id: p.usu_id, usu_usuario: p.usu_usuario, usu_nom: p.nombre }); }
    });
    listaPersonas('#nv_promotores', promotores);
    listaPersonas('#nv_personas', cat.personas);
    $('#nv_sin_promotores').prop('hidden', promotores.length > 0);
    $('#nv_promotores').next('.select2').toggle(promotores.length > 0);
    $('#nv_promotores_ob').prop('hidden', !cat.promotores.length);
    $('#nv_respaldos').empty();
    $('#btn_respaldo').prop('hidden', false);

    $('#nv_renglones').empty();
    if (editando) { llenarEdicion(r); } else { renglon(); cambiarTipo('actividad'); }
    $('#nv_carta_actual').prop('hidden', !(editando && editando.arch_id));
    Copeba.dialogo('dlg_nueva');
}

/* Lista para elegir a varias personas buscando por código o nombre */
function listaPersonas(sel, personas) {
    var $p = $(sel).empty();
    $.each(personas, function (_, u) { $p.append($('<option>').val(u.usu_id).text(u.usu_usuario + ' · ' + nombreDe(u))); });
    if (!$p.data('select2')) {
        $p.select2({ width: '100%', placeholder: 'Buscar por código o nombre…', dropdownParent: $p.parent().addClass('cp-campo-lista') });
    }
    $p.val(null).trigger('change');
}

/* Personas de una solicitud que van por un apoyo (promotor o presencia) */
function losDe(r, apoyo) { return r.personas.filter(function (p) { return p.smpe_apoyo === apoyo; }); }

function llenarEdicion(r) {
    var s = r.solicitud;
    function poner(sel, v) { $(sel).val(v || ''); }
    poner('#nv_solicitante', s.smer_solicitante);
    poner('#nv_contacto', s.smer_contacto);
    poner('#nv_telefono', s.smer_telefono);
    poner('#nv_titulo', s.smer_titulo);
    poner('#nv_lugar', s.smer_lugar);
    poner('#nv_descrip', s.smer_descrip);
    poner('#nv_observacion', s.smer_observacion);
    poner('#nv_monto', s.smer_monto);
    poner('#nv_requerida', s.fech_requerida);
    poner('#nv_hora_entrega', s.hora_entrega);
    poner('#nv_devolver', s.fech_devolver);
    poner('#nv_evento', s.fech_evento);
    poner('#nv_hora_evento', s.hora_evento);
    $('#nv_apoyos input').each(function () { this.checked = tieneApoyo(s, this.value); });
    $.each(r.respaldos, function (_, c) {
        var $f = respaldo();
        $f.find('[name="respaldo_nombre"]').val(c.smco_nombre || '');
        $f.find('[name="respaldo_telefono"]').val(c.smco_telefono || '');
    });
    $.each(r.equipo, function (_, x) {
        var $f = renglon();
        $f.find('select').val(String(x.art_id));
        $f.find('[name="cantidad"]').val(x.cantidad);
    });
    if (!r.equipo.length) { renglon(); }
    $.each({ '#nv_promotores': 'promotor', '#nv_personas': 'presencia' }, function (sel, apoyo) {
        $(sel).val($.map(losDe(r, apoyo), function (p) { return String(p.usu_id); })).trigger('change');
    });
    cambiarTipo(s.smer_tipo);
    $('#nv_requerida, #nv_devolver, #nv_hora_entrega, #nv_hora_evento, #nv_evento').trigger('cp-fecha');
}

function nombreDe(u) { return $.trim(u.usu_nom + ' ' + (u.usu_ape || '')); }

/* Otro nombre u otro teléfono de la misma institución (hasta 5) */
function respaldo() {
    var $f = $('<div class="cp-renglon" style="grid-template-columns:1fr 1fr 32px">').append(
        $('<input type="text" class="cp-control" name="respaldo_nombre" maxlength="150" placeholder="Nombre de respaldo" aria-label="Nombre de respaldo">'),
        $('<input type="tel" class="cp-control" name="respaldo_telefono" maxlength="9" inputmode="numeric" placeholder="Teléfono, 8 dígitos" aria-label="Teléfono de respaldo">'),
        $('<button type="button" class="cp-icono-btn" data-quitar aria-label="Quitar">').text('×')).appendTo('#nv_respaldos');
    $f.find('input:first').trigger('focus');
    $('#btn_respaldo').prop('hidden', $('#nv_respaldos .cp-renglon').length >= 5);
    return $f;
}

/* Texto de una etiqueta; si es obligatoria lleva el asterisco rojo */
function etiqueta(sel, texto, obligatoria) {
    $(sel).text(texto);
    if (obligatoria) { $(sel).append(' ', $('<span class="cp-obligatorio" aria-hidden="true">').text('*')); }
}

function cambiarTipo(t) {
    $('#nv_tipo').val(t);
    $('#nv_tipos button').removeClass('activa').filter('[data-tipo="' + t + '"]').addClass('activa');
    var act = t === 'actividad';
    etiqueta('#nv_titulo_lbl', act ? 'Nombre o tipo de actividad' : 'Qué trabajo necesitas', true);
    $('#nv_titulo').attr('placeholder', act ? 'Ej. Acto de clausura, feria comunitaria' : 'Ej. Banner para la agencia');
    etiqueta('#nv_requerida_lbl', act ? 'Fecha requerida (entrega)' : 'Para cuándo lo necesitas (opcional)', act);
    etiqueta('#nv_descrip_lbl', act ? 'Descripción de la solicitud' : 'Describe el trabajo', true);
    $('#nv_descrip').attr('placeholder', act ? 'Qué piden exactamente (cantidades, montos, detalles)' : 'Medidas, textos, cantidad, colores, dónde se usará…');
    mostrarSecciones();
}

function mostrarSecciones() {
    var act = $('#nv_tipo').val() === 'actividad';
    var marcado = function (a) { return act && $('#nv_apoyos input[value="' + a + '"]').prop('checked'); };
    $('#form_nueva [data-para="actividad"]').prop('hidden', !act);
    $('#form_nueva [data-para="prestacion"]').prop('hidden', !marcado('prestacion'));
    $('#form_nueva [data-para="donacion"]').prop('hidden', !marcado('donacion'));
    $('#form_nueva [data-para="promotor"]').prop('hidden', !marcado('promotor'));
    $('#form_nueva [data-para="presencia"]').prop('hidden', !marcado('presencia'));
    etiqueta('#nv_hora_entrega_lbl', 'Hora de entrega', marcado('prestacion'));
    $('#nv_sin_equipo').prop('hidden', cat.articulos.length > 0);
    $('#btn_renglon, #nv_renglones').prop('hidden', !cat.articulos.length);
}

function renglon() {
    var $s = $('<select class="cp-control" name="art_id" aria-label="Equipo">').append($('<option value="">').text('Elegir equipo…'));
    var grupos = {};
    $.each(cat.articulos, function (_, a) {
        if (!grupos[a.grupo]) { grupos[a.grupo] = $('<optgroup>').attr('label', a.grupo).appendTo($s); }
        grupos[a.grupo].append($('<option>').val(a.art_id).text(a.art_nom + ' · ' + a.disponible + ' disponible' + (Number(a.disponible) === 1 ? '' : 's')));
    });
    return $('<div class="cp-renglon" style="grid-template-columns:1fr 90px 32px">').append(
        $s,
        $('<input type="number" class="cp-control" name="cantidad" min="1" step="1" value="1" aria-label="Cantidad">'),
        $('<button type="button" class="cp-icono-btn" data-quitar aria-label="Quitar">').text('×')).appendTo('#nv_renglones');
}

/* Arma los datos con lo que está a la vista según el tipo y lo marcado; las listas van como nombre[] */
function datosNueva() {
    var fd = new FormData();
    var listas = ['art_id', 'cantidad', 'promotores', 'personas', 'apoyos', 'respaldo_nombre', 'respaldo_telefono'];
    $('#form_nueva').find('input, select, textarea').filter(function () {
        return this.name && !$(this).closest('[hidden]').length;
    }).each(function () {
        if (this.type === 'file') { if (this.files.length) { fd.append(this.name, this.files[0]); } return; }
        if (this.type === 'checkbox' && !this.checked) { return; }
        var nombre = listas.indexOf(this.name) !== -1 ? this.name + '[]' : this.name;
        var v = $(this).val();
        if ($.isArray(v)) { $.each(v, function (_, x) { fd.append(nombre, x); }); } else { fd.append(nombre, v === null ? '' : v); }
    });
    return fd;
}

function enviarNueva(e) {
    e.preventDefault();
    var fd = datosNueva();
    var $b = $('#nv_enviar').prop('disabled', true);
    var id = editando ? editando.smer_id : null;
    if (id) { fd.append('smer_id', id); }
    function mandar() {
        $.ajax({ url: URL_MER + (id ? 'sol_editar' : 'sol_crear'), type: 'POST', data: fd, processData: false, contentType: false })
            .done(function (r) {
                r = Copeba.leer(r);
                $b.prop('disabled', false);
                if (r && r.status === 'duplicado') {
                    /* Ya hay otra abierta de la misma institución para esa fecha: se pregunta antes de registrar */
                    Copeba.confirmar(r.message, function () { swal.close(); fd.append('confirmar', '1'); $b.prop('disabled', true); mandar(); });
                    return;
                }
                if (!r || r.status !== 'ok') { Copeba.aviso((r && r.message) || 'No se pudo registrar la solicitud.'); return; }
                Copeba.dialogo('dlg_nueva', false);
                if (id) { Copeba.exito('Cambios guardados.'); recargarDetalle(id); return; }
                Copeba.toast('Solicitud ' + folio(r.smer_id) + ' registrada. Te avisaremos cada vez que cambie.', { tipo: 'exito', titulo: 'Solicitud registrada' });
                cargar();
            })
            .fail(function (xhr) {
                $b.prop('disabled', false);
                if (xhr.status === 401) { window.location.href = '../../index.php'; return; }
                var r = Copeba.leer(xhr.responseText);
                Copeba.aviso((r && r.message) || 'No se pudo registrar la solicitud.');
            });
    }
    mandar();
}

/* ---------- Detalle ---------- */

function abrirDetalle(id) {
    $.post(URL_MER + 'sol_detalle', { smer_id: id }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.solicitud) { Copeba.aviso((r && r.message) || 'La solicitud no existe.'); return; }
        pintarDetalle(r);
        Copeba.dialogo('dlg_detalle');
        /* Copeba.dialogo enfoca el primer campo (la nota, al final): se vuelve arriba para leer desde el inicio */
        var x = $('#dlg_detalle .cp-dialogo-x')[0];
        if (x) { x.focus({ preventScroll: true }); }
        $('#dlg_detalle, #det_cuerpo').scrollTop(0);
    }).fail(function (xhr) {
        var r = Copeba.leer(xhr.responseText);
        Copeba.aviso((r && r.message) || 'La solicitud no existe.');
    });
}

function subtitulo(texto) { return $('<h3 class="cp-panel-titulo" style="font-size:14px;margin:18px 0 8px">').text(texto); }

function pintarDetalle(r) {
    var s = r.solicitud;
    var act = esActividad(s);
    actual = s;
    detalle = r;
    $('#det_titulo').text(folio(s.smer_id) + ' · ' + (act ? s.smer_solicitante : s.smer_titulo));
    $('#det_sub').empty().append(estado(s), ' ', $('<span class="cp-suave">').text(act ? s.smer_titulo : 'Trabajo interno'));

    var $c = $('#det_cuerpo').empty();
    var $dl = $('<dl class="cp-sol-datos">');
    function dato(t, v) { if (v !== null && v !== undefined && $.trim(v) !== '') { $dl.append($('<dt>').text(t), $('<dd>').text(v)); } }
    dato('Agencia', s.sede_nom);
    dato('Usuario que hizo la solicitud', s.registro_usuario + ' · ' + s.registro + ' · ' + Copeba.fecha(s.fech_crea));
    /* La primera línea del historial es de quien la subió al sistema */
    var alta = r.seguimiento[0];
    if (alta && Number(alta.usu_id) !== Number(s.usu_id)) { dato('La subió al sistema', alta.persona); }
    var llamada = r.seguimiento.filter(function (g) { return g.smseg_tipo === 'llamada' && g.smseg_estado !== 'no_contesto'; }).pop();
    var sinRespuesta = r.seguimiento.filter(function (g) { return g.smseg_tipo === 'llamada' && g.smseg_estado === 'no_contesto'; });
    if (r.puede.llamada) {
        var ult = sinRespuesta[sinRespuesta.length - 1];
        dato('Llamada al solicitante', 'Pendiente de informarle' + (ult ? ' · ' + sinRespuesta.length + (sinRespuesta.length === 1 ? ' intento' : ' intentos') + ' sin respuesta (el último: '
            + Copeba.fecha(ult.fech_crea) + ' ' + Copeba.hora(ult.fech_crea) + ', ' + ult.persona + ')' : '')
            + (!r.puede.no_contesto ? '. Llama al contacto de respaldo' + (r.solicitud.respaldos ? ': ' + r.solicitud.respaldos : ' (no tiene registrado)') + '.' : ''));
    }
    else if (llamada) { dato('Llamada al solicitante', 'Contestó · le informó ' + llamada.persona + ' · ' + Copeba.fecha(llamada.fech_crea) + ' ' + Copeba.hora(llamada.fech_crea)); }
    if (act) {
        dato('Solicitante', [s.smer_contacto, s.smer_telefono].filter(Boolean).join(' · '));
        dato('Solicitantes de respaldo', s.respaldos);
        dato('Qué piden', apoyosTexto(s));
        dato('Lugar', s.smer_lugar);
        dato('Fecha requerida', fechaHora(s.fech_requerida, s.hora_entrega));
        dato('Actividad', fechaHora(s.fech_evento, s.hora_evento));
        dato('Devolución del equipo', s.fech_devolver ? Copeba.fecha(s.fech_devolver) : '');
    } else {
        dato('Para cuándo', s.fech_requerida ? Copeba.fecha(s.fech_requerida) : '');
    }
    dato('Atiende', $.trim(s.atiende || ''));
    $c.append($dl);
    /* Qué piden, con sus palabras: un renglón más de los datos, con su título */
    if (s.smer_descrip) { dato('Descripción', s.smer_descrip); $dl.children('dd').last().css('white-space', 'pre-line'); }
    if (s.smer_observacion) { $c.append($('<p class="cp-suave" style="white-space:pre-line;margin:0 0 12px">').text('Observación: ' + s.smer_observacion)); }
    if (s.arch_id) {
        $c.append($('<p style="margin:0 0 12px">').append($('<a class="cp-btn cp-btn-borde cp-btn-chico" target="_blank" rel="noopener">')
            .attr('href', URL_MER + 'archivo&id=' + encodeURIComponent(s.arch_id)).text('Ver PDF de la solicitud' + (s.arch_nombre ? ' (' + s.arch_nombre + ')' : ''))));
    }
    if (s.smer_estado_obs && ABIERTAS.indexOf(s.smer_estado) === -1) {
        $c.append($('<div class="cp-ayuda-caja">').append($('<strong class="cp-bloque">').text(estadoTexto(s)), $('<span style="white-space:pre-line">').text(s.smer_estado_obs)));
    }

    /* Vistos buenos */
    if (act) {
        $c.append(subtitulo('Confirmación (' + cuantosVistos(s) + ' de ' + requeridos(s).length + ')'));
        var $v = $('<dl class="cp-sol-datos">');
        $.each(requeridos(s), function (_, q) {
            var t = VISTOS[q] + ' · ' + APROBACION[q].filter(function (a) { return tieneApoyo(s, a); }).map(function (a) { return cat.apoyos[a] || a; }).join(', ');
            var dado = s['vb_' + q + '_usu'];
            var $dd = $('<dd>').append(dado
                ? $('<span>').append($('<span class="cp-estado abierto">').text('Visto bueno'), ' ',
                                     $('<small class="cp-suave">').text($.trim(s['vb_' + q]) + ' · ' + Copeba.fecha(s['vb_' + q + '_fech'])))
                : $('<span class="cp-estado pendiente">').text('Pendiente'));
            /* Si lo dio el encargado de Mercadeo en nombre de Administración: con permiso de quién */
            var pre = 'Visto bueno de ' + VISTOS[q] + ': Con permiso de ';
            var g = dado && r.seguimiento.filter(function (x) { return x.smseg_tipo === 'visto' && (x.smseg_texto || '').indexOf(pre) === 0; }).pop();
            if (g) { $dd.append($('<div class="cp-suave">').text('Con permiso de ' + g.smseg_texto.substring(pre.length))); }
            $v.append($('<dt>').text(t), $dd);
        });
        $c.append($v);
    }

    /* Equipo */
    if (r.equipo.length) {
        $c.append(subtitulo('Equipo'));
        var disponibles = {};
        $.each(cat.articulos, function (_, a) { disponibles[a.art_id] = Number(a.disponible); });
        var falta = false;
        var $t = $('<table class="cp-tabla"><thead><tr><th>Equipo</th><th class="cp-der">Cant.</th><th>Situación</th></tr></thead><tbody></tbody></table>');
        $.each(r.equipo, function (_, x) {
            var sit;
            if (x.pres_id) {
                sit = x.fech_devuelto ? $('<span>').append($('<span class="cp-estado abierto">').text('Devuelto'), ' ', $('<small class="cp-suave">').text(x.pres_estado_vuelta || ''))
                                      : $('<span class="cp-estado pendiente">').text('Prestado desde ' + Copeba.fecha(x.fech_salida));
            } else if (GESTIONA && ['pendiente', 'revision', 'confirmada', 'reprogramada'].indexOf(s.smer_estado) !== -1) {
                var hay = disponibles[x.art_id] || 0;
                if (hay < Number(x.cantidad)) { falta = true; }
                sit = $('<span class="cp-estado">').addClass(hay >= Number(x.cantidad) ? 'abierto' : 'cerrado').text(hay + ' disponible' + (hay === 1 ? '' : 's') + ' hoy');
            } else {
                sit = $('<span class="cp-suave">').text('—');
            }
            $t.find('tbody').append($('<tr>').append(
                $('<td>').append($('<span>').text(x.art_nom), $('<small class="cp-suave cp-bloque">').text(x.grupo)),
                $('<td class="cp-der cp-mono">').text(x.cantidad),
                $('<td>').append(sit)));
        });
        $c.append($('<div class="cp-tabla-caja">').append($t));
        if (falta) { $c.append($('<p class="cp-ayuda-caja aviso">').text('Hoy no hay suficiente de todo lo pedido. Revisa los préstamos pendientes antes de entregar.')); }
        /* El mismo equipo reservado para otras actividades en fechas que se cruzan */
        if (r.choques && r.choques.length && ['pendiente', 'revision', 'confirmada', 'reprogramada'].indexOf(s.smer_estado) !== -1) {
            $.each(r.choques, function (_, x) {
                var junto = Number(x.otros) + Number(x.evr_cantidad), sobra = junto <= Number(x.total);
                $c.append($('<p class="cp-ayuda-caja">').addClass(sobra ? '' : 'aviso').text(
                    x.art_nom + ': también reservado para ' + x.eventos + ' (' + x.otros + ') en las mismas fechas. ' +
                    (sobra ? 'Alcanza: hay ' + x.total + ' en total.' : 'No alcanza: entre todas piden ' + junto + ' y hay ' + x.total + '.')));
            });
        }
    }

    /* Promotores y personal que va */
    $.each({ promotor: 'Promotores', presencia: 'Personal que va' }, function (apoyo, titulo) {
        var van = losDe(r, apoyo);
        if (!van.length) { return; }
        var $ul = $('<ul class="cp-comentarios">');
        $.each(van, function (_, p) { $ul.append($('<li>').append($('<strong class="cp-mono">').text(p.usu_usuario), ' ', $('<span>').text(p.nombre))); });
        $c.append(subtitulo(titulo), $ul);
    });

    /* Seguimiento: cambios de estado, vistos buenos y notas */
    $c.append(subtitulo('Seguimiento'));
    var $h = $('<ul class="cp-pasos-hist">');
    $.each(r.seguimiento, function (_, g) {
        var titulo = g.smseg_tipo === 'nota' ? 'Nota de ' + g.persona
                   : g.smseg_tipo === 'edicion' ? 'Editada · ' + g.persona
                   : g.smseg_tipo === 'visto' || g.smseg_tipo === 'llamada' ? g.persona
                   : (ESTADOS[g.smseg_estado] || [g.smseg_estado])[0] + ' · ' + g.persona;
        $h.append($('<li>').toggleClass('mal', g.smseg_tipo === 'estado' && ['rechazada', 'cancelada'].indexOf(g.smseg_estado) !== -1).append(
            $('<strong>').text(titulo),
            g.smseg_texto ? $('<span class="cp-bloque" style="white-space:pre-line">').text(g.smseg_texto) : null,
            $('<small>').text(Copeba.fecha(g.fech_crea) + ' ' + Copeba.hora(g.fech_crea))));
    });
    $c.append($h);
    if (r.puede.nota) {
        $c.append($('<form id="form_nota" class="cp-comentar">').append(
            $('<textarea class="cp-control" rows="2" maxlength="1000" placeholder="Nota de seguimiento (llamadas, acuerdos, avisos de la agencia…)" aria-label="Nota de seguimiento">'),
            $('<button type="submit" class="cp-btn cp-btn-primario cp-btn-chico">').text('Agregar nota')));
    }

    /* Acciones según el estado y quién mira (el servidor lo vuelve a comprobar) */
    var p = r.puede;
    var $a = $('#det_acciones').empty();
    function boton(texto, acc, clase, quien) {
        var $b = $('<button type="button" class="cp-btn">').addClass(clase || 'cp-btn-borde').attr('data-accion', acc).text(texto);
        if (quien) { $b.attr('data-quien', quien); }
        $a.append($b);
    }
    if (p.cancelar) { boton('Cancelar', 'cancelar', 'cp-btn-borde cp-btn-peligro'); }
    if (p.rechazar) { boton('Rechazar', 'rechazar', 'cp-btn-borde cp-btn-peligro'); }
    if (p.editar) { boton('Editar', 'editar'); }
    if (p.llamada) {
        boton('Contestó la llamada', 'llamada', 'cp-btn-primario');
        if (p.no_contesto) { boton('No contestó', 'no_contesto', 'cp-btn-borde'); }
    }
    if (p.reprogramar) { boton('Reprogramar', 'reprogramar'); }
    $.each(p.vistos, function (_, q) { boton('Visto bueno · ' + VISTOS[q], 'visto', 'cp-btn-primario', q); });
    if (p.tomar) { boton('Tomar el trabajo', 'tomar', 'cp-btn-primario'); }
    if (p.entregar) { boton(r.equipo.length ? 'Entregar equipo' : 'Marcar entregada', 'entregar', 'cp-btn-primario'); }
    if (p.recibir) { boton('Recibir todo el equipo', 'recibir', 'cp-btn-primario'); }
    if (p.completar) { boton(act ? 'Marcar completada' : 'Marcar terminado', 'completar', 'cp-btn-primario'); }
    $a.append($('<button type="button" class="cp-btn cp-btn-borde" data-cerrar>').text('Cerrar'));
}

/* ===== Calendario del mes: cada actividad en el día en que se hace ===== */
var MESES_CAL = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
var mesCal = null;   /* [año, mes 0-11] que se está viendo */

function cambiarVista(v) {
    var cal = v === 'calendario';
    $('#vista_sel button').each(function () { var si = $(this).attr('data-vista') === v; $(this).toggleClass('activa', si).attr('aria-pressed', si); });
    $('#lista').prop('hidden', cal);
    $('#calendario').prop('hidden', !cal);
    if (cal) { pintarCalendario(); }
}

function moverMes(paso) {
    if (paso === 0 || !mesCal) { mesCal = null; } else { var d = new Date(mesCal[0], mesCal[1] + paso, 1); mesCal = [d.getFullYear(), d.getMonth()]; }
    pintarCalendario();
}

/* Color según cómo va: falta aprobarla, confirmada (o ya con el equipo), atrasada o ya cerrada */
function claseCal(s) {
    if (Number(s.atrasada) === 1) { return 'atrasada'; }
    if (porConfirmar(s)) { return 'por-confirmar'; }
    return s.smer_estado === 'completada' ? 'cerrada' : 'confirmada';
}

function pintarCalendario() {
    var hoy = cat.hoy || new Date().toISOString().slice(0, 10);
    if (!mesCal) { mesCal = [Number(hoy.slice(0, 4)), Number(hoy.slice(5, 7)) - 1]; }
    var dos = function (n) { return String(n).padStart(2, '0'); };
    var iso = function (d) { return d.getFullYear() + '-' + dos(d.getMonth() + 1) + '-' + dos(d.getDate()); };

    /* Actividades por fecha (las rechazadas y canceladas no ocupan el día) */
    var porDia = {};
    $.each(cat.lista || [], function (_, s) {
        if (!esActividad(s) || !s.fech_evento || ['rechazada', 'cancelada'].indexOf(s.smer_estado) !== -1) { return; }
        (porDia[s.fech_evento] = porDia[s.fech_evento] || []).push(s);
    });

    var $c = $('#calendario').empty();
    var titulo = MESES_CAL[mesCal[1]].replace(/^./, function (x) { return x.toUpperCase(); }) + ' ' + mesCal[0];
    $c.append($('<div class="cp-calmes-cab">').append(
        $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-mes="-1" aria-label="Mes anterior">').text('‹'),
        $('<h2>').text(titulo),
        $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-mes="1" aria-label="Mes siguiente">').text('›'),
        $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-mes="0">').text('Hoy'),
        $('<div class="cp-calmes-leyenda">').append(
            $('<span>').append('<i class="por-confirmar"></i>', 'Falta aprobar'),
            $('<span>').append('<i class="confirmada"></i>', 'Confirmada'),
            $('<span>').append('<i class="atrasada"></i>', 'Equipo atrasado'),
            $('<span>').append('<i class="cerrada"></i>', 'Completada'))));

    var $g = $('<div class="cp-calmes-grid">');
    $.each(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'], function (_, d) { $g.append($('<div class="cp-calmes-dsem">').text(d)); });
    /* Desde el lunes de la semana del día 1 hasta el domingo de la semana del último día */
    var primero = new Date(mesCal[0], mesCal[1], 1);
    var d = new Date(mesCal[0], mesCal[1], 1 - ((primero.getDay() + 6) % 7));
    var ultimo = new Date(mesCal[0], mesCal[1] + 1, 0);
    var total = 0;
    while (d <= ultimo || d.getDay() !== 1) {
        var f = iso(d);
        var $dia = $('<div class="cp-calmes-dia">').toggleClass('fuera', d.getMonth() !== mesCal[1]).toggleClass('hoy', f === hoy)
            .append($('<span class="cp-calmes-num">').text(d.getDate()));
        var del = (porDia[f] || []).sort(function (a, b) { return (a.hora_evento || '').localeCompare(b.hora_evento || ''); });
        if (d.getMonth() === mesCal[1]) { total += del.length; }
        $.each(del, function (_, s) {
            $dia.append($('<button type="button" class="cp-calmes-act">').addClass(claseCal(s)).attr('data-ver', s.smer_id)
                .attr('title', [folio(s.smer_id), s.smer_titulo, s.smer_lugar, s.equipo, estadoTexto(s)].filter(Boolean).join(' · '))
                .append($('<span>').text((s.hora_evento ? s.hora_evento + ' ' : '') + s.smer_solicitante),
                        s.equipo ? $('<small>').text(s.equipo) : null));
        });
        $g.append($dia);
        d.setDate(d.getDate() + 1);
    }
    $c.append($g);
    if (!total) { $c.append($('<p class="cp-vacio">').text('No hay actividades este mes.')); }
}

function recargarDetalle(id) { cargar(function () { abrirDetalle(id); }); }

function accion(acc, quien) {
    if (!actual) { return; }
    var id = actual.smer_id;
    function enviar(op, extra, exito) {
        Copeba.enviar(URL_MER + op, $.extend({ smer_id: id }, extra || {}), 'No se pudo completar.').done(function () {
            Copeba.exito(exito);
            recargarDetalle(id);
        });
    }
    switch (acc) {
        case 'visto':
            if (quien === 'gerencia' && detalle.puede.autoriza) { abrirPermiso(); break; }
            Copeba.confirmar('¿Dar el visto bueno de ' + VISTOS[quien] + ' a ' + folio(id) + '?', function () {
                enviar('sol_visto', { quien: quien }, 'Visto bueno registrado.');
            });
            break;
        case 'editar':
            var abrir = function () { Copeba.dialogo('dlg_detalle', false); abrirNueva(detalle); };
            if (cuantosVistos(actual)) {
                Copeba.confirmar(folio(id) + ' ya tiene vistos buenos. Si guardas cambios, habrá que darlos otra vez. ¿Editar de todos modos?', function () { swal.close(); abrir(); });
            } else { abrir(); }
            break;
        case 'llamada':
            Copeba.confirmar('¿Confirmas que el solicitante de ' + folio(id) + ' contestó y se le informó que su solicitud ' + (actual.smer_estado === 'rechazada' ? 'NO fue aceptada' : 'fue aceptada') + '?', function () {
                enviar('sol_llamada', {}, 'Llamada registrada.');
            });
            break;
        case 'no_contesto':
            var ultimo = detalle.seguimiento.filter(function (g) { return g.smseg_tipo === 'llamada' && g.smseg_estado === 'no_contesto'; }).length + 1 >= MAX_INTENTOS;
            Copeba.confirmar('¿Registrar que se llamó al solicitante de ' + folio(id) + ' y no contestó?' + (ultimo ? ' Es el último intento: después hay que llamar al contacto de respaldo.' : ' Seguirá en "Por llamar" para intentarlo de nuevo.'), function () {
                enviar('sol_no_contesto', {}, ultimo ? 'Intento registrado. Ahora llama al contacto de respaldo.' : 'Intento registrado. Sigue pendiente de llamar.');
            });
            break;
        case 'reprogramar':
            abrirReprogramar();
            break;
        case 'entregar':
            Copeba.confirmar(actual.equipo
                ? '¿Entregar el equipo de ' + folio(id) + '? Sale de bodega como préstamo a nombre de ' + actual.registro + '.'
                : '¿Marcar como entregado el apoyo de ' + folio(id) + '?', function () { enviar('sol_entregar', {}, 'Entregada.'); });
            break;
        case 'recibir':
            Copeba.pedirTexto('¿Cómo volvió el equipo?', 'Ej. Completo y en buen estado', function (t) { enviar('sol_recibir', { estado_vuelta: t }, 'Devolución registrada.'); });
            break;
        case 'completar':
            if (esActividad(actual)) {
                Copeba.confirmar('¿Marcar ' + folio(id) + ' como completada?', function () { enviar('sol_completar', {}, 'Solicitud completada.'); });
            } else {
                Copeba.pedirTexto('¿Qué se entregó?', 'Ej. Banner impreso, lo recoge en recepción', function (t) { enviar('sol_completar', { obs: t }, 'Trabajo terminado.'); });
            }
            break;
        case 'tomar':
            enviar('sol_tomar', {}, 'Ahora estás a cargo.');
            break;
        case 'rechazar':
            Copeba.pedirTexto('Motivo del rechazo', 'Ej. No hay presupuesto de patrocinio este mes', function (t) { enviar('sol_rechazar', { obs: t }, 'Solicitud rechazada.'); });
            break;
        case 'cancelar':
            Copeba.pedirTexto('Motivo de la cancelación', 'Ej. La institución suspendió la actividad', function (t) { enviar('sol_cancelar', { obs: t }, 'Solicitud cancelada.'); });
            break;
    }
}

/* El encargado de Mercadeo da el visto de Administración eligiendo con permiso de quién */
function abrirPermiso() {
    var $p = $('#pm_usuario').empty().append('<option></option>');
    var quienes = cat.personas.filter(function (u) { return cat.autorizan.indexOf(Number(u.usu_id)) !== -1; });
    $.each(quienes, function (_, u) { $p.append($('<option>').val(u.usu_id).text(u.usu_usuario + ' · ' + nombreDe(u))); });
    if (!$p.data('select2')) {
        $p.select2({ width: '100%', placeholder: 'Buscar por código o nombre…', dropdownParent: $p.parent().addClass('cp-campo-lista') });
    }
    $p.val(quienes.length === 1 ? quienes[0].usu_id : null).trigger('change');
    $('#pm_vacio').prop('hidden', quienes.length > 0);
    $('#form_permiso [type=submit]').prop('disabled', !quienes.length);
    $('#dlg_pm_t').text('Visto bueno a ' + folio(actual.smer_id));
    Copeba.dialogo('dlg_permiso');
}

function enviarPermiso(e) {
    e.preventDefault();
    var id = actual.smer_id, quien = $('#pm_usuario').val();
    if (!quien) { Copeba.aviso('Elige con permiso de qué usuario das el visto bueno.'); return; }
    Copeba.enviar(URL_MER + 'sol_visto', { smer_id: id, quien: 'gerencia', autoriza_id: quien }, 'No se pudo dar el visto bueno.').done(function () {
        Copeba.dialogo('dlg_permiso', false);
        Copeba.exito('Visto bueno registrado.');
        recargarDetalle(id);
    });
}

function abrirReprogramar() {
    var s = actual;
    $('#form_reprogramar')[0].reset();
    $('#rp_requerida').val(s.fech_requerida || '');
    $('#rp_hora_entrega').val(s.hora_entrega || '');
    $('#rp_evento').val(s.fech_evento || '');
    $('#rp_hora_evento').val(s.hora_evento || '');
    $('#rp_devolver').val(s.fech_devolver || '');
    $('#form_reprogramar input').trigger('cp-fecha');
    $('#rp_devolver_caja').prop('hidden', !tieneApoyo(s, 'prestacion'));
    Copeba.dialogo('dlg_reprogramar');
}

function enviarReprogramar(e) {
    e.preventDefault();
    var id = actual.smer_id;
    var d = $('#form_reprogramar').serializeArray().filter(function (x) { return x.name !== 'fech_devolver' || tieneApoyo(actual, 'prestacion'); });
    d.push({ name: 'smer_id', value: id });
    Copeba.enviar(URL_MER + 'sol_reprogramar', $.param(d), 'No se pudo reprogramar.').done(function () {
        Copeba.dialogo('dlg_reprogramar', false);
        Copeba.exito('Solicitud reprogramada.');
        recargarDetalle(id);
    });
}

function enviarNota(e) {
    e.preventDefault();
    var id = actual.smer_id;
    var $t = $(this).find('textarea');
    var texto = $.trim($t.val());
    if (!texto) { $t.trigger('focus'); return; }
    var $b = $(this).find('button').prop('disabled', true);
    Copeba.enviar(URL_MER + 'sol_nota', { smer_id: id, texto: texto }, 'No se pudo guardar la nota.')
        .done(function () { recargarDetalle(id); })
        .always(function () { $b.prop('disabled', false); });
}
