/* Solicitudes de compra: lista, detalle con avance, cotizaciones y cada paso.
   El servidor decide a quién le toca (me_toca); aquí solo se muestran los botones.
   Todo texto de la base se inserta con .text(). */
var URL_COM = '../../controller/compra.php?op=';
var cat = { solicitudes: [], categorias: [], articulos: [], bodegas: [], prioridades: [], proveedores: [], montos: {} };
var filtro = 'toca', actual = null, detalle = null;

var ESTADOS = {
    revision: ['Revisión técnica', 'proceso'], por_aprobar: ['Por aprobar', 'pendiente'], gerencia: ['Gerencia', 'pendiente'],
    aprobada: ['Aprobada', 'abierto'], comprada: ['Comprada', 'proceso'], recibida: ['Recibida', 'proceso'],
    liquidada: ['Liquidada', 'revisada'], devuelta: ['Devuelta', 'pendiente'], rechazada: ['Rechazada', 'cerrado'], cancelada: ['Cancelada', 'neutro']
};
var ABIERTAS = ['revision', 'por_aprobar', 'gerencia', 'aprobada', 'comprada', 'recibida', 'devuelta'];
var PASOS_TXT = { enviada: 'Solicitud', revision: 'Revisión técnica', aprobacion: 'Aprobación', gerencia: 'Gerencia',
                  compra: 'Compra', recepcion: 'Recepción', liquidacion: 'Liquidación' };
var DECISION_TXT = { hecho: 'hecho', aprobado: 'aprobó', rechazado: 'rechazó', devuelto: 'devolvió', cancelada: 'canceló' };

function q(n) { return 'Q' + Number(n || 0).toLocaleString('es-GT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function dinero(v) { var n = parseFloat(String(v || '').replace(/[Q,\s]/g, '')); return isNaN(n) ? 0 : n; }
function chip(e) { var x = ESTADOS[e] || [e, 'neutro']; return $('<span class="cp-estado">').addClass(x[1]).text(x[0]); }
function opciones(sel, lista, valor, texto, vacio) {
    var $s = $(sel).empty();
    if (vacio !== undefined) { $s.append($('<option value="">').text(vacio)); }
    $.each(lista, function (_, x) { $s.append($('<option>').val(x[valor]).text(typeof texto === 'function' ? texto(x) : x[texto])); });
    return $s;
}

$(function () {
    $('#filtros').on('click', 'button', function () {
        filtro = $(this).data('filtro');
        $(this).addClass('activa').siblings().removeClass('activa');
        pintarLista();
    });
    $('#buscar').on('input', pintarLista);
    $('#lista').on('click', '[data-sol]', function () { abrir(Number($(this).attr('data-sol'))); });

    $('#btn_nueva').on('click', function () { nueva(false); });
    $('#btn_regularizar').on('click', function () { nueva(true); });
    $('#btn_renglon').on('click', function () { renglon(); });
    $('#renglones').on('click', '[data-quitar]', function () {
        if ($('#renglones .cp-renglon').length > 1) { $(this).closest('.cp-renglon').remove(); calcular(); }
    });
    $('#renglones').on('input change', 'input, select', calcular);
    $('#renglones').on('input change', '[name=descrip], [name=cat]', function () { clearTimeout(window.tDup); window.tDup = setTimeout(buscarDuplicados, 300); });
    /* Al elegir categoría se habilita la descripción, con sugerencias del catálogo de esa categoría */
    $('#renglones').on('change', '[name=cat]', function () { prepararDescripcion($(this).closest('.cp-renglon'), true); });
    /* Si lo escrito es un artículo del catálogo, se sugiere su último precio */
    $('#renglones').on('change', '[name=descrip]', function () {
        var $r = $(this).closest('.cp-renglon'), a = artPorNombre($r.find('[name=cat]').val(), $(this).val());
        if (a && !dinero($r.find('[name=precio]').val()) && Number(a.art_precio_ref) > 0) { $r.find('[name=precio]').val(a.art_precio_ref); calcular(); }
    });
    $('#form_sol').on('submit', enviarSolicitud);

    $('#detalle').on('click', '[data-accion]', accion);
    $('#detalle').on('submit', '#form_comentario', function (e) {
        e.preventDefault();
        var t = $.trim($(this).find('textarea').val());
        if (!t) { return; }
        var $b = $(this).find('button').prop('disabled', true);
        Copeba.enviar(URL_COM + 'comentar', { sol_id: actual, texto: t }, 'No se pudo enviar el comentario.')
            .done(function () { abrir(actual); }).always(function () { $b.prop('disabled', false); });
    });
    $('#form_cot').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this); fd.append('sol_id', actual);
        if (!fd.get('proveedor') && !fd.get('enlace') && !$('#cot_archivo')[0].files.length) { Copeba.aviso('Adjunta la cotización, pega el enlace o escribe el proveedor.'); return; }
        Copeba.enviar(URL_COM + 'cotizacion', fd, 'No se pudo agregar la opción.')
            .done(function () { Copeba.dialogo('dlg_cot', false); abrir(actual); });
    });
    $('#form_comprar').on('submit', function (e) {
        e.preventDefault();
        var precios = {}, fd = new FormData(this);
        $('#com_precios input').each(function () { if ($(this).val() !== '') { precios[$(this).data('ren')] = $(this).val(); } });
        fd.append('sol_id', actual);
        fd.append('precios', JSON.stringify(precios));
        Copeba.enviar(URL_COM + 'comprar', fd, 'No se pudo registrar la compra.')
            .done(function () { Copeba.dialogo('dlg_comprar', false); Copeba.toast('Avisamos a quien la recibe.', { tipo: 'exito', titulo: 'Compra registrada' }); recargar(); });
    });
    $('#com_precios').on('input', 'input', function () {
        var t = 0, completo = true;
        $('#com_precios input').each(function () { if ($(this).val() === '') { completo = false; } t += dinero($(this).val()) * Number($(this).data('cant')); });
        if (completo) { $('#com_total').val(t.toFixed(2)); }
    });

    $('#btn_config').on('click', abrirConfig);
    $('#form_config').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_COM + 'config_guardar', $(this).serialize(), 'No se pudo guardar.')
            .done(function () { Copeba.dialogo('dlg_config', false); Copeba.exito('Configuración guardada.'); cargar(); });
    });
    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });

    cargar(function () {
        var sol = Number(Copeba.param('sol')), tick = Number(Copeba.param('tick'));
        if (sol) { abrir(sol); }
        else if (tick) { nueva(false, tick); }
    });
});

