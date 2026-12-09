/* Detalle del ticket (solo Informática): repuesto de bodega y equipo del solicitante.
   El servidor vuelve a comprobar el permiso y la existencia en cada operación. */
(function () {
    var URL_BOD = '../../controller/bodega.php?op=';
    var tick = $('body').data('ticket');

    function cargar(bod) {
        $.post(URL_BOD + 'ticket_panel', { tick_id: tick, bod_id: bod || '' }).done(function (r) {
            r = Copeba.leer(r);
            if (!r || !r.bodegas) { return; }
            $('#tk_comprar').attr('href', '../Compras/?tick=' + encodeURIComponent(tick));

            /* Repuesto: solo si maneja alguna bodega */
            $('#tk_bodega').prop('hidden', !r.bodegas.length);
            var $b = $('#tk_bod').empty();
            $.each(r.bodegas, function (_, x) { $b.append($('<option>').val(x.bod_id).text(x.bod_nom)); });
            $b.val(r.bod_id);
            var $a = $('#tk_art').empty().append($('<option value="">').text(r.existencias.length ? 'Elegir…' : 'Esta bodega está vacía'));
            $.each(r.existencias, function (_, x) {
                if (Number(x.exi_cantidad) > 0) { $a.append($('<option>').val(x.art_id).text(x.art_nom + ' (' + Number(x.exi_cantidad) + ' disp.)')); }
            });
            var $d = $('#tk_descontado').empty();
            $.each(r.descontado, function (_, m) {
                $d.append($('<li>').text(Math.abs(m.mov_cantidad) + ' × ' + m.art_nom + ' · ' + m.bod_nom + ' · ' + Copeba.fecha(m.fech_crea)));
            });

            /* Equipo asignado a quien reportó */
            $('#tk_equipo').prop('hidden', !r.equipos.length);
            var $e = $('#tk_equipos').empty();
            $.each(r.equipos, function (_, x) {
                $e.append($('<li>').append($('<strong class="cp-mono">').text(x.act_codigo + ' '), $('<span>').text(x.act_descrip),
                    $('<small class="cp-suave cp-bloque">').text([x.act_equipo, x.sede_nom, x.act_rustdesk_id ? 'RustDesk ' + x.act_rustdesk_id : '', x.act_estado === 'reparacion' ? 'En reparación' : ''].filter(Boolean).join(' · '))));
            });

            /* Asistencia remota: equipos de esa persona que tienen ID de RustDesk */
            var conId = r.equipos.filter(function (x) { return x.act_rustdesk_id; });
            var $q = $('#tk_rem_equipo').empty();
            $.each(conId, function (_, x) { $q.append($('<option>').val(x.act_id).text(x.act_codigo + ' · ' + (x.act_equipo || x.act_descrip))); });
            $('#tk_rem_equipo_caja').prop('hidden', conId.length < 2);
        });
    }

    /* ===== Asistencia remota (RustDesk) ===== */
    var URL_REM = '../../controller/remota.php?op=', espera = null;
    function estadoRemota(texto, clase, $extra) {
        $('#tk_rem_estado').prop('hidden', false).attr('class', 'cp-remota-estado ' + (clase || '')).empty()
            .append($('<span>').text(texto), $extra || null);
    }
    function conectar() {
        var $b = $('#tk_rem_btn').prop('disabled', true);
        Copeba.enviar(URL_REM + 'solicitar', { tick_id: tick, act_id: $('#tk_rem_equipo').val() || '' }, 'No se pudo enviar la solicitud.')
            .done(function (r) {
                estadoRemota('Esperando que la persona autorice… ' + r.vence + ' s', 'esperando');
                clearInterval(espera);
                espera = setInterval(function () { revisar(r.con_id); }, 3000);
            })
            .fail(function () { $b.prop('disabled', false); });
    }
    function revisar(con) {
        $.post(URL_REM + 'estado', { con_id: con }).done(function (r) {
            r = Copeba.leer(r);
            if (!r || !r.estado) { return; }
            if (r.estado === 'pendiente') { estadoRemota('Esperando que la persona autorice… ' + r.restan + ' s', 'esperando'); return; }
            clearInterval(espera);
            $('#tk_rem_btn').prop('disabled', false);
            if (r.estado === 'autorizada') {
                var url = 'rustdesk://' + encodeURIComponent(r.rustdesk_id);
                estadoRemota('Autorizado. Abriendo RustDesk con el equipo ' + r.rustdesk_id + '…', 'ok',
                    $('<a class="cp-btn cp-btn-borde cp-btn-chico" style="margin-top:6px">').attr('href', url).text('Abrir RustDesk otra vez'));
                Copeba.toast('Conectando al equipo ' + r.rustdesk_id, { tipo: 'exito', titulo: 'Asistencia remota autorizada' });
                window.location.href = url;
                if (typeof window.cargar === 'function') { window.cargar(); }
            } else {
                estadoRemota(r.estado === 'rechazada' ? 'La persona no autorizó la conexión.' : 'La solicitud venció sin respuesta. Puedes enviarla otra vez.', 'mal');
            }
        });
    }

    $(function () {
        if (!tick || !$('#tk_bodega').length) { return; }
        $('#tk_bod').on('change', function () { cargar($(this).val()); });
        $('#tk_rem_btn').on('click', conectar);
        $('#tk_form_bodega').on('submit', function (e) {
            e.preventDefault();
            if (!$('#tk_art').val()) { Copeba.aviso('Elige el artículo que vas a entregar.'); return; }
            var texto = $('#tk_cant').val() + ' × ' + $('#tk_art option:selected').text().replace(/ \(\d+ disp\.\)$/, '');
            Copeba.confirmar('¿Descontar ' + texto + ' para este ticket?', function () {
                Copeba.enviar(URL_BOD + 'descontar_ticket', $('#tk_form_bodega').serialize() + '&tick_id=' + encodeURIComponent(tick), 'No se pudo descontar.')
                    .done(function () {
                        Copeba.toast(texto, { tipo: 'exito', titulo: 'Descontado de bodega' });
                        cargar($('#tk_bod').val());
                        if (typeof window.cargar === 'function') { window.cargar(); }   /* recarga la bitácora del ticket */
                    });
            });
        });
        cargar();
    });
})();
