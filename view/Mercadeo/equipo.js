/* Mercadeo · equipo para eventos (bocinas, carrileras o toldos, según la pantalla).
   Todo texto de la base se inserta con .text(). El servidor comprueba en cada operación
   que la persona gestiona Mercadeo y que el equipo es de este tipo. */
var URL_MER = '../../controller/mercadeo.php?op=';
var TIPO = $('#mer_equipo').data('tipo');
var datos = { existencias: [], articulos: [], prestamos: [], personas: [] };
var listas = {};
var ICO_EQUIPO = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10v4a1 1 0 0 0 1 1h3l8 5V4L7 9H4a1 1 0 0 0-1 1z"/><path d="M19 9a4 4 0 0 1 0 6"/></svg>';

function chip(texto, clase) { return $('<span class="cp-estado">').addClass(clase).text(texto); }
function opciones(sel, lista, valor, texto, vacio) {
    var $s = $(sel).empty();
    if (vacio !== undefined) { $s.append($('<option value="">').text(vacio)); }
    $.each(lista, function (_, x) { $s.append($('<option>').val(x[valor]).text(typeof texto === 'function' ? texto(x) : x[texto])); });
    return $s;
}
function prestadosDe(art_id) {
    return datos.prestamos.reduce(function (n, p) {
        return n + (!p.fech_devuelto && Number(p.art_id) === Number(art_id) ? Number(p.pres_cantidad) : 0);
    }, 0);
}