/* ===== Lista ===== */
function cargar(despues) {
    $('#btn_nueva, #btn_regularizar').prop('disabled', true);
    $('#lista').empty().append($('<li class="cp-vacio">').text('Cargando…'));
    $.post(URL_COM + 'inicio').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.solicitudes) { Copeba.error('No se pudieron cargar las solicitudes.'); return; }
        cat = r;
        $('#btn_nueva, #btn_regularizar').prop('disabled', false);
        $('#btn_config').prop('hidden', !r.admin);
        opciones('#sol_prio', r.prioridades, 'prio_id', 'prio_nom');
        opciones('#sol_bod', r.bodegas, 'bod_id', function (b) { return b.bod_nom + (b.bod_nom.indexOf(b.sede_nom) === -1 ? ' · ' + b.sede_nom : ''); }, 'La que corresponda');
        var $p = $('#lista_proveedores').empty();
        $.each(r.proveedores, function (_, p) { $p.append($('<option>').val(p.prov_nom)); });
        var toca = r.solicitudes.filter(function (s) { return s.me_toca; }).length;
        $('#n_toca').text(toca || '');
        if (!toca && filtro === 'toca') { $('#filtros [data-filtro="mias"]').trigger('click'); } else { pintarLista(); }
        if (despues) { despues(); }
    });
}

function pintarLista() {
    var texto = String($('#buscar').val() || '').toLowerCase();
    var lista = cat.solicitudes.filter(function (s) {
        if (filtro === 'toca' && !s.me_toca) { return false; }
        if (filtro === 'mias' && !s.mia) { return false; }
        if (filtro === 'abiertas' && ABIERTAS.indexOf(s.sol_estado) === -1) { return false; }
        return !texto || [s.folio, s.resumen, s.solicitante, s.sede_nom, s.area_nom, s.sol_motivo].join(' ').toLowerCase().indexOf(texto) !== -1;
    });
    var $l = $('#lista').empty();
    if (!lista.length) {
        $l.append($('<li class="cp-vacio">').text(filtro === 'toca' ? 'No tienes solicitudes pendientes. ¡Todo al día!' : 'No hay solicitudes en esta vista.'));
        return;
    }
    $.each(lista, function (_, s) {
        $l.append($('<li>').append($('<button type="button" class="cp-sol-item">').attr('data-sol', s.sol_id).toggleClass('activa', Number(s.sol_id) === actual).append(
            $('<div class="cp-fila-sb">').append(
                $('<strong class="cp-mono">').append(s.me_toca ? $('<span class="cp-me-toca" title="Te toca actuar">') : null, document.createTextNode(s.folio)),
                chip(s.sol_estado)),
            $('<span class="cp-sol-resumen">').text(s.resumen || ''),
            $('<div class="cp-fila-sb">').append(
                $('<small>').text([s.solicitante, s.sede_nom].filter(Boolean).join(' · ')),
                $('<small class="cp-mono">').text(q(s.sol_total_real || s.sol_total_est))))));
    });
}

/* Después de una acción: lista (sin catálogos) y detalle AL MISMO TIEMPO */
function recargar() {
    $.post(URL_COM + 'lista').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.solicitudes) { return; }
        cat.solicitudes = r.solicitudes;
        $('#n_toca').text(r.solicitudes.filter(function (s) { return s.me_toca; }).length || '');
        pintarLista();
    });
    if (actual) { abrir(actual); }
}

