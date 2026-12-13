/* Bodega e inventario: existencias, movimientos, préstamos, activos y bajas.
   Todo texto de la base se inserta con .text(). El servidor vuelve a comprobar
   que la persona maneja la bodega en cada operación. */
var URL_BOD = '../../controller/bodega.php?op=';
var cat = { bodegas: [], todas: [], categorias: [], articulos: [], personas: [], areas: [], sedes: [] };
var bodActual = null, existencias = [], tipoMov = 'entrada';
var listas = {};
var ICO_CAJA = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-5 9 5v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M7 21v-8h10v8"/></svg>';

var TIPOS_MOV = {
    entrada: 'Ingreso', salida: 'Entrega', traslado_sale: 'Traslado (sale)', traslado_entra: 'Traslado (entra)',
    ajuste: 'Conteo', prestamo: 'Préstamo', devolucion: 'Devolución'
};
var ESTADOS_ACT = {
    en_uso: ['Activo', 'abierto'], bodega: ['En bodega', 'neutro'], reparacion: ['En reparación', 'pendiente'],
    baja: ['Baja', 'cerrado'], donado: ['Donado', 'proceso']
};
var AYUDA = {
    entrada: 'Lo que entra a esta bodega: compra sin solicitud, existencia inicial o una donación recibida.',
    salida: 'Entrega a una persona o área. Para promocionales, escribe la campaña o evento.',
    traslado: 'Envía existencia a otra bodega (p. ej. de Tecnología a una agencia). Avisa a sus encargados.',
    prestar: 'Carpas, vallas y material que se presta y vuelve. Queda pendiente hasta su devolución.',
    ajuste: 'Después de contar físicamente: la existencia queda en la cantidad contada y se anota la diferencia.',
    minimo: 'Cuando la existencia llegue a este número o menos, se marca como "Stock bajo" y se avisa.'
};

function nombreArt(a) { return a.art_nom + (a.art_unidad && a.art_unidad !== 'unidad' ? ' (' + a.art_unidad + ')' : ''); }
function opciones(sel, lista, valor, texto, vacio) {
    var $s = $(sel).empty();
    if (vacio !== undefined) { $s.append($('<option value="">').text(vacio)); }
    $.each(lista, function (_, x) { $s.append($('<option>').val(x[valor]).text(typeof texto === 'function' ? texto(x) : x[texto])); });
    return $s;
}
function chip(texto, clase) { return $('<span class="cp-estado">').addClass(clase).text(texto); }
function stock(x) {
    var n = Number(x.exi_cantidad);
    return $('<span class="cp-stock">').toggleClass('bajo', Number(x.bajo) === 1 && n > 0).toggleClass('cero', n === 0)
        .text(n + ' ' + (x.art_unidad === 'unidad' ? (n === 1 ? 'ud' : 'uds') : x.art_unidad));
}
function select2(sel) {
    $(sel).select2({ width: '100%', allowClear: true, placeholder: '', language: { noResults: function () { return 'Sin resultados'; } } });
}