$(function () {
    listas.equipo = Copeba.listado('#lista_equipo', {
        id: 'mer_equipo', titulo: 'Equipo', descripcion: 'Disponibles en el inventario de Mercadeo y lo que está prestado.', icono: ICO_EQUIPO,
        pestanas: [
            { texto: 'Todo', filtro: null },
            { texto: 'Disponibles', filtro: function (x) { return Number(x.exi_cantidad) > 0; } },
            { texto: 'Con préstamos', filtro: function (x) { return prestadosDe(x.art_id) > 0; } }
        ],
        placeholder: 'Buscar equipo…',
        buscar: function (x) { return x.art_nom; },
        columnas: [
            { titulo: 'Equipo', render: function (x) { return $('<strong>').text(x.art_nom); } },
            { titulo: 'Total', clase: 'cp-mono', orden: function (x) { return Number(x.exi_cantidad) + prestadosDe(x.art_id); },
              render: function (x) { return Number(x.exi_cantidad) + prestadosDe(x.art_id); } },
            { titulo: 'Disponibles', orden: function (x) { return Number(x.exi_cantidad); }, render: function (x) {
                var n = Number(x.exi_cantidad);
                return $('<span class="cp-stock">').toggleClass('cero', n === 0).text(n);
            } },
            { titulo: 'Prestados', clase: 'cp-mono', orden: function (x) { return prestadosDe(x.art_id); }, render: function (x) { return prestadosDe(x.art_id) || '—'; } },
            { titulo: 'Estado', orden: false, render: function (x) {
                var n = Number(x.exi_cantidad), p = prestadosDe(x.art_id);
                if (n === 0 && p > 0) { return chip('Todo prestado', 'pendiente'); }
                if (n === 0) { return chip('Sin existencia', 'cerrado'); }
                if (p > 0) { return chip(p + ' prestado(s)', 'proceso'); }
                return chip('Disponible', 'abierto');
            } },
            { titulo: '', clase: 'cp-der', render: function (x) {
                return $('<span class="cp-iconos-fila">').append(
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-prestar', x.art_id).prop('disabled', Number(x.exi_cantidad) === 0).text('Prestar'),
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-conteo', x.art_id).text('Conteo'));
            } }
        ],
        vacio: 'Aún no hay equipo registrado. Usa "Agregar equipo".',
        total: 'Equipos',
        exportar: { archivo: TIPO, campos: [
            { titulo: 'Equipo', valor: function (x) { return x.art_nom; } },
            { titulo: 'Total', valor: function (x) { return Number(x.exi_cantidad) + prestadosDe(x.art_id); } },
            { titulo: 'Disponibles', valor: function (x) { return x.exi_cantidad; } },
            { titulo: 'Prestados', valor: function (x) { return prestadosDe(x.art_id); } }
        ] }
    });

    listas.prestamos = Copeba.listado('#lista_prestamos', {
        id: 'mer_prestamos', titulo: 'Préstamos', descripcion: 'A quién se prestó, para qué evento y cuándo vuelve.', icono: ICO_EQUIPO,
        pestanas: [
            { texto: 'Pendientes', filtro: function (p) { return !p.fech_devuelto; } },
            { texto: 'Atrasados', filtro: function (p) { return Number(p.atrasado) === 1; } },
            { texto: 'Todos', filtro: null }
        ],
        placeholder: 'Buscar equipo, responsable o evento…',
        buscar: function (p) { return [p.art_nom, p.responsable, p.pres_evento].join(' '); },
        columnas: [
            { titulo: 'Equipo', render: function (p) { return $('<div>').append($('<strong>').text(p.pres_cantidad + ' × ' + p.art_nom), $('<small class="cp-suave cp-bloque">').text(p.pres_evento)); } },
            { titulo: 'Responsable', render: function (p) { return p.responsable; } },
            { titulo: 'Salió', clase: 'cp-mono', orden: function (p) { return p.fech_salida; }, render: function (p) { return Copeba.fecha(p.fech_salida); } },
            { titulo: 'Devolver', clase: 'cp-mono', orden: function (p) { return p.fech_devolver || ''; },
              render: function (p) { return p.fech_devolver ? $('<span>').toggleClass('cp-prioridad vencido', Number(p.atrasado) === 1).text(Copeba.fecha(p.fech_devolver)) : '—'; } },
            { titulo: 'Estado', render: function (p) {
                return p.fech_devuelto ? $('<div>').append(chip('Devuelto', 'abierto'), $('<small class="cp-suave cp-bloque">').text(p.pres_estado_vuelta || ''))
                                       : chip(Number(p.atrasado) === 1 ? 'Atrasado' : 'Prestado', Number(p.atrasado) === 1 ? 'cerrado' : 'pendiente');
            } },
            { titulo: '', clase: 'cp-der', render: function (p) {
                return p.fech_devuelto ? null : $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').attr('data-recibir', p.pres_id).text('Recibir');
            } }
        ],
        vacio: 'No hay préstamos en esta vista.', total: 'Préstamos',
        exportar: { archivo: TIPO + '_prestamos', campos: [
            { titulo: 'Equipo', valor: function (p) { return p.art_nom; } },
            { titulo: 'Cantidad', valor: function (p) { return p.pres_cantidad; } },
            { titulo: 'Evento', valor: function (p) { return p.pres_evento; } },
            { titulo: 'Responsable', valor: function (p) { return p.responsable; } },
            { titulo: 'Salió', valor: function (p) { return p.fech_salida; } },
            { titulo: 'Devolver', valor: function (p) { return p.fech_devolver || ''; } },
            { titulo: 'Devuelto', valor: function (p) { return p.fech_devuelto || ''; } },
            { titulo: 'Cómo volvió', valor: function (p) { return p.pres_estado_vuelta || ''; } }
        ] }
    });

    /* Pestañas */
    $('#pestanas').on('click', 'button', function () {
        var v = $(this).data('vista');
        $(this).addClass('activa').siblings().removeClass('activa');
        $('[data-panel]').prop('hidden', true).filter('[data-panel="' + v + '"]').prop('hidden', false);
    });

    /* Agregar */
    $('#btn_agregar').on('click', function () {
        $('#form_agregar')[0].reset();
        opciones('#ag_art', datos.articulos, 'art_id', 'art_nom', '+ Equipo nuevo…');
        $('#campo_nuevo').prop('hidden', false);
        Copeba.dialogo('dlg_agregar');
    });
    $('#ag_art').on('change', function () { $('#campo_nuevo').prop('hidden', $(this).val() !== ''); });
    $('#form_agregar').on('submit', function (e) {
        e.preventDefault();
        var d = $(this).serializeArray();
        if ($('#ag_art').val() !== '') { d = d.filter(function (x) { return x.name !== 'art_nom'; }); }
        d.push({ name: 'tipo', value: TIPO });
        Copeba.enviar(URL_MER + 'equipo_agregar', $.param(d), 'No se pudo agregar el equipo.').done(function () {
            Copeba.dialogo('dlg_agregar', false); Copeba.exito('Equipo agregado.'); cargar();
        });
    });

    /* Prestar */
    $('#btn_prestar').on('click', function () { abrirPrestar(''); });
    $('#lista_equipo').on('click', '[data-prestar]', function () { abrirPrestar($(this).attr('data-prestar')); });
    $('#form_prestar').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_MER + 'equipo_prestar', $(this).serialize() + '&tipo=' + encodeURIComponent(TIPO), 'No se pudo registrar el préstamo.').done(function () {
            Copeba.dialogo('dlg_prestar', false); Copeba.exito('Préstamo registrado.'); cargar();
        });
    });

    /* Conteo */
    $('#lista_equipo').on('click', '[data-conteo]', function () {
        var id = Number($(this).attr('data-conteo'));
        var x = datos.existencias.filter(function (e) { return Number(e.art_id) === id; })[0];
        if (!x) { return; }
        $('#form_conteo')[0].reset();
        $('#co_art').val(x.art_id);
        $('#co_real').val(x.exi_cantidad);
        $('#conteo_art').text(x.art_nom + ' · hoy hay ' + x.exi_cantidad + ' disponible(s) y ' + prestadosDe(x.art_id) + ' prestado(s).');
        Copeba.dialogo('dlg_conteo');
    });
    $('#form_conteo').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(URL_MER + 'equipo_conteo', $(this).serialize() + '&tipo=' + encodeURIComponent(TIPO), 'No se pudo guardar el conteo.').done(function () {
            Copeba.dialogo('dlg_conteo', false); Copeba.exito('Conteo guardado.'); cargar();
        });
    });

    /* Recibir un préstamo */
    $('#lista_prestamos').on('click', '[data-recibir]', function () {
        var id = $(this).attr('data-recibir');
        Copeba.pedirTexto('¿Cómo volvió?', 'Ej. Completo y en buen estado', function (estado) {
            Copeba.enviar(URL_MER + 'equipo_recibir', { pres_id: id, estado_vuelta: estado }, 'No se pudo registrar la devolución.')
                .done(function () { Copeba.exito('Devolución registrada.'); cargar(); });
        });
    });

    $('dialog').on('click', '[data-cerrar]', function () { this.closest('dialog').close(); });
    cargar();
});