/* ===== Detalle ===== */
function abrir(id) {
    actual = id;
    $('#lista .cp-sol-item').removeClass('activa').filter('[data-sol="' + id + '"]').addClass('activa');
    /* Si es la misma solicitud (recarga tras una acción) se deja la vista actual hasta que llegue la nueva */
    if (!detalle || Number(detalle.solicitud.sol_id) !== id) { $('#detalle').empty().append($('<p class="cp-vacio">').text('Cargando…')); }
    else { $('#detalle [data-accion]').prop('disabled', true); }
    $.post(URL_COM + 'detalle', { sol_id: id }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.solicitud) { $('#detalle').empty().append($('<p class="cp-vacio">').text('No se pudo abrir la solicitud.')); return; }
        detalle = r;
        pintarDetalle(r);
        if (window.matchMedia('(max-width: 1100px)').matches) { document.getElementById('detalle').scrollIntoView({ behavior: 'smooth' }); }
    }).fail(function () { $('#detalle').empty().append($('<p class="cp-vacio">').text('No tienes acceso a esta solicitud.')); });
}

function etapas(s) {
    var e = [{ k: 'enviada', t: 'Solicitud' }];
    if (s.areas_revisan || s.sol_estado === 'revision' || detalle.pasos.some(function (p) { return p.paso === 'revision'; })) { e.push({ k: 'revision', t: 'Revisión técnica' }); }
    e.push({ k: 'por_aprobar', t: s.nivel === 'jefe' ? 'Jefe de agencia' : 'Administración' });
    if (s.sol_estado === 'gerencia' || Number(s.sol_total_est) >= cat.montos.gerencia || detalle.pasos.some(function (p) { return p.paso === 'gerencia'; })) { e.push({ k: 'gerencia', t: 'Gerencia' }); }
    if (Number(s.sol_regularizar) !== 1) { e.push({ k: 'aprobada', t: 'Compra' }); }
    e.push({ k: 'comprada', t: 'Recepción' }, { k: 'recibida', t: 'Liquidación' });
    return e;
}