$(function () {
    listas.existencias = Copeba.listado('#lista_existencias', {
        id: 'bod_existencias', titulo: 'Existencias', descripcion: 'Lo que hay en esta bodega.', icono: ICO_CAJA,
        pestanas: [
            { texto: 'Todo', filtro: null },
            { texto: 'Stock bajo', filtro: function (x) { return Number(x.bajo) === 1; } },
            { texto: 'Agotado', filtro: function (x) { return Number(x.exi_cantidad) === 0; } }
        ],
        placeholder: 'Buscar artículo o categoría…',
        buscar: function (x) { return x.art_nom + ' ' + x.catart_nom; },
        columnas: [
            { titulo: 'Artículo', render: function (x) { return $('<div>').append($('<strong>').text(x.art_nom), $('<small class="cp-suave cp-bloque">').text(x.catart_nom)); } },
            { titulo: 'Existencia', orden: function (x) { return Number(x.exi_cantidad); }, render: stock },
            { titulo: 'Mínimo', clase: 'cp-mono', orden: function (x) { return Number(x.exi_minimo); }, render: function (x) { return Number(x.exi_minimo) || '—'; } },
            { titulo: 'Estado', orden: function (x) { return Number(x.bajo); }, render: function (x) {
                if (Number(x.exi_cantidad) === 0) { return chip('Agotado', 'cerrado'); }
                if (Number(x.bajo) === 1) { return chip('Stock bajo', 'pendiente'); }
                if (Number(x.prestados) > 0) { return chip(x.prestados + ' prestado(s)', 'proceso'); }
                return chip('Disponible', 'abierto');
            } },
            { titulo: '', clase: 'cp-der', render: function (x) {
                return $('<span class="cp-iconos-fila">').append(
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-entregar', x.art_id).text('Entregar'));
            } }
        ],
        vacio: 'Esta bodega aún no tiene artículos. Registra un ingreso.',
        total: 'Artículos',
        exportar: { archivo: 'existencias', campos: [
            { titulo: 'Artículo', valor: function (x) { return x.art_nom; } },
            { titulo: 'Categoría', valor: function (x) { return x.catart_nom; } },
            { titulo: 'Existencia', valor: function (x) { return x.exi_cantidad; } },
            { titulo: 'Mínimo', valor: function (x) { return x.exi_minimo; } }
        ] }
    });

    listas.movimientos = Copeba.listado('#lista_movimientos', {
        id: 'bod_movimientos', titulo: 'Movimientos', descripcion: 'Entradas, entregas, traslados y conteos (últimos 1000).', icono: ICO_CAJA,
        pestanas: [
            { texto: 'Todos', filtro: null },
            { texto: 'Entradas', filtro: function (m) { return Number(m.mov_cantidad) > 0; } },
            { texto: 'Salidas', filtro: function (m) { return Number(m.mov_cantidad) < 0; } }
        ],
        placeholder: 'Buscar artículo, persona, campaña…',
        buscar: function (m) { return [m.art_nom, m.para, m.para_area, m.mov_campania, m.mov_motivo, m.registro, m.bodega_otra].join(' '); },
        columnas: [
            { titulo: 'Fecha', clase: 'cp-mono', orden: function (m) { return m.fech_crea; }, render: function (m) { return Copeba.fecha(m.fech_crea) + ' ' + Copeba.hora(m.fech_crea); } },
            { titulo: 'Tipo', render: function (m) { return TIPOS_MOV[m.mov_tipo] || m.mov_tipo; } },
            { titulo: 'Artículo', render: function (m) { return m.art_nom; } },
            { titulo: 'Cantidad', clase: 'cp-mono', orden: function (m) { return Number(m.mov_cantidad); },
              render: function (m) { var n = Number(m.mov_cantidad); return $('<span>').css('color', n < 0 ? 'var(--cp-rojo)' : 'var(--cp-verde-oscuro)').text((n > 0 ? '+' : '') + n); } },
            { titulo: 'Detalle', render: function (m) {
                var d = [m.para, m.para_area, m.mov_campania ? 'Campaña: ' + m.mov_campania : '', m.bodega_otra, m.tick_id ? 'Ticket ' + Copeba.folio(m.tick_id) : '', m.sol_id ? 'Compra SC-' + m.sol_id : '', m.mov_motivo].filter(Boolean);
                return $('<span class="cp-suave">').text(d.join(' · '));
            } },
            { titulo: 'Registró', render: function (m) { return m.registro; } }
        ],
        vacio: 'Sin movimientos.', total: 'Movimientos',
        exportar: { archivo: 'movimientos', campos: [
            { titulo: 'Fecha', valor: function (m) { return m.fech_crea; } },
            { titulo: 'Tipo', valor: function (m) { return TIPOS_MOV[m.mov_tipo] || m.mov_tipo; } },
            { titulo: 'Artículo', valor: function (m) { return m.art_nom; } },
            { titulo: 'Cantidad', valor: function (m) { return m.mov_cantidad; } },
            { titulo: 'Para', valor: function (m) { return m.para || m.para_area || m.mov_campania || m.bodega_otra || ''; } },
            { titulo: 'Motivo', valor: function (m) { return m.mov_motivo || ''; } },
            { titulo: 'Registró', valor: function (m) { return m.registro; } }
        ] }
    });

    listas.prestamos = Copeba.listado('#lista_prestamos', {
        id: 'bod_prestamos', titulo: 'Préstamos', descripcion: 'Carpas, vallas y material que debe volver.', icono: ICO_CAJA,
        pestanas: [
            { texto: 'Pendientes', filtro: function (p) { return !p.fech_devuelto; } },
            { texto: 'Atrasados', filtro: function (p) { return Number(p.atrasado) === 1; } },
            { texto: 'Todos', filtro: null }
        ],
        placeholder: 'Buscar artículo, responsable o evento…',
        buscar: function (p) { return [p.art_nom, p.responsable, p.pres_evento].join(' '); },
        columnas: [
            { titulo: 'Artículo', render: function (p) { return $('<div>').append($('<strong>').text(p.pres_cantidad + ' × ' + p.art_nom), $('<small class="cp-suave cp-bloque">').text(p.pres_evento)); } },
            { titulo: 'Responsable', render: function (p) { return p.responsable; } },
            { titulo: 'Salió', clase: 'cp-mono', orden: function (p) { return p.fech_salida; }, render: function (p) { return Copeba.fecha(p.fech_salida); } },
            { titulo: 'Devolver', clase: 'cp-mono', orden: function (p) { return p.fech_devolver || ''; },
              render: function (p) { return p.fech_devolver ? $('<span>').toggleClass('cp-prioridad vencido', Number(p.atrasado) === 1).text(Copeba.fecha(p.fech_devolver)) : '—'; } },
            { titulo: 'Estado', render: function (p) {
                return p.fech_devuelto ? $('<div>').append(chip('Devuelto', 'abierto'), $('<small class="cp-suave cp-bloque">').text(p.pres_estado_vuelta || ''))
                                       : chip(Number(p.atrasado) === 1 ? 'Atrasado' : 'Prestado', Number(p.atrasado) === 1 ? 'cerrado' : 'pendiente');
            } },
            { titulo: '', clase: 'cp-der', render: function (p) {
                return p.fech_devuelto ? null : $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-devolver', p.pres_id).text('Recibir');
            } }
        ],
        vacio: 'No hay préstamos en esta vista.', total: 'Préstamos'
    });

    var columnasActivo = [
        { titulo: 'Código', clase: 'cp-mono', orden: function (a) { return a.act_codigo; }, render: function (a) { return a.act_codigo; } },
        { titulo: 'Activo', render: function (a) {
            return $('<div>').append($('<strong>').text(a.act_descrip),
                $('<small class="cp-suave cp-bloque">').text([a.catart_nom, [a.act_marca, a.act_modelo].filter(Boolean).join(' '), a.act_serie ? 'Serie ' + a.act_serie : '', a.act_equipo].filter(Boolean).join(' · ')));
        } },
        { titulo: 'Responsable', render: function (a) {
            return $('<div>').append($('<span>').text(a.responsable || '—'), $('<small class="cp-suave cp-bloque">').text([a.area_nom, a.sede_nom].filter(Boolean).join(' · ')));
        } },
        { titulo: 'Valor hoy', clase: 'cp-der', orden: function (a) { return Number(a.valor_actual || a.act_valor || 0); }, render: function (a) {
            if (!a.act_valor) { return $('<span class="cp-suave">').text('—'); }
            if (a.valor_actual === null) { return $('<span class="cp-mono">').text(qq(a.act_valor)); }
            return $('<div>').append($('<span class="cp-mono">').text(qq(a.valor_actual)),
                $('<small class="cp-bloque">').addClass(a.dep_total ? 'cp-rojo-txt' : 'cp-suave').text(a.dep_total ? 'Totalmente depreciado' : a.dep_pct + ' % depreciado'));
        } },
        { titulo: 'Estado', render: function (a) { var e = ESTADOS_ACT[a.act_estado] || [a.act_estado, 'neutro']; return chip(e[0], e[1]); } }
    ];

    listas.activos = Copeba.listado('#lista_activos', {
        id: 'bod_activos', titulo: 'Activos', descripcion: 'Equipos y mobiliario con número de inventario.', icono: ICO_CAJA,
        pestanas: [
            { texto: 'En uso', filtro: function (a) { return a.act_estado === 'en_uso'; } },
            { texto: 'En bodega', filtro: function (a) { return a.act_estado === 'bodega'; } },
            { texto: 'En reparación', filtro: function (a) { return a.act_estado === 'reparacion'; } },
            { texto: 'Todos vigentes', filtro: function (a) { return ['baja', 'donado'].indexOf(a.act_estado) === -1; } }
        ],
        placeholder: 'Buscar código, equipo, serie o responsable…',
        buscar: function (a) { return [a.act_codigo, a.act_descrip, a.act_serie, a.act_equipo, a.responsable, a.sede_nom, a.area_nom].join(' '); },
        columnas: columnasActivo.concat([{ titulo: '', clase: 'cp-der', render: function (a) {
            return $('<span class="cp-iconos-fila">').append(
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-editar-act', a.act_id).text('Editar'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-mant-act', a.act_id).text('Mantenimientos'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr('data-baja-act', a.act_id).text('Dar salida'));
        } }]),
        vacio: 'No hay activos en esta vista.', total: 'Activos',
        exportar: { archivo: 'activos', campos: [
            { titulo: 'Código', valor: function (a) { return a.act_codigo; } },
            { titulo: 'Descripción', valor: function (a) { return a.act_descrip; } },
            { titulo: 'Serie', valor: function (a) { return a.act_serie || ''; } },
            { titulo: 'Categoría', valor: function (a) { return a.catart_nom || ''; } },
            { titulo: 'Tipo', valor: function (a) { return a.act_tipo || ''; } },
            { titulo: 'Marca', valor: function (a) { return a.act_marca || ''; } },
            { titulo: 'Modelo', valor: function (a) { return a.act_modelo || ''; } },
            { titulo: 'Fecha de compra', valor: function (a) { return a.fech_compra || ''; } },
            { titulo: 'Costo', valor: function (a) { return a.act_valor || ''; } },
            { titulo: '% anual', valor: function (a) { return a.dep_anual === null ? '' : a.dep_anual; } },
            { titulo: '% depreciado', valor: function (a) { return a.dep_pct === null ? '' : a.dep_pct; } },
            { titulo: 'Valor hoy', valor: function (a) { return a.valor_actual === null ? '' : a.valor_actual; } },
            { titulo: 'Responsable', valor: function (a) { return a.responsable || ''; } },
            { titulo: 'Área', valor: function (a) { return a.area_nom || ''; } },
            { titulo: 'Sede', valor: function (a) { return a.sede_nom || ''; } },
            { titulo: 'Estado', valor: function (a) { return (ESTADOS_ACT[a.act_estado] || [a.act_estado])[0]; } }
        ] }
    });

    listas.bajas = Copeba.listado('#lista_bajas', {
        id: 'bod_bajas', titulo: 'Bajas y donaciones', descripcion: 'Activos que salieron del inventario, con su acta.', icono: ICO_CAJA,
        pestanas: [
            { texto: 'Todas', filtro: null },
            { texto: 'Donaciones', filtro: function (a) { return a.act_estado === 'donado'; } },
            { texto: 'Bajas', filtro: function (a) { return a.act_estado === 'baja'; } }
        ],
        placeholder: 'Buscar código, institución o acta…',
        buscar: function (a) { return [a.act_codigo, a.act_descrip, a.act_baja_destino, a.act_baja_acta, a.act_baja_motivo].join(' '); },
        columnas: [
            columnasActivo[0], columnasActivo[1],
            { titulo: 'Destino', render: function (a) { return $('<div>').append($('<span>').text(a.act_baja_destino || '—'), $('<small class="cp-suave cp-bloque">').text(a.act_baja_motivo || '')); } },
            { titulo: 'Acta', clase: 'cp-mono', render: function (a) {
                var $a = $('<span>').text(a.act_baja_acta || '—');
                if (Number(a.arch_acta)) { $a = $('<span>').append($a, ' ', $('<a target="_blank" rel="noopener" class="cp-btn cp-btn-borde cp-btn-chico">').attr('href', URL_BOD + 'acta&id=' + a.arch_acta).text('Ver')); }
                return $a;
            } },
            { titulo: 'Fecha', clase: 'cp-mono', orden: function (a) { return a.fech_baja; }, render: function (a) { return Copeba.fecha(a.fech_baja); } },
            columnasActivo[3]
        ],
        vacio: 'Sin bajas ni donaciones.', total: 'Registros'
    });

    /* Eventos */
    $('#pestanas').on('click', 'button', function () {
        var v = $(this).data('vista');
        $(this).addClass('activa').siblings().removeClass('activa');
        $('[data-panel]').prop('hidden', true).filter('[data-panel="' + v + '"]').prop('hidden', false);
        $('#panel_accion').prop('hidden', v === 'activos' || v === 'bajas');
        cargarVista(v);
    });
    $('#bodega').on('change', function () { elegirBodega(Number($(this).val())); });
    $('#tipos').on('click', 'button', function () { cambiarTipo($(this).data('tipo')); });
    $('#form_mov').on('submit', registrarMovimiento);
    $('#mov_art').on('change', function () {
        var x = existencias.filter(function (e) { return Number(e.art_id) === Number($('#mov_art').val()); })[0];
        $('#mov_minimo').val(x ? x.exi_minimo : 0);
        $('#mov_real').val(x ? x.exi_cantidad : 0);
    });
    $('#lista_existencias').on('click', '[data-entregar]', function () {
        cambiarTipo('salida');
        $('#mov_art').val($(this).attr('data-entregar')).trigger('change');
        $('#mov_cantidad').trigger('focus');
    });
    $('#lista_prestamos').on('click', '[data-devolver]', function () {
        var id = $(this).attr('data-devolver');
        Copeba.pedirTexto('¿Cómo volvió?', 'Ej. Completo y en buen estado', function (estado) {
            Copeba.enviar(URL_BOD + 'devolver', { pres_id: id, estado_vuelta: estado }, 'No se pudo registrar la devolución.')
                .done(function () { Copeba.exito('Devolución registrada.'); recargar('prestamos'); });
        });
    });

    $('#btn_articulo').on('click', function () { $('#form_articulo')[0].reset(); Copeba.dialogo('dlg_articulo'); });
    $('#form_articulo').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_BOD + 'articulo_nuevo', $(this).serialize(), 'No se pudo guardar el artículo.').done(function (r) {
            cat.articulos = r.articulos;
            pintarArticulos();
            $('#mov_art').val(r.art_id).trigger('change');
            Copeba.dialogo('dlg_articulo', false);
            Copeba.toast('Ya puedes registrar su ingreso.', { tipo: 'exito', titulo: 'Artículo guardado' });
        });
    });

    $('#btn_activo').on('click', function () { abrirActivo(null); });
    $('#lista_activos').on('click', '[data-editar-act]', function () { abrirActivo(Number($(this).attr('data-editar-act'))); });
    $('#lista_activos').on('click', '[data-mant-act]', function () { abrirMant(buscarActivo(Number($(this).attr('data-mant-act')))); });
    $('#form_activo').on('input change', '#act_cat, #act_valor, #act_dep, #act_fecha, #act_no_amort', calcularDep);
    $('#form_activo').on('change', '#act_tipo, #act_marca, #act_modelo', function () {
        var d = $('#act_descrip');
        if (!d.val() || d.data('auto')) { d.val([$('#act_tipo').val(), $('#act_marca').val(), $('#act_modelo').val()].filter(Boolean).join(' ')).data('auto', true); }
    });
    $('#act_descrip').on('input', function () { $(this).data('auto', false); });
    $('#form_mant').on('submit', function (e) {
        e.preventDefault();
        var $b = $(this).find('[type=submit]').prop('disabled', true).text('Guardando…');
        Copeba.enviar(URL_BOD + 'mantenimiento_guardar', $(this).serialize(), 'No se pudo registrar.')
            .done(function () { Copeba.toast('Mantenimiento registrado.', { tipo: 'exito', segundos: 3 }); abrirMant(buscarActivo(Number($('#mant_act_id').val()))); })
            .always(function () { $b.prop('disabled', false).text('Registrar'); });
    });
    $('#btn_depreciacion').on('click', abrirDep);
    $('#form_dep').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_BOD + 'depreciacion_guardar', $(this).serialize(), 'No se pudieron guardar los porcentajes.').done(function (r) {
            cat.categorias = r.categorias; Copeba.dialogo('dlg_dep', false); Copeba.toast('Porcentajes guardados.', { tipo: 'exito', segundos: 3 }); recargar('activos');
        });
    });
    $('#form_activo').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_BOD + 'activo_guardar', $(this).serialize(), 'No se pudo guardar el activo.').done(function () {
            Copeba.dialogo('dlg_activo', false); Copeba.exito('Activo guardado.'); recargar('activos');
        });
    });
    $('#lista_activos').on('click', '[data-baja-act]', function () {
        var a = buscarActivo(Number($(this).attr('data-baja-act')));
        $('#form_baja')[0].reset();
        $('#baja_act_id').val(a.act_id);
        $('#baja_activo').text(a.act_codigo + ' · ' + a.act_descrip);
        tipoBaja('donado');
        Copeba.dialogo('dlg_baja');
    });
    $('#form_baja').on('click', '[data-baja]', function () { tipoBaja($(this).data('baja')); });
    $('#form_baja').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_BOD + 'activo_baja', new FormData(this), 'No se pudo registrar la salida.').done(function () {
            Copeba.dialogo('dlg_baja', false); Copeba.exito('Salida registrada.'); recargar('activos');
        });
    });
    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });

    cargarInicio();
});