function abrirPrestar(art_id) {
    var conExistencia = datos.existencias.filter(function (x) { return Number(x.exi_cantidad) > 0; });
    if (!conExistencia.length) { Copeba.aviso('No hay equipo disponible para prestar.'); return; }
    $('#form_prestar')[0].reset();
    opciones('#pr_art', conExistencia, 'art_id', function (x) { return x.art_nom + ' (' + x.exi_cantidad + ' disponible' + (Number(x.exi_cantidad) === 1 ? ')' : 's)'); }, 'Elegir…');
    $('#pr_art').val(art_id);
    $('#pr_resp').val('').trigger('change');
    $('#pr_devolver').val('').trigger('cp-fecha');
    Copeba.dialogo('dlg_prestar');
}

function cargar() {
    listas.equipo.cargando(); listas.prestamos.cargando();
    $.post(URL_MER + 'equipo', { tipo: TIPO }).done(function (r) {
        r = Copeba.leer(r);
        if (!r || !r.existencias) { Copeba.error((r && r.message) || 'No se pudo cargar el equipo.'); return; }
        var primera = !datos.personas.length;
        datos = r;
        if (primera) {
            opciones('#pr_resp', r.personas, 'usu_id', function (p) { return p.usu_nom + ' ' + p.usu_ape + ' (' + p.usu_usuario + ')'; }, '');
            $('#pr_resp').select2({ width: '100%', allowClear: true, placeholder: 'Elegir persona…', dropdownParent: $('#pr_resp').parent().addClass('cp-campo-lista'),
                                    language: { noResults: function () { return 'Sin resultados'; } } });
        }
        listas.equipo.datos(r.existencias);
        listas.prestamos.datos(r.prestamos);
        var k = r.indicadores, $k = $('#kpis').empty();
        $.each([['Total', k.total], ['Disponibles', k.disponibles], ['Prestados', k.prestados], ['Préstamos atrasados', k.atrasados]], function (_, x) {
            $k.append($('<article class="cp-tarjeta cp-kpi">').append(
                $('<div class="cp-kpi-cab">').append($('<span>').text(x[0])),
                $('<div class="cp-kpi-pie">').append($('<span class="cp-kpi-num">').text(x[1]))));
        });
    }).fail(function (xhr) {
        var r = Copeba.leer(xhr.responseText);
        Copeba.error((r && r.message) || 'No se pudo cargar el equipo.');
    });
}