function pintarDetalle(r) {
    var s = r.solicitud, $d = $('#detalle').empty();
    var mal = ['rechazada', 'cancelada'].indexOf(s.sol_estado) !== -1;

    $d.append($('<div class="cp-fila-sb" style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">').append(
        $('<div>').append(
            $('<small class="cp-suave">').text('Solicitud de compra' + (Number(s.sol_regularizar) === 1 ? ' · regularización' : '')),
            $('<h2 class="cp-panel-titulo" style="margin:2px 0 0">').text(s.folio)),
        chip(s.sol_estado)));

    /* Avance */
    var lista = etapas(s), idx = -1;
    $.each(lista, function (i, x) { if (x.k === s.sol_estado) { idx = i; } });
    if (s.sol_estado === 'liquidada') { idx = lista.length; }
    if (s.sol_estado === 'devuelta') { idx = 0; }
    var $a = $('<div class="cp-avance">').css('--pasos', lista.length);
    $.each(lista, function (i, x) {
        $a.append($('<div>').text(x.t).toggleClass('hecho', i < idx || (mal && i === 0)).toggleClass('actual', i === idx && !mal).toggleClass('mal', mal && i === Math.max(idx, 1)));
    });
    $d.append($a);

    if (s.sol_estado === 'devuelta') {
        var ult = r.pasos.filter(function (p) { return p.decision === 'devuelto'; }).pop();
        $d.append($('<p class="cp-ayuda-caja aviso">').text('Devuelta' + (ult ? ' por ' + ult.persona + ': ' + (ult.comentario || '') : '') + '. Corrígela y vuelve a enviarla.'));
    }
    if (s.me_toca) { $d.append($('<p class="cp-ayuda-caja">').text(textoMeToca(s))); }

    /* Datos */
    var $dl = $('<dl class="cp-sol-datos">');
    function dato(t, v) { if (v !== null && v !== undefined && v !== '') { $dl.append($('<dt>').text(t), $('<dd>').text(v)); } }
    dato('Pidió', s.solicitante);
    dato('Área y sede', [s.area_nom, s.sede_nom].filter(Boolean).join(' · '));
    dato('Fecha', s.fech_crea ? Copeba.fecha(s.fech_crea) : '');
    dato('Urgencia', s.prio_nom);
    dato('Aprueba', s.nivel === 'jefe' ? 'Jefe de agencia (dentro de los montos)' : 'Administración');
    dato('Bodega', s.bod_nom);
    dato('Ticket', s.tick_id ? Copeba.folio(s.tick_id) : '');
    dato('Proveedor', s.sol_proveedor);
    dato('Factura', s.sol_factura_num);
    $d.append($dl);
    if (r.archivos && r.archivos.length) {
        var $f = $('<p class="cp-sol-archivos" style="display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px">');
        $.each(r.archivos, function (_, a) {
            $f.append($('<a class="cp-btn cp-btn-borde cp-btn-chico" target="_blank" rel="noopener">')
                .attr('href', URL_COM + 'archivo&id=' + encodeURIComponent(a.arch_id))
                .text((a.sa_tipo === 'factura' ? 'Factura: ' : '') + a.arch_nombre));
        });
        $d.append($f);
    }
    $d.append($('<p style="white-space:pre-line;margin:0 0 16px">').text(s.sol_motivo));

    /* Renglones */
    var $t = $('<table class="cp-tabla"><thead><tr><th>Artículo</th><th class="cp-der">Cant.</th><th class="cp-der">Q unidad</th><th class="cp-der">Subtotal</th></tr></thead><tbody></tbody></table>');
    var hayEnOtra = [];
    $.each(r.renglones, function (_, x) {
        var precio = x.ren_precio_real !== null && x.ren_precio_real !== undefined ? x.ren_precio_real : x.ren_precio_est;
        $t.find('tbody').append($('<tr>').append(
            $('<td>').append($('<span>').text(x.ren_descrip), $('<small class="cp-suave cp-bloque">').text(x.catart_nom)),
            $('<td class="cp-der cp-mono">').text(x.ren_cantidad),
            $('<td class="cp-der cp-mono">').text(q(precio)),
            $('<td class="cp-der cp-mono">').text(q(precio * x.ren_cantidad))));
        if (x.donde_hay && x.donde_hay.length) { hayEnOtra.push(x); }
    });
    $d.append($('<div class="cp-tabla-caja">').append($t));
    $d.append($('<div class="cp-total-linea">').append($('<span>').text(s.sol_total_real ? 'Total pagado' : 'Total estimado'), $('<strong>').text(q(s.sol_total_real || s.sol_total_est))));

    /* Antes de comprar: hay en otra bodega → sugerir traslado */
    if (hayEnOtra.length && ['revision', 'por_aprobar', 'gerencia', 'aprobada'].indexOf(s.sol_estado) !== -1) {
        var $h = $('<div class="cp-ayuda-caja aviso">').append($('<strong class="cp-bloque">').text('Hay existencia en bodega: considera un traslado antes de comprar'));
        $.each(hayEnOtra, function (_, x) {
            $h.append($('<span class="cp-bloque">').text(x.ren_descrip + ': ' + x.donde_hay.map(function (b) { return b.exi_cantidad + ' en ' + b.bod_nom; }).join(', ')));
        });
        $d.append($h);
    }

    /* Cotizaciones */
    /* Agrega opciones cualquiera que vea la solicitud; recomendar o quitar, quien pidió o a quien le toca */
    var abiertaCot = ['revision', 'por_aprobar', 'gerencia', 'devuelta', 'aprobada'].indexOf(s.sol_estado) !== -1;
    var editaCot = abiertaCot && (s.me_toca || s.mia);
    if (r.cotizaciones.length || abiertaCot) {
        $d.append($('<h3 class="cp-panel-titulo" style="font-size:14px;margin:18px 0 8px">').text('Opciones de compra y cotizaciones'));
        if (r.cotizaciones.length) {
            var conMonto = r.cotizaciones.filter(function (c) { return Number(c.cot_monto) > 0; });
            var menor = conMonto.length ? Math.min.apply(null, conMonto.map(function (c) { return Number(c.cot_monto); })) : -1;
            var $c = $('<table class="cp-tabla cp-cotiz"><thead><tr><th>Opción</th><th>Entrega</th><th>Garantía</th><th class="cp-der">Total</th><th></th></tr></thead><tbody></tbody></table>');
            $.each(r.cotizaciones, function (i, c) {
                var $acc = $('<td class="cp-der">');
                if (Number(c.cot_recomendada) === 1) { $acc.append($('<span class="cp-estado abierto">').text('Recomendada')); }
                if (editaCot) {
                    if (Number(c.cot_recomendada) !== 1) { $acc.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr({ 'data-accion': 'recomendar', 'data-cot': c.cot_id }).text('Recomendar')); }
                    $acc.append(' ', $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr({ 'data-accion': 'quitar_cot', 'data-cot': c.cot_id, 'aria-label': 'Quitar cotización' }).text('Quitar'));
                }
                $c.find('tbody').append($('<tr>').toggleClass('recomendada', Number(c.cot_recomendada) === 1).toggleClass('mejor', Number(c.cot_monto) === menor && r.cotizaciones.length > 1).append(
                    $('<td>').append($('<small class="cp-suave">').text((i + 1) + '. '), $('<span>').text(c.cot_proveedor),
                        c.cot_nota ? $('<small class="cp-suave cp-bloque">').text(c.cot_nota) : null,
                        (c.cot_enlace || Number(c.arch_id)) ? $('<span class="cp-bloque" style="display:flex;gap:6px;margin-top:4px">').append(
                            enlaceSeguro(c.cot_enlace) ? $('<a target="_blank" rel="noopener noreferrer" class="cp-btn cp-btn-borde cp-btn-chico">').attr('href', c.cot_enlace).text('Ver en la tienda') : null,
                            Number(c.arch_id) ? $('<a target="_blank" rel="noopener" class="cp-btn cp-btn-borde cp-btn-chico">').attr('href', URL_COM + 'archivo&id=' + encodeURIComponent(c.arch_id)).text('Cotización') : null) : null),
                    $('<td>').text(c.cot_entrega || '—'), $('<td>').text(c.cot_garantia || '—'),
                    $('<td class="monto cp-der">').text(Number(c.cot_monto) > 0 ? q(c.cot_monto) : 'Ver cotización'), $acc));
            });
            $d.append($('<div class="cp-tabla-caja">').append($c));
        } else {
            $d.append($('<p class="cp-suave" style="font-size:12.5px">').text('Opcional: agrega enlaces o cotizaciones para comparar proveedor, entrega, garantía y precio.'));
        }
        if (abiertaCot) { $d.append($('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-accion="cotizacion">').text(r.cotizaciones.length ? '+ Agregar otra opción' : '+ Agregar opción o cotización')); }
    }

    /* Acciones */
    var $b = $('<div class="cp-acciones" style="display:flex;flex-wrap:wrap;gap:8px;margin:20px 0">');
    if (s.me_toca) {
        if (['revision', 'por_aprobar', 'gerencia'].indexOf(s.sol_estado) !== -1) {
            $b.append(boton('aprobar', s.sol_estado === 'revision' ? 'Visto bueno técnico' : 'Aprobar', 'cp-btn-primario'),
                      boton('devolver', 'Devolver para corregir', 'cp-btn-borde'), boton('rechazar', 'Rechazar', 'cp-btn-borde cp-btn-peligro'));
        } else if (s.sol_estado === 'aprobada') { $b.append(boton('comprar', 'Registrar la compra', 'cp-btn-primario')); }
        else if (s.sol_estado === 'comprada') { $b.append(boton('recibir', s.bod_nom ? 'Recibir en ' + s.bod_nom : 'Marcar como recibida', 'cp-btn-primario')); }
        else if (s.sol_estado === 'recibida') { $b.append(boton('liquidar', 'Marcar como liquidada', 'cp-btn-primario')); }
    }
    if (s.mia && s.sol_estado === 'devuelta') { $b.append(boton('corregir', 'Corregir y reenviar', 'cp-btn-primario')); }
    if (s.mia && ['revision', 'por_aprobar', 'devuelta'].indexOf(s.sol_estado) !== -1) { $b.append(boton('cancelar', 'Cancelar solicitud', 'cp-btn-borde cp-btn-peligro')); }
    if ($b.children().length) { $d.append($b); }

    /* Comentarios */
    $d.append($('<h3 class="cp-panel-titulo" style="font-size:14px;margin:18px 0 8px">').text('Comentarios' + (r.comentarios.length ? ' (' + r.comentarios.length + ')' : '')));
    var $cm = $('<ul class="cp-comentarios">');
    $.each(r.comentarios, function (_, c) {
        $cm.append($('<li>').toggleClass('mio', Number(c.usu_id) === Number(cat.yo)).append(
            $('<strong>').text(c.persona), $('<small class="cp-suave">').text(' · ' + Copeba.fecha(c.fech_crea) + ' ' + Copeba.hora(c.fech_crea)),
            $('<span class="cp-bloque">').text(c.com_texto)));
    });
    if (!r.comentarios.length) { $cm.append($('<li class="cp-suave">').text('Sin comentarios. Úsalos para preguntar o aclarar sin devolver la solicitud.')); }
    $d.append($cm, $('<form id="form_comentario" class="cp-comentar">').append(
        $('<textarea class="cp-control" rows="2" maxlength="1000" placeholder="Escribe un comentario…" aria-label="Comentario">'),
        $('<button type="submit" class="cp-btn cp-btn-primario cp-btn-chico">').text('Comentar')));

    /* Historial */
    if (r.pasos.length) {
        $d.append($('<h3 class="cp-panel-titulo" style="font-size:14px;margin:18px 0 8px">').text('Historial'));
        var $h2 = $('<ul class="cp-pasos-hist">');
        $.each(r.pasos, function (_, p) {
            $h2.append($('<li>').toggleClass('mal', ['rechazado', 'devuelto', 'cancelada'].indexOf(p.decision) !== -1).append(
                $('<strong>').text((PASOS_TXT[p.paso] || p.paso) + ' · ' + p.persona + ' ' + (DECISION_TXT[p.decision] || p.decision)),
                p.comentario ? $('<span class="cp-bloque">').text(p.comentario) : null,
                $('<small>').text(Copeba.fecha(p.fech_crea) + ' ' + Copeba.hora(p.fech_crea))));
        });
        $d.append($h2);
    }
}