function cargarInicio() {
    $.post(URL_BOD + 'inicio').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.bodegas) { Copeba.error('No se pudieron cargar las bodegas.'); return; }
        cat = r;
        opciones('#bodega', r.bodegas, 'bod_id', function (b) { return b.bod_nom + (b.bod_nom.indexOf(b.sede_nom) === -1 ? ' · ' + b.sede_nom : ''); });
        opciones('#art_catart', r.categorias, 'catart_id', 'catart_nom', 'Elegir…');
        opciones('#mov_para', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape + ' (' + p.usu_usuario + ')'; }, '');
        opciones('#mov_resp', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape; }, '');
        opciones('#act_resp', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape; }, 'Sin responsable');
        opciones('#mov_area', r.areas, 'area_id', 'area_nom', '');
        opciones('#act_area', r.areas, 'area_id', 'area_nom', 'Elegir…');
        opciones('#act_sede', r.sedes, 'sede_id', 'sede_nom', 'Elegir…');
        select2('#mov_para'); select2('#mov_resp'); select2('#mov_area');
        pintarArticulos();
        cambiarTipo('entrada');
        if (!r.bodegas.length) {
            $('#sin_bodegas').prop('hidden', false);
            $('#bodega, #panel_accion').prop('hidden', true);
            $('#pestanas button[data-vista="activos"]').trigger('click');
            $('#pestanas button').not('[data-vista="activos"],[data-vista="bajas"]').prop('hidden', true);
            return;
        }
        var pedida = Number(Copeba.param('bod'));
        var inicial = r.bodegas.some(function (b) { return Number(b.bod_id) === pedida; }) ? pedida : Number(r.bodegas[0].bod_id);
        $('#bodega').val(inicial);
        elegirBodega(inicial);
    });
}

