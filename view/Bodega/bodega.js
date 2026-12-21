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
var CONDICIONES = { nuevo: 'Nuevo', bueno: 'Bueno', regular: 'Regular', malo: 'Malo', danado: 'Dañado' };
var CAUSAS = { danado: 'Se dañó', perdido: 'Se perdió', robado: 'Robo', obsoleto: 'Obsoleto', vendido: 'Se vendió', otro: 'Otra causa' };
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
        buscar: function (m) { return [m.art_nom, m.para, m.para_area, m.mov_campania, m.mov_motivo, m.registro, m.bodega_otra, m.mov_proveedor, m.mov_factura, m.cta_nom].join(' '); },
        columnas: [
            { titulo: 'Fecha', clase: 'cp-mono', orden: function (m) { return m.fech_crea; }, render: function (m) { return Copeba.fecha(m.fech_crea) + ' ' + Copeba.hora(m.fech_crea); } },
            { titulo: 'Tipo', render: function (m) { return TIPOS_MOV[m.mov_tipo] || m.mov_tipo; } },
            { titulo: 'Artículo', render: function (m) { return m.art_nom; } },
            { titulo: 'Cantidad', clase: 'cp-mono', orden: function (m) { return Number(m.mov_cantidad); },
              render: function (m) { var n = Number(m.mov_cantidad); return $('<span>').css('color', n < 0 ? 'var(--cp-rojo)' : 'var(--cp-verde-oscuro)').text((n > 0 ? '+' : '') + n); } },
            { titulo: 'Detalle', render: function (m) {
                var d = [m.para, m.para_area, m.mov_campania ? 'Campaña: ' + m.mov_campania : '', m.bodega_otra, m.tick_id ? 'Ticket ' + Copeba.folio(m.tick_id) : '', m.mov_motivo || (m.sol_id ? 'Compra SC-' + m.sol_id : ''),
                    m.mov_proveedor, m.mov_factura ? 'Factura ' + m.mov_factura : '', m.mov_fech_compra ? 'Comprado ' + Copeba.fecha(m.mov_fech_compra) : '', m.mov_costo !== null ? qq(m.mov_costo) + ' c/u' : ''].filter(Boolean);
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
            { titulo: 'Proveedor', valor: function (m) { return m.mov_proveedor || ''; } },
            { titulo: 'Factura', valor: function (m) { return m.mov_factura || ''; } },
            { titulo: 'Fecha de compra', valor: function (m) { return m.mov_fech_compra || ''; } },
            { titulo: 'Costo por unidad', valor: function (m) { return m.mov_costo || ''; } },
            { titulo: 'Cuenta contable', valor: function (m) { return m.cta_nom || ''; } },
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
                $('<small class="cp-suave cp-bloque">').text([a.catart_nom, [a.act_marca, a.act_modelo].filter(Boolean).join(' '), a.act_serie ? 'Serie ' + a.act_serie : '', datosDe(a).placa ? 'Placa ' + datosDe(a).placa : '', a.act_equipo].filter(Boolean).join(' · ')));
        } },
        { titulo: 'Responsable', render: function (a) {
            return $('<div>').append($('<span>').text(a.responsable || '—'), $('<small class="cp-suave cp-bloque">').text([a.area_nom, a.bod_nom ? 'Bodega ' + a.bod_nom : '', a.sede_nom].filter(Boolean).join(' · ')));
        } },
        { titulo: 'Valor hoy', clase: 'cp-der', orden: function (a) { return Number(a.valor_actual || a.act_valor || 0); }, render: function (a) {
            if (!a.act_valor) { return $('<span class="cp-suave">').text('—'); }
            if (a.valor_actual === null) { return $('<span class="cp-mono">').text(qq(a.act_valor)); }
            return $('<div>').append($('<span class="cp-mono">').text(qq(a.valor_actual)),
                $('<small class="cp-bloque">').addClass(a.dep_total ? 'cp-rojo-txt' : 'cp-suave').text(a.dep_total ? 'Totalmente depreciado' : a.dep_pct + ' % depreciado'));
        } },
        { titulo: 'Estado', render: function (a) {
            var e = ESTADOS_ACT[a.act_estado] || [a.act_estado, 'neutro'], mal = a.act_condicion === 'danado' || a.act_condicion === 'malo';
            return $('<div>').append(chip(e[0], e[1]), $('<small class="cp-bloque">').addClass(mal ? 'cp-rojo-txt' : 'cp-suave').text(CONDICIONES[a.act_condicion] || ''));
        } }
    ];

    listas.activos = Copeba.listado('#lista_activos', {
        id: 'bod_activos', titulo: 'Activos', descripcion: 'Equipos y mobiliario con número de inventario.', icono: ICO_CAJA,
        pestanas: [
            { texto: 'Activos', filtro: function (a) { return a.act_estado === 'en_uso'; } },
            { texto: 'En bodega', filtro: function (a) { return a.act_estado === 'bodega'; } },
            { texto: 'En reparación', filtro: function (a) { return a.act_estado === 'reparacion'; } },
            { texto: 'Malos o dañados', filtro: function (a) { return ['malo', 'danado'].indexOf(a.act_condicion) !== -1 && ['baja', 'donado'].indexOf(a.act_estado) === -1; } },
            { texto: 'Todos vigentes', filtro: function (a) { return ['baja', 'donado'].indexOf(a.act_estado) === -1; } }
        ],
        placeholder: 'Buscar código, equipo, serie o responsable…',
        buscar: function (a) { return [a.act_codigo, a.act_descrip, a.act_serie, a.act_equipo, a.responsable, a.sede_nom, a.area_nom, a.bod_nom, datosDe(a).placa].join(' '); },
        columnas: columnasActivo.concat([{ titulo: '', clase: 'cp-der', render: function (a) {
            return $('<span class="cp-iconos-fila">').append(
                a.act_estado === 'bodega' ? $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-entregar-act', a.act_id).text('Entregar') : null,
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-editar-act', a.act_id).text('Editar'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-mant-act', a.act_id).text('Mantenimientos'),
                $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro">').attr('data-baja-act', a.act_id).text('Dar de baja'));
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
            { titulo: 'Bodega', valor: function (a) { return a.bod_nom || ''; } },
            { titulo: 'Estado', valor: function (a) { return (ESTADOS_ACT[a.act_estado] || [a.act_estado])[0]; } },
            { titulo: 'Condición', valor: function (a) { return CONDICIONES[a.act_condicion] || ''; } },
            { titulo: 'Proveedor', valor: function (a) { return a.act_proveedor || ''; } },
            { titulo: 'Factura', valor: function (a) { return a.act_factura || ''; } },
            { titulo: 'Otros datos', valor: function (a) { return $.map(datosDe(a), function (v, k) { return k + ': ' + v; }).join(' · '); } }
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
            { titulo: 'Destino o causa', render: function (a) { return $('<div>').append($('<span>').text(a.act_baja_destino || CAUSAS[a.act_baja_causa] || '—'), $('<small class="cp-suave cp-bloque">').text([a.act_baja_motivo, a.act_baja_valor !== null ? 'Valía ' + qq(a.act_baja_valor) : ''].filter(Boolean).join(' · '))); } },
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

    /* Artículo nuevo + su primer ingreso, en un solo paso */
    $('[data-nuevo-articulo]').on('click', function () { if (bodActual) { abrirArticulo(); } });
    pasosArt = asistente('#form_articulo', validarArticulo, function () {
        if (!bodActual) { return; }
        var $b = $('#form_articulo [type=submit]').prop('disabled', true);
        Copeba.enviar(URL_BOD + 'articulo_nuevo', $('#form_articulo').serialize() + '&bod_id=' + bodActual.bod_id, 'No se pudo guardar el artículo.').done(function (r) {
            cat.articulos = r.articulos;
            pintarArticulos();
            Copeba.dialogo('dlg_articulo', false);
            Copeba.toast($('#art_destino_tipo').val() === 'uso' ? 'Se registró como uso inmediato. Lo ves en Movimientos.'
                : (Number($('#art_destino').val()) === Number(bodActual.bod_id) ? 'Ya aparece en Existencias.' : 'Quedó en ' + $('#art_destino option:selected').text() + '.'), { tipo: 'exito', titulo: 'Artículo agregado', segundos: 4 });
            $('#pestanas button[data-vista="existencias"]').trigger('click');
            recargar('existencias');
        }).always(function () { $b.prop('disabled', false); });
    });
    tiposYNombre('art', TIPOS_ARTICULO, '#art_nom');
    $('#form_articulo').on('input change', '#art_precio, #art_cantidad', totalArticulo);

    $('#btn_activo').on('click', function () {
        var $t = $('#pestanas button[data-vista="activos"]');
        if (!$t.hasClass('activa')) { $t.trigger('click'); }   /* así, al guardar, se ve en su lista */
        abrirActivo(null);
    });
    $('#lista_activos').on('click', '[data-editar-act]', function () { abrirActivo(Number($(this).attr('data-editar-act'))); });
    $('#lista_activos').on('click', '[data-entregar-act]', function () {
        abrirActivo(Number($(this).attr('data-entregar-act')));
        $('#act_estado').val('en_uso'); lugarActivo(); pasosAct.ir(2);
        Copeba.toast('Elige el área y a nombre de quién queda, y guarda en el paso 3.', { segundos: 5 });
    });
    $('#act_estado, #act_condicion').on('change', lugarActivo);
    $('#act_cat').on('change', function () { camposActivo({}); cuentaSugerida('act', 'cta_activo', ['activo_fijo']); });
    $('#art_cat, #art_destino_tipo').on('change', destinoArticulo);
    $('#art_cta').on('change', notaCuenta);
    $('#lista_activos').on('click', '[data-mant-act]', function () { abrirMant(buscarActivo(Number($(this).attr('data-mant-act')))); });
    $('#form_activo').on('input change', '#act_cat, #act_valor, #act_dep, #act_fecha, #act_no_amort', calcularDep);
    pasosAct = asistente('#form_activo', validarPaso, function () {
        var $b = $('#form_activo [type=submit]').prop('disabled', true);
        Copeba.enviar(URL_BOD + 'activo_guardar', $('#form_activo').serialize(), 'No se pudo guardar el activo.').done(function () {
            Copeba.dialogo('dlg_activo', false); Copeba.exito('Activo guardado.'); recargar('activos');
        }).always(function () { $b.prop('disabled', false); });
    });
    tiposYNombre('act', TIPOS_POR_CATEGORIA, '#act_descrip');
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
    $('#lista_activos').on('click', '[data-baja-act]', function () {
        var a = buscarActivo(Number($(this).attr('data-baja-act')));
        $('#form_baja')[0].reset();
        $('#baja_act_id').val(a.act_id);
        $('#baja_activo').text(a.act_codigo + ' · ' + a.act_descrip);
        tipoBaja('baja');
        var vale = a.valor_actual !== null ? a.valor_actual : a.act_valor;
        $('#baja_valor').prop('hidden', vale === null).toggleClass('alerta', Number(vale) > 0)
            .text(Number(vale) > 0 ? 'Todavía vale ' + qq(vale) + ' en libros. Se puede sacar igual: ese valor queda anotado para que Contabilidad registre la pérdida.' : 'Ya está totalmente depreciado.');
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

    /* Los formularios usan las listas de 'inicio': se abren hasta que hayan llegado */
    $('[data-nuevo-articulo], #btn_activo, #btn_depreciacion').prop('disabled', true).attr('title', 'Cargando…');
    cargarInicio();
});

function cargarInicio() {
    $.post(URL_BOD + 'inicio').done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.bodegas) { Copeba.error('No se pudieron cargar las bodegas.'); return; }
        cat = r;
        opciones('#bodega', r.bodegas, 'bod_id', function (b) { return b.bod_nom + (b.bod_nom.indexOf(b.sede_nom) === -1 ? ' · ' + b.sede_nom : ''); });
        opciones('#art_cat', r.categorias.filter(function (c) { return c.para_articulo; }), 'catart_id', 'catart_nom', 'Elegir…');
        categoriasActivo(null);
        opciones('#mov_para', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape + ' (' + p.usu_usuario + ')'; }, '');
        opciones('#mov_resp', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape; }, '');
        opciones('#act_resp', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape; }, 'Sin responsable');
        opciones('#mov_area', r.areas, 'area_id', 'area_nom', '');
        opciones('#art_area', r.areas, 'area_id', 'area_nom', 'Cualquiera');
        $('#art_destino, #act_bodega').each(function () {
            opciones(this, r.todas, 'bod_id', function (b) { return b.bod_nom + (b.bod_nom.indexOf(b.sede_nom) === -1 ? ' · ' + b.sede_nom : ''); }, 'Elegir…');
        });
        opciones('#act_area', r.areas, 'area_id', 'area_nom', 'Elegir…');
        opciones('#act_sede', r.sedes, 'sede_id', 'sede_nom', 'Elegir…');
        select2('#mov_para'); select2('#mov_resp'); select2('#mov_area');
        $('[data-nuevo-articulo], #btn_activo, #btn_depreciacion').prop('disabled', false).removeAttr('title');
        pintarArticulos();
        cambiarTipo('entrada');
        if (!r.bodegas.length) {
            $('#sin_bodegas').prop('hidden', false);
            $('#bodega, #panel_accion, #btn_articulo_sup').prop('hidden', true);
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
    categoriasActivo(a ? a.catart_id : null);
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
        $('#act_bodega').val(a.bod_id || ''); $('#act_condicion').val(a.act_condicion); $('#act_proveedor').val(a.act_proveedor || ''); $('#act_factura').val(a.act_factura || '');
    } else if (bodActual) {
        $('#act_sede').val(bodActual.sede_id); $('#act_bodega').val(bodActual.bod_id);
        $('#act_fecha').val('').trigger('cp-fecha');
    }
    pintarTipos('act', TIPOS_POR_CATEGORIA, a ? a.act_tipo || '' : '');
    camposActivo(a ? datosDe(a) : {});
    cuentaSugerida('act', 'cta_activo', ['activo_fijo'], a ? a.cta_id : null);
    lugarActivo();
    calcularDep();
    pasosAct.ir(1);
    Copeba.dialogo('dlg_activo');
}

function tipoBaja(t) {
    $('#baja_tipo').val(t);
    $('#form_baja [data-baja]').removeClass('activa').filter('[data-baja="' + t + '"]').addClass('activa');
    $('#campo_destino').prop('hidden', t !== 'donado');
    $('#campo_causa').prop('hidden', t !== 'baja');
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
    $.each(cat.categorias.filter(function (c) { return c.para_activo || c.catart_depreciacion !== null; }), function (_, c) {
        $t.append($('<label class="cp-dep-fila">').append($('<span>').text(c.catart_nom),
            $('<input type="text" class="cp-control" inputmode="decimal" placeholder="—">').attr({ name: 'pct[' + c.catart_id + ']', 'aria-label': '% de ' + c.catart_nom }).val(c.catart_depreciacion === null ? '' : c.catart_depreciacion),
            $('<span class="cp-suave">').text('%')));
    });
    Copeba.dialogo('dlg_dep');
}

/* ---------- Formularios de artículo y activo en 3 pasos ---------- */
var pasosAct, pasosArt;
var TIPOS_ARTICULO = {
    'Papelería y útiles': ['Resma de papel', 'Lapicero', 'Lápiz', 'Marcador', 'Resaltador', 'Fólder', 'Archivador', 'Sobre', 'Cuaderno', 'Engrapadora', 'Grapas', 'Clips', 'Cinta adhesiva', 'Tijeras', 'Sello', 'Calculadora'],
    'Suministros de impresión': ['Tóner', 'Cartucho de tinta', 'Botella de tinta', 'Tambor (drum)', 'Cinta para impresora', 'Rollo térmico', 'Etiquetas'],
    'Accesorios de cómputo': ['Mouse', 'Teclado', 'Mouse pad', 'Memoria USB', 'Cable de red', 'Cable HDMI', 'Cable de poder', 'Adaptador', 'Cargador', 'Cámara web', 'Diadema', 'Batería', 'Regleta'],
    'Limpieza e higiene': ['Papel higiénico', 'Toallas de papel', 'Jabón líquido', 'Desinfectante', 'Cloro', 'Alcohol en gel', 'Escoba', 'Trapeador', 'Bolsas para basura', 'Guantes'],
    'Mantenimiento y ferretería': ['Foco', 'Pintura', 'Tornillos', 'Candado', 'Pilas', 'Cinta de aislar', 'Tomacorriente', 'Extensión eléctrica', 'Brocha'],
    'Utilería': ['Mantel', 'Silla plegable', 'Mesa plegable', 'Toldo'],
    'Uniformes': ['Camisa', 'Blusa', 'Playera', 'Pantalón', 'Chumpa', 'Chaleco', 'Gorra', 'Gafete'],
    'Promocionales': ['Lapicero promocional', 'Playera', 'Gorra', 'Taza', 'Llavero', 'Bolsa', 'Calendario', 'Agenda'],
    'Material publicitario': ['Volante', 'Afiche', 'Manta', 'Banner', 'Roll up', 'Valla', 'Carpa', 'Calcomanía']
};
var TIPOS_POR_CATEGORIA = {
    'Material publicitario': ['Banner con estructura', 'Roll up', 'Rótulo', 'Valla', 'Manta', 'Stand', 'Bandera publicitaria'],
    'Equipo de cómputo': ['Laptop', 'Computadora de escritorio', 'Todo en uno', 'Monitor', 'Servidor', 'Impresora', 'Multifuncional', 'Escáner', 'UPS', 'Router', 'Switch', 'Access point', 'Proyector', 'Tablet', 'Disco duro externo'],
    'Mobiliario': ['Escritorio', 'Silla', 'Archivo', 'Mesa', 'Estantería', 'Caja fuerte', 'Mostrador'],
    'Vehículos': ['Automóvil', 'Pick-up', 'Motocicleta'],
    'Utilería': ['Toldo', 'Bocina', 'Mesa plegable', 'Silla plegable', 'Planta eléctrica', 'Pantalla'],
    'Mantenimiento y ferretería': ['Herramienta eléctrica', 'Escalera', 'Hidrolavadora'],
    'Otros': ['Aire acondicionado', 'Teléfono', 'Cámara de seguridad', 'Reloj marcador', 'Contadora de billetes', 'Guillotina', 'Encuadernadora', 'Trituradora de papel', 'Aspiradora', 'Pulidora de pisos']
};
/* Solo categorías de activos; al editar uno antiguo se conserva la que ya tenía */
function categoriasActivo(actual) {
    opciones('#act_cat', cat.categorias.filter(function (c) { return c.para_activo || Number(c.catart_id) === Number(actual); }), 'catart_id', 'catart_nom', 'Elegir…');
}
/* 'pre' es el prefijo de los campos: act (activo) o art (artículo) */
function pintarTipos(pre, mapa, actual) {
    var hayCat = !!$('#' + pre + '_cat').val(), lista = mapa[$('#' + pre + '_cat option:selected').text()] || [];
    var conocido = !!actual && lista.indexOf(actual) !== -1;
    var escribir = (!!actual && !conocido) || (hayCat && !lista.length);   /* tipo propio, o categoría sin lista */
    var $s = $('#' + pre + '_tipo_sel').empty().append($('<option value="">').text(hayCat ? 'Elige el tipo' : 'Primero elige la categoría'));
    $.each(lista, function (_, t) { $s.append($('<option>').val(t).text(t)); });
    $s.append($('<option value="__otro">').text('No está en la lista: escribirlo'));
    $s.val(conocido ? actual : (escribir ? '__otro' : '')).prop('disabled', !hayCat && !actual);
    $('#' + pre + '_tipo').val(actual || '').prop('hidden', !escribir);
}
/* Tipo según la categoría, y nombre que se arma solo mientras no se escriba a mano */
function tiposYNombre(pre, mapa, nombre) {
    var $tipo = $('#' + pre + '_tipo'), $partes = $('#' + pre + '_tipo, #' + pre + '_marca, #' + pre + '_modelo');
    $('#' + pre + '_cat').on('change', function () { pintarTipos(pre, mapa, ''); $tipo.trigger('change'); });
    $('#' + pre + '_tipo_sel').on('change', function () {
        var v = $(this).val(), otro = v === '__otro';
        $tipo.prop('hidden', !otro).val(otro ? '' : v).trigger('change');
        if (otro) { $tipo.trigger('focus'); }
    });
    $partes.on('change', function () {
        var $n = $(nombre);
        if (!$n.val() || $n.data('auto')) { $n.val($partes.map(function () { return $.trim(this.value) || null; }).get().join(' ')).data('auto', true); }
    });
    $(nombre).on('input', function () { $(this).data('auto', false); });
}
/* Formulario por pasos: barra, Anterior/Siguiente y guardar solo al final */
function asistente(form, validar, guardar) {
    var $f = $(form), total = $f.find('.cp-paso-form').length, paso = 1;
    function ir(n) {
        paso = Math.max(1, Math.min(total, n));
        $f.find('.cp-paso-form').each(function () { $(this).prop('hidden', Number($(this).attr('data-paso')) !== paso); });
        $f.find('[data-ir]').each(function () {
            var i = Number($(this).attr('data-ir'));
            $(this).toggleClass('activo', i === paso).toggleClass('hecho', i < paso);
        });
        $f.find('[data-ant]').prop('hidden', paso === 1);
        $f.find('[data-sig]').prop('hidden', paso === total);
        $f.find('[type=submit]').prop('hidden', paso !== total);
        setTimeout(function () { $f.find('.cp-paso-form[data-paso="' + paso + '"]').find('select:visible, input:visible').filter(':not([disabled])').first().trigger('focus'); }, 30);
    }
    /* Va al paso n; si falta algo antes, se queda en el paso que falta */
    function avanzar(n) {
        for (var i = 1; i < n; i++) { if (!validar(i)) { if (i !== paso) { ir(i); } return false; } }
        if (n <= total) { ir(n); }
        return true;
    }
    $f.on('click', '[data-ant]', function () { ir(paso - 1); });
    $f.on('click', '[data-sig]', function () { avanzar(paso + 1); });
    $f.on('click', '[data-ir]', function () { avanzar(Number($(this).attr('data-ir'))); });
    $f.on('submit', function (e) {
        e.preventDefault();
        if (paso < total) { avanzar(paso + 1); } else if (avanzar(total + 1)) { guardar(); }
    });
    return { ir: ir };
}
function abrirArticulo() {
    $('#form_articulo')[0].reset();
    $('#art_nom').data('auto', false);
    $('#art_destino').val(bodActual.bod_id);
    $('#art_fecha').val('').trigger('cp-fecha');
    pintarTipos('art', TIPOS_ARTICULO, '');
    destinoArticulo();
    totalArticulo();
    pasosArt.ir(1);
    Copeba.dialogo('dlg_articulo');
}
function validarArticulo(n) {
    function falta(texto, campo) { Copeba.aviso(texto); $(campo).trigger('focus'); return false; }
    if (n === 1 && !$('#art_cat').val()) { return falta('Elige la categoría.', '#art_cat'); }
    if (n === 1 && !$.trim($('#art_nom').val())) { return falta('Escribe el nombre (o elige tipo, marca y modelo).', '#art_nom'); }
    if (n === 2 && $('#art_destino_tipo').val() === 'bodega' && !$('#art_destino').val()) { return falta('Elige la bodega donde queda.', '#art_destino'); }
    if (n === 2 && !(Number($('#art_cantidad').val()) >= 1)) { return falta('Escribe la cantidad.', '#art_cantidad'); }
    if (n === 2 && $('#art_destino_tipo').val() === 'uso' && !$('#art_area').val()) { return falta('Elige el área que lo va a usar.', '#art_area'); }
    return true;
}
/* ---------- Datos propios de la categoría, lugar y cuenta contable ---------- */
function datosDe(a) {
    if (typeof a.act_datos === 'string') { try { a.act_datos = JSON.parse(a.act_datos); } catch (e) { a.act_datos = null; } }
    return a.act_datos || {};
}
function categoriaDe(sel) { return (cat.categorias || []).filter(function (c) { return String(c.catart_id) === String($(sel).val()); })[0] || null; }
/* Los campos los define el servidor (Bodega::DATOS_ACTIVO): placa y papeles en vehículos, RAM en cómputo... */
function camposActivo(valores) {
    var c = categoriaDe('#act_cat'), $d = $('#act_datos').empty();
    $.each(c ? c.campos : {}, function (clave, campo) {
        var id = 'act_d_' + clave, $c;
        if ($.isArray(campo[1])) {
            $c = $('<select class="cp-control">').append($('<option value="">').text('Elegir…'));
            $.each(campo[1], function (_, o) { $c.append($('<option>').val(o).text(o)); });
        } else { $c = $('<input type="text" class="cp-control" maxlength="120">').attr('placeholder', campo[1]); }
        $d.append($('<div class="cp-campo">').append($('<label>').attr('for', id).text(campo[0]), $c.attr({ id: id, name: 'datos[' + clave + ']' }).val(valores[clave] || '')));
    });
    var auto = !!c && c.catart_nom === 'Vehículos';
    $('#act_marca').attr('placeholder', auto ? 'Ej. Toyota' : 'Ej. Epson');
    $('#act_modelo').attr('placeholder', auto ? 'Ej. Hilux' : 'Ej. L3250');
    $('#act_serie').closest('.cp-campo').prop('hidden', auto && !$('#act_serie').val());   /* en vehículos es el chasis */
    $('#act_red').prop('hidden', !c || c.catart_nom !== 'Equipo de cómputo');
}
function lugarActivo() {
    var enBodega = $('#act_estado').val() === 'bodega';
    $('#act_campo_bodega').prop('hidden', !enBodega);
    $('#act_campo_sede').prop('hidden', enBodega);
    $('#act_danado').prop('hidden', $('#act_condicion').val() !== 'danado');
}
function cuentaSugerida(pre, columna, tipos, actual) {
    var c = categoriaDe('#' + pre + '_cat');
    opciones('#' + pre + '_cta', cat.cuentas.filter(function (x) { return tipos.indexOf(x.cta_tipo) !== -1; }), 'cta_id',
        function (x) { return (x.cta_codigo ? x.cta_codigo + ' · ' : '') + x.cta_nom; }, 'La de la categoría').val(actual || (c && c[columna]) || '');
}
function destinoArticulo() {
    var uso = $('#art_destino_tipo').val() === 'uso', directo = cat.cuentas.filter(function (x) { return x.cta_tipo === 'gasto'; })[0];
    $('#art_campo_bodega, #art_campo_minimo').prop('hidden', uso);
    cuentaSugerida('art', 'cta_articulo', ['anticipado', 'gasto'], uso && directo ? directo.cta_id : null);
    notaCuenta();
}
function notaCuenta() {
    var x = cat.cuentas.filter(function (c) { return String(c.cta_id) === String($('#art_cta').val()); })[0];
    $('#art_cta_nota').text(!x ? '' : (x.cta_tipo === 'gasto' ? 'Se registra como gasto de una vez.'
        : 'Mientras esté en bodega es un gasto anticipado. Al entregarlo pasa a "' + x.cta_gasto + '".'));
}
/* Total de la compra; avisa si por su costo conviene registrarlo como activo */
function totalArticulo() {
    var costo = Number(String($('#art_precio').val()).replace(/[Q,\s]/g, '')), n = Number($('#art_cantidad').val()) || 0;
    var caro = costo >= Number(cat.activo_desde || 500);
    $('#art_total').prop('hidden', !(costo > 0)).toggleClass('alerta', caro)
        .text(caro ? 'Cuesta ' + qq(costo) + ' por unidad: si dura y la usa una persona, regístralo mejor en Nuevo activo.' : 'Total: ' + n + ' × ' + qq(costo) + ' = ' + qq(n * costo));
}
function validarPaso(n) {
    if (n === 1) {
        if (!$('#act_cat').val()) { Copeba.aviso('Elige la categoría.'); $('#act_cat').trigger('focus'); return false; }
        if (!$.trim($('#act_descrip').val())) { Copeba.aviso('Escribe la descripción (o elige tipo, marca y modelo).'); $('#act_descrip').trigger('focus'); return false; }
    }
    if (n === 2 && $('#act_estado').val() === 'bodega') {
        if (!$('#act_bodega').val()) { Copeba.aviso('Elige en qué bodega está.'); $('#act_bodega').trigger('focus'); return false; }
    } else if (n === 2 && !$('#act_sede').val()) { Copeba.aviso('Elige la agencia o sede.'); $('#act_sede').trigger('focus'); return false; }
    return true;
}