function boton(acc, texto, clase) { return $('<button type="button" class="cp-btn">').addClass(clase).attr('data-accion', acc).text(texto); }

function textoMeToca(s) {
    return {
        revision: 'Te toca la revisión técnica: confirma que lo pedido es lo adecuado (marca, especificación, compatibilidad).',
        por_aprobar: 'Te toca aprobar esta compra.' + (Number(s.sol_total_est) >= cat.montos.gerencia ? ' Por el monto, después pasa a Gerencia.' : ''),
        gerencia: 'Te toca la aprobación de Gerencia (compras desde ' + q(cat.montos.gerencia) + ').',
        aprobada: 'Aprobada: registra la compra con los datos de la factura.',
        comprada: 'Comprada: cuando llegue, márcala como recibida. Lo que pase de ' + q(500) + ' por unidad se registra como activo.',
        recibida: 'Recibida: falta la liquidación contable.',
        devuelta: 'Te la devolvieron: corrígela y reenvíala.'
    }[s.sol_estado] || 'Te toca actuar en esta solicitud.';
}

function accion() {
    var acc = $(this).data('accion'), s = detalle.solicitud, cot = $(this).data('cot');
    var hecho = function (msg) { return function () { Copeba.exito(msg); recargar(); }; };
    switch (acc) {
        case 'aprobar':
            Copeba.confirmar('¿' + (s.sol_estado === 'revision' ? 'Dar el visto bueno técnico a' : 'Aprobar') + ' la solicitud ' + s.folio + ' por ' + q(s.sol_total_real || s.sol_total_est) + '?', function () {
                Copeba.enviar(URL_COM + 'decidir', { sol_id: s.sol_id, decision: 'aprobar' }, 'No se pudo aprobar.').done(hecho('Listo. Avisamos al siguiente paso.'));
            });
            break;
        case 'devolver':
        case 'rechazar':
            Copeba.pedirTexto(acc === 'devolver' ? '¿Qué debe corregir?' : '¿Por qué se rechaza?', 'Escribe el motivo', function (t) {
                Copeba.enviar(URL_COM + 'decidir', { sol_id: s.sol_id, decision: acc, comentario: t }, 'No se pudo guardar.').done(hecho(acc === 'devolver' ? 'Solicitud devuelta.' : 'Solicitud rechazada.'));
            });
            break;
        case 'cotizacion': $('#form_cot')[0].reset(); Copeba.dialogo('dlg_cot'); break;
        case 'recomendar': Copeba.enviar(URL_COM + 'recomendar', { cot_id: cot }, 'No se pudo marcar.').done(function () { abrir(actual); }); break;
        case 'quitar_cot':
            Copeba.confirmar('¿Quitar esta cotización?', function () {
                Copeba.enviar(URL_COM + 'quitar_cotizacion', { cot_id: cot }, 'No se pudo quitar.').done(function () { abrir(actual); });
            }, { peligro: true });
            break;
        case 'comprar': abrirComprar(); break;
        case 'recibir':
            Copeba.confirmar('¿Confirmas que recibiste lo comprado?' + (s.bod_nom ? ' Entrará a ' + s.bod_nom + '.' : ''), function () {
                Copeba.enviar(URL_COM + 'recibir', { sol_id: s.sol_id }, 'No se pudo registrar.').done(hecho('Recepción registrada.'));
            });
            break;
        case 'liquidar':
            Copeba.confirmar('¿Marcar ' + s.folio + ' como liquidada?', function () {
                Copeba.enviar(URL_COM + 'liquidar', { sol_id: s.sol_id }, 'No se pudo liquidar.').done(hecho('Compra liquidada.'));
            });
            break;
        case 'cancelar':
            Copeba.confirmar('¿Cancelar la solicitud ' + s.folio + '?', function () {
                Copeba.enviar(URL_COM + 'cancelar', { sol_id: s.sol_id }, 'No se pudo cancelar.').done(hecho('Solicitud cancelada.'));
            }, { peligro: true });
            break;
        case 'corregir': corregir(); break;
    }
}