function pintarArticulos() {
    var $s = $('#mov_art').empty().append($('<option value="">').text('Elegir artículo…'));
    $.each(cat.categorias, function (_, c) {
        var $g = $('<optgroup>').attr('label', c.catart_nom);
        $.each(cat.articulos, function (_, a) { if (Number(a.catart_id) === Number(c.catart_id)) { $g.append($('<option>').val(a.art_id).text(nombreArt(a))); } });
        if ($g.children().length) { $s.append($g); }
    });
    if (!$s.data('select2')) { select2('#mov_art'); }
}

function elegirBodega(id) {
    bodActual = cat.bodegas.filter(function (b) { return Number(b.bod_id) === id; })[0] || null;
    if (!bodActual) { return; }
    opciones('#mov_destino', cat.todas.filter(function (b) { return Number(b.bod_id) !== id; }), 'bod_id', function (b) { return b.bod_nom + ' · ' + b.sede_nom; }, 'Elegir…');
    cargarBodega();
    var v = $('#pestanas button.activa').data('vista');
    if (v !== 'existencias') { cargarVista(v); }
}

function cargarBodega() {
    listas.existencias.cargando();
    $.post(URL_BOD + 'bodega', { bod_id: bodActual.bod_id }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.indicadores) { return; }
        existencias = r.existencias;
        listas.existencias.datos(r.existencias);
        var k = r.indicadores;
        var $k = $('#kpis').empty();
        $.each([
            ['Artículos con existencia', k.con_existencia, 'azul'], ['Stock bajo', k.bajos, 'ambar'],
            ['Préstamos sin devolver', k.prestamos, 'gris'], ['Activos asignados en la sede', k.asignados, 'azul'],
            ['Bajas y donaciones', k.bajas, 'gris']
        ], function (_, x) {
            $k.append($('<article class="cp-tarjeta cp-kpi">').append(
                $('<div class="cp-kpi-cab">').append($('<span>').text(x[0])),
                $('<div class="cp-kpi-pie">').append($('<span class="cp-kpi-num">').text(x[1]))));
        });
    });
}

function cargarVista(v) {
    if (v === 'movimientos' && bodActual) {
        listas.movimientos.cargando();
        $.post(URL_BOD + 'movimientos', { bod_id: bodActual.bod_id }).done(function (r) { listas.movimientos.datos(Copeba.leer(r) || []); });
    } else if (v === 'prestamos' && bodActual) {
        listas.prestamos.cargando();
        $.post(URL_BOD + 'prestamos', { bod_id: bodActual.bod_id }).done(function (r) { listas.prestamos.datos(Copeba.leer(r) || []); });
    } else if (v === 'activos' || v === 'bajas') {
        listas.activos.cargando(); listas.bajas.cargando();
        $.post(URL_BOD + 'activos').done(function (r) {
            cat.activos = Copeba.leer(r) || [];
            listas.activos.datos(cat.activos.filter(function (a) { return ['baja', 'donado'].indexOf(a.act_estado) === -1; }));
            listas.bajas.datos(cat.activos.filter(function (a) { return ['baja', 'donado'].indexOf(a.act_estado) !== -1; }));
        });
    }
}

function recargar(v) {
    if (v !== 'activos') { cargarBodega(); }
    cargarVista(v || $('#pestanas button.activa').data('vista'));
}

function cambiarTipo(t) {
    tipoMov = t;
    $('#tipos button').removeClass('activa').filter('[data-tipo="' + t + '"]').addClass('activa');
    $('#ayuda_tipo').text(AYUDA[t]);
    $('#form_mov [data-para]').each(function () { $(this).prop('hidden', $(this).data('para').split(' ').indexOf(t) === -1); });
    $('#mov_motivo_lbl').text(t === 'entrada' ? 'De dónde viene' : (t === 'ajuste' ? 'Motivo del ajuste' : 'Nota (opcional)'));
    $('#mov_enviar').text({ entrada: 'Registrar ingreso', salida: 'Registrar entrega', traslado: 'Enviar a la otra bodega',
                            prestar: 'Registrar préstamo', ajuste: 'Guardar conteo', minimo: 'Guardar mínimo' }[t]);
    $('#mov_art').trigger('change');
}