function abrirComprar() {
    var s = detalle.solicitud, rec = detalle.cotizaciones.filter(function (c) { return Number(c.cot_recomendada) === 1; })[0];
    $('#form_comprar')[0].reset();
    $('#com_prov').val(rec ? rec.cot_proveedor : '');
    $('#com_total').val(rec ? rec.cot_monto : s.sol_total_est);
    var $p = $('#com_precios').empty();
    $.each(detalle.renglones, function (_, x) {
        $p.append($('<label class="cp-renglon" style="grid-template-columns:1fr 120px">').append(
            $('<span>').text(x.ren_cantidad + ' × ' + x.ren_descrip),
            $('<input type="text" class="cp-control" inputmode="decimal">').attr({ 'data-ren': x.ren_id, 'data-cant': x.ren_cantidad, placeholder: x.ren_precio_est })));
    });
    Copeba.dialogo('dlg_comprar');
}

/* ===== Nueva / corregir ===== */
function artPorNombre(catId, nombre) {
    nombre = String(nombre || '').trim().toLowerCase();
    return cat.articulos.filter(function (a) { return Number(a.catart_id) === Number(catId) && a.art_nom.toLowerCase() === nombre; })[0];
}

var nRenglon = 0;
function renglon(x) {
    x = x || {};
    var id = 'sug_' + (++nRenglon);
    var $cat = opciones($('<select class="cp-control" name="cat" aria-label="Categoría">'), cat.categorias, 'catart_id', 'catart_nom', 'Elige la categoría…');
    var $desc = $('<input type="text" class="cp-control" name="descrip" maxlength="200" autocomplete="off" aria-label="Qué es">').attr('list', id);
    var $r = $('<div class="cp-renglon">').append(
        $cat, $desc, $('<datalist>').attr('id', id),
        $('<input type="number" class="cp-control" name="cantidad" min="1" step="1" aria-label="Cantidad">').val(x.ren_cantidad || 1),
        $('<input type="text" class="cp-control" name="precio" inputmode="decimal" placeholder="0.00" aria-label="Precio por unidad">').val(x.ren_precio_est || ''),
        $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico" data-quitar aria-label="Quitar renglón">').text('×'));
    $('#renglones').append($r);
    if (x.catart_id) { $cat.val(x.catart_id); }
    $desc.val(x.ren_descrip || '');
    prepararDescripcion($r, false);
    calcular();
}

function prepararDescripcion($r, enfocar) {
    var c = $r.find('[name=cat]').val(), $desc = $r.find('[name=descrip]'), $l = $r.find('datalist').empty();
    $.each(cat.articulos, function (_, a) { if (Number(a.catart_id) === Number(c)) { $l.append($('<option>').val(a.art_nom)); } });
    $desc.prop('disabled', !c).attr('placeholder', c ? ($l.children().length ? 'Escribe o elige del catálogo' : 'Describe lo que se necesita') : 'Primero elige la categoría');
    if (c && enfocar) { $desc.trigger('focus'); }
}

function datosRenglones() {
    return $('#renglones .cp-renglon').map(function () {
        var $r = $(this);
        var a = artPorNombre($r.find('[name=cat]').val(), $r.find('[name=descrip]').val());
        return { catart_id: $r.find('[name=cat]').val(), art_id: a ? a.art_id : '', descrip: $r.find('[name=descrip]').val(),
                 cantidad: $r.find('[name=cantidad]').val(), precio: $r.find('[name=precio]').val() };
    }).get();
}

function calcular() {
    var total = 0, maxU = 0, m = cat.montos;
    $.each(datosRenglones(), function (_, x) { var p = dinero(x.precio); total += p * (Number(x.cantidad) || 0); maxU = Math.max(maxU, p); });
    $('#total_est').text(q(total));
    var t, ap = aprobadores || { jefes: [], admin: [], gerencia: [] };
    var nombres = function (l, alterno) { return l.length ? l.join(', ') : alterno; };
    if ($('#sol_regularizar').val() === '1') { t = 'La aprueba: ' + nombres(ap.admin, 'Administración') + ' (regularización).'; }
    else if (ap.jefes.length && maxU <= m.jefe_unidad && total <= m.jefe_total) { t = 'La aprueba: ' + nombres(ap.jefes, 'tu Jefe de Agencia') + ' (hasta ' + q(m.jefe_unidad) + ' por unidad y ' + q(m.jefe_total) + ' en total).'; }
    else { t = 'La aprueba: ' + nombres(ap.admin, 'Administración') + (total >= m.gerencia ? '; después Gerencia: ' + nombres(ap.gerencia, 'Gerencia') + ' (desde ' + q(m.gerencia) + ')' : '') + '.'; }
    $('#quien_aprueba').text(t + ' Si incluye equipo de cómputo o promocionales, antes lo revisa el área técnica.');
}

/* ¿Ya hay en curso una solicitud parecida (que la persona puede ver: su sede)? Evita pedir dos veces lo mismo */
function sinAcentos(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
function buscarDuplicados() {
    var palabras = [];
    $.each(datosRenglones(), function (_, r) {
        $.each(sinAcentos(r.descrip).split(/[^a-z0-9ñ]+/), function (_, p) { if (p.length >= 4 && palabras.indexOf(p) === -1) { palabras.push(p); } });
    });
    var propia = Number($('#sol_id').val()) || 0;
    var parecidas = palabras.length ? cat.solicitudes.filter(function (s) {
        if (ABIERTAS.indexOf(s.sol_estado) === -1 || Number(s.sol_id) === propia) { return false; }
        var texto = sinAcentos(s.resumen);
        return palabras.some(function (p) { return texto.indexOf(p) !== -1; });
    }).slice(0, 4) : [];
    var $a = $('#aviso_duplicado').empty().prop('hidden', !parecidas.length);
    if (!parecidas.length) { return; }
    $a.append($('<strong class="cp-bloque">').text('¿Ya la pidió alguien? Hay solicitudes parecidas en curso:'));
    $.each(parecidas, function (_, s) {
        $a.append($('<span class="cp-bloque">').text(s.folio + ' · ' + (s.resumen || '') + ' — ' + [s.solicitante, s.area_nom, s.sede_nom].filter(Boolean).join(' · ') + ' (' + (ESTADOS[s.sol_estado] || [s.sol_estado])[0] + ')'));
    });
    $a.append($('<small class="cp-bloque" style="margin-top:4px">').text('Si es lo mismo, coordina con esa persona en lugar de enviar otra solicitud.'));
}

var aprobadores = null;
function nueva(regularizar, tick) {
    if (!aprobadores) { $.post(URL_COM + 'aprobadores').done(function (r) { r = Copeba.leer(r); if (r && r.admin) { aprobadores = r; calcular(); } }); }
    var f = $('#form_sol')[0];
    f.reset();
    $('#sol_id').val(''); $('#sol_tick').val(tick || ''); $('#sol_regularizar').val(regularizar ? '1' : '');
    $('#dlg_sol_t').text(regularizar ? 'Registrar una compra ya hecha' : 'Nueva solicitud de compra');
    $('#dlg_sol_nota').text(tick ? 'Para el ticket ' + Copeba.folio(tick) + '. ' : 'Pide lo que necesitas; el sistema la envía a quien debe revisarla y aprobarla.');
    $('#aviso_regularizar, #campos_regularizar').prop('hidden', !regularizar);
    $('#campo_comentario').prop('hidden', true);
    $('#sol_enviar').text(regularizar ? 'Enviar para aprobación' : 'Enviar solicitud');
    $('#sol_prio').val(cat.prioridades.length > 1 ? cat.prioridades[1].prio_id : '');
    $('#renglones').empty();
    $('#aviso_duplicado').empty().prop('hidden', true);
    $('#campos_opcion').prop('hidden', !!regularizar).prop('open', false);
    renglon();
    Copeba.dialogo('dlg_sol');
}

function corregir() {
    var s = detalle.solicitud;
    nueva(false);
    $('#sol_id').val(s.sol_id);
    $('#dlg_sol_t').text('Corregir ' + s.folio);
    $('#sol_motivo').val(s.sol_motivo); $('#sol_prio').val(s.prio_id); $('#sol_bod').val(s.bod_id || '');
    $('#campo_comentario').prop('hidden', false);
    $('#campos_opcion').prop('hidden', true);
    $('#sol_enviar').text('Reenviar');
    $('#renglones').empty();
    $.each(detalle.renglones, function (_, x) { renglon(x); });
}

function enviarSolicitud(e) {
    e.preventDefault();
    var regularizar = $('#sol_regularizar').val() === '1';
    if (regularizar && !$('#reg_archivo')[0].files.length) { Copeba.aviso('Adjunta la factura o el comprobante de la compra.'); return; }
    var fd = new FormData();
    $.each($(this).serializeArray(), function (_, d) { if (['cat', 'descrip', 'cantidad', 'precio'].indexOf(d.name) === -1) { fd.append(d.name, d.value); } });
    fd.append('renglones', JSON.stringify(datosRenglones()));
    if (regularizar) { fd.append('factura_archivo', $('#reg_archivo')[0].files[0]); }
    var $b = $('#sol_enviar').prop('disabled', true);
    Copeba.enviar(URL_COM + 'guardar', fd, 'No se pudo enviar la solicitud.').done(function (r) {
        Copeba.dialogo('dlg_sol', false);
        Copeba.toast('Avisamos a quien debe revisarla.', { tipo: 'exito', titulo: 'Solicitud ' + r.folio + ' enviada' });
        actual = Number(r.sol_id);
        $('#filtros [data-filtro="mias"]').trigger('click');
        recargar();
    }).always(function () { $b.prop('disabled', false); });
}

/* ===== Configuración ===== */
function abrirConfig() {
    $.post(URL_COM + 'config').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.config) { Copeba.error('No se pudo cargar la configuración.'); return; }
        var $c = $('#config_cuerpo').empty();
        $c.append($('<h3 class="cp-panel-titulo" style="font-size:14px;margin:16px 0 8px">').text('Montos'));
        $.each(r.config, function (_, x) {
            $c.append($('<div class="cp-campo cp-campo-corto">').append(
                $('<label>').attr('for', 'cfgv_' + x.cfg_clave).text(x.cfg_descrip || x.cfg_clave),
                $('<input type="text" class="cp-control" inputmode="decimal">').attr({ id: 'cfgv_' + x.cfg_clave, name: 'cfg_' + x.cfg_clave }).val(x.cfg_valor)));
        });
        Copeba.dialogo('dlg_config');
    });
}

/* Solo enlaces http(s): nunca javascript: ni otros esquemas */
function enlaceSeguro(u) { return /^https?:\/\//i.test(String(u || '')); }