function registrarMovimiento(e) {
    e.preventDefault();
    if (!bodActual) { return; }
    var datos = $('#form_mov').serializeArray().filter(function (d) {
        var $c = $('#form_mov [name="' + d.name + '"]').closest('[data-para]');
        return !$c.length || !$c.prop('hidden');
    });
    datos.push({ name: 'bod_id', value: bodActual.bod_id });
    var $b = $('#mov_enviar').prop('disabled', true);
    Copeba.enviar(URL_BOD + tipoMov, $.param(datos), 'No se pudo registrar.')
        .done(function () {
            Copeba.toast($('#mov_art option:selected').text(), { tipo: 'exito', titulo: $('#mov_enviar').text() + ': listo' });
            $('#mov_cantidad').val(1); $('#mov_motivo, #mov_campania, #mov_evento').val('');
            recargar(tipoMov === 'prestar' ? 'prestamos' : 'existencias');
        })
        .always(function () { $b.prop('disabled', false); });
}

function buscarActivo(id) { return (cat.activos || []).filter(function (a) { return Number(a.act_id) === id; })[0]; }

function abrirActivo(id) {
    var f = $('#form_activo')[0];
    f.reset();
    $('#act_id').val('');
    var a = id ? buscarActivo(id) : null;
    $('#dlg_activo_t').text(a ? 'Editar activo ' + a.act_codigo : 'Nuevo activo');
    $('#act_codigo').prop('disabled', !!a);
    if (a) {
        $('#act_id').val(a.act_id); $('#act_descrip').val(a.act_descrip).data('auto', false); $('#act_codigo').val(a.act_codigo);
        $('#act_cat').val(a.catart_id || ''); $('#act_tipo').val(a.act_tipo || ''); $('#act_marca').val(a.act_marca || ''); $('#act_modelo').val(a.act_modelo || '');
        $('#act_dep').val(a.act_depreciacion === null ? '' : a.act_depreciacion); $('#act_no_amort').prop('checked', Number(a.act_amortizable) === 0);
        $('#act_serie').val(a.act_serie || ''); $('#act_valor').val(a.act_valor || ''); $('#act_resp').val(a.usu_resp || '');
        $('#act_estado').val(a.act_estado); $('#act_sede').val(a.sede_id || ''); $('#act_area').val(a.area_id || '');
        $('#act_equipo').val(a.act_equipo || ''); $('#act_rustdesk').val(a.act_rustdesk_id || '');
        $('#act_fecha').val(a.fech_compra || '').trigger('cp-fecha');
    } else if (bodActual) {
        $('#act_sede').val(bodActual.sede_id);
        $('#act_fecha').val('').trigger('cp-fecha');
    }
    if (!$('#act_cat option').length) {
        var $c = $('#act_cat').append($('<option value="">').text('Elegir…'));
        $.each(cat.categorias, function (_, c) { $c.append($('<option>').val(c.catart_id).text(c.catart_nom)); });
        if (a) { $('#act_cat').val(a.catart_id || ''); }
    }
    calcularDep();
    Copeba.dialogo('dlg_activo');
}

function tipoBaja(t) {
    $('#baja_tipo').val(t);
    $('#form_baja [data-baja]').removeClass('activa').filter('[data-baja="' + t + '"]').addClass('activa');
    $('#campo_destino').prop('hidden', t !== 'donado');
}

function qq(n) { return 'Q' + Number(n || 0).toLocaleString('es-GT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

/* Vista previa de la depreciación mientras se llena el formulario (misma regla que el servidor) */
function calcularDep() {
    var c = (cat.categorias || []).filter(function (x) { return String(x.catart_id) === String($('#act_cat').val()); })[0];
    var propio = $('#act_dep').val(), costo = Number(String($('#act_valor').val()).replace(/[Q,\s]/g, '')), fecha = $('#act_fecha').val();
    var anual = propio !== '' ? Number(propio) : (c && c.catart_depreciacion !== null ? Number(c.catart_depreciacion) : null);
    var $b = $('#act_dep_caja').removeClass('alerta');
    $('#act_dep').attr('placeholder', c && c.catart_depreciacion !== null ? c.catart_depreciacion + ' % (categoría)' : 'Sin %');
    if ($('#act_no_amort').is(':checked')) { $b.text('No se deprecia: conserva su costo.'); return; }
    if (anual === null || isNaN(anual)) { $b.text('Elige la categoría o escribe el % anual para calcular la depreciación.'); return; }
    var vida = anual > 0 ? (100 / anual) : 0;
    var t = anual + ' % anual · vida útil ' + (vida ? vida.toFixed(1).replace('.0', '') + ' años' : '—');
    if (costo > 0 && fecha) {
        var anios = Math.max(0, (Date.now() - new Date(fecha + 'T00:00:00').getTime()) / (365.25 * 86400000));
        var pct = Math.min(100, Math.round(anios * anual * 10) / 10);
        t += ' · depreciado ' + pct + ' % · valor hoy ' + qq(costo * (1 - pct / 100));
        if (pct >= 100) { t += ' · totalmente depreciado'; $b.addClass('alerta'); }
    } else { t += ' · escribe costo y fecha de compra para ver el valor de hoy'; }
    $b.text(t);
}

function abrirMant(a) {
    if (!a) { return; }
    $('#form_mant')[0].reset();
    $('#mant_act_id').val(a.act_id);
    $('#mant_activo').text(a.act_codigo + ' · ' + a.act_descrip);
    var hoy = new Date();
    $('#mant_fecha').val(hoy.getFullYear() + '-' + ('0' + (hoy.getMonth() + 1)).slice(-2) + '-' + ('0' + hoy.getDate()).slice(-2)).trigger('cp-fecha');
    var $l = $('#mant_lista').empty().append($('<li class="cp-suave">').text('Cargando…'));
    if (!document.getElementById('dlg_mant').open) { Copeba.dialogo('dlg_mant'); }
    $.post(URL_BOD + 'mantenimientos', { act_id: a.act_id }).done(function (r) {
        r = Copeba.leer(r); $l.empty();
        if (!r || !r.mantenimientos || !r.mantenimientos.length) { $l.append($('<li class="cp-suave">').text('Sin mantenimientos registrados.')); return; }
        var total = 0;
        $.each(r.mantenimientos, function (_, m) {
            total += Number(m.mant_costo || 0);
            $l.append($('<li>').append($('<strong>').text(Copeba.fecha(m.mant_fecha) + ' · ' + ({ preventivo: 'Preventivo', correctivo: 'Correctivo', mejora: 'Mejora' }[m.mant_tipo] || m.mant_tipo) + (m.mant_costo ? ' · ' + qq(m.mant_costo) : '')),
                $('<span class="cp-bloque">').text(m.mant_descrip), $('<small>').text([m.mant_proveedor, 'registró ' + m.registro].filter(Boolean).join(' · '))));
        });
        if (total) { $l.prepend($('<li class="cp-suave">').text('Total gastado en mantenimiento: ' + qq(total))); }
    });
}

function abrirDep() {
    var $t = $('#dep_tabla').empty();
    $.each(cat.categorias, function (_, c) {
        $t.append($('<label class="cp-dep-fila">').append($('<span>').text(c.catart_nom),
            $('<input type="text" class="cp-control" inputmode="decimal" placeholder="—">').attr({ name: 'pct[' + c.catart_id + ']', 'aria-label': '% de ' + c.catart_nom }).val(c.catart_depreciacion === null ? '' : c.catart_depreciacion),
            $('<span class="cp-suave">').text('%')));
    });
    Copeba.dialogo('dlg_dep');
}
