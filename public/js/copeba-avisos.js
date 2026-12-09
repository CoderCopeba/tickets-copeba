/* Campanita de notificaciones y avisos tipo "toast" (esquina superior derecha).
   Pregunta al servidor cada 30 s, solo mientras la pestaña está visible.
   Copeba.toast(texto, {tipo:'exito'|'aviso'|'info', titulo, segundos, alPulsar}) se puede usar en cualquier pantalla. */
(function ($) {
    'use strict';
    var URL = '../../controller/notificacion.php?op=';
    var CADA = 15000;   /* 15 s: la conexión remota vence en 2 minutos */
    var ultimoVisto = Number(sessionStorage.getItem('cp_noti_ultimo') || 0);
    var primera = true;

    /* ---------- Toast ---------- */
    var ICONOS = {
        exito: '<path d="m8 12 3 3 5-6"/><circle cx="12" cy="12" r="9"/>',
        aviso: '<path d="M12 9v4M12 17v.5"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
        info:  '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
        noti:  '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>'
    };

    /* ---------- Sonido (sin archivos: dos notas suaves con Web Audio) ----------
       Los navegadores solo dejan sonar después de que la persona tocó la página una vez. */
    var audio = null;
    function sonidoActivo() { return localStorage.getItem('cp_sonido') !== 'no'; }
    Copeba.sonido = function () {
        if (!sonidoActivo()) { return; }
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') { audio.resume(); }
            [[880, 0], [1320, 0.13]].forEach(function (n) {
                var o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + n[1];
                o.type = 'sine'; o.frequency.value = n[0];
                g.gain.setValueAtTime(0.0001, t);
                g.gain.exponentialRampToValueAtTime(0.18, t + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t + 0.45);
                o.connect(g).connect(audio.destination);
                o.start(t); o.stop(t + 0.5);
            });
        } catch (e) { /* sin sonido: no pasa nada */ }
    };
    /* Desbloquea el audio con el primer clic o tecla */
    $(document).one('click keydown', function () {
        try { audio = audio || new (window.AudioContext || window.webkitAudioContext)(); audio.resume(); } catch (e) { }
    });
    Copeba.toast = function (texto, o) {
        o = o || {};
        var tipo = o.tipo || 'info';
        var ms = (o.segundos || 6) * 1000;
        var $t = $('<div class="cp-toast" role="status">').addClass(tipo).append(
            $('<span class="cp-toast-ico">').html('<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">' + (ICONOS[tipo] || ICONOS.info) + '</svg>'),
            $('<div class="cp-toast-txt">').append(o.titulo ? $('<strong>').text(o.titulo) : null, $('<span>').text(texto)),
            $('<button type="button" class="cp-toast-x" aria-label="Cerrar">').text('×'),
            $('<i class="cp-toast-barra">').css('animation-duration', ms + 'ms')
        );
        var tiempo;
        function cerrar() { clearTimeout(tiempo); $t.addClass('saliendo'); setTimeout(function () { $t.remove(); }, 250); }
        function correr() { tiempo = setTimeout(cerrar, ms); }
        $t.on('mouseenter', function () { clearTimeout(tiempo); $t.addClass('pausado'); })
          .on('mouseleave', function () { $t.removeClass('pausado'); correr(); })
          .on('click', '.cp-toast-x', function (e) { e.stopPropagation(); cerrar(); })
          .on('click', function () { if (o.alPulsar) { o.alPulsar(); cerrar(); } });
        if (o.alPulsar) { $t.addClass('pulsable'); }
        $('#cp_toasts').append($t);
        correr();
        return $t;
    };

    /* ---------- Campanita ---------- */
    function haceCuanto(fecha) {
        var d = new Date(String(fecha).replace(' ', 'T'));
        var min = Math.round((Date.now() - d.getTime()) / 60000);
        if (isNaN(min) || min < 1) { return 'ahora'; }
        if (min < 60) { return 'hace ' + min + ' min'; }
        if (min < 1440) { return 'hace ' + Math.round(min / 60) + ' h'; }
        return Copeba.fecha(fecha);
    }

    function pintar(r) {
        var n = Number(r.sin_leer) || 0;
        $('#cp_campana_num').text(n > 99 ? '99+' : n).prop('hidden', n === 0);
        var $l = $('#cp_campana_lista').empty();
        if (!r.lista.length) { $l.append($('<li class="cp-campana-vacia">').text('No tienes notificaciones.')); }
        $.each(r.lista, function (_, x) {
            $l.append($('<li>').toggleClass('nueva', Number(x.noti_leida) === 0).append(
                $('<button type="button" class="cp-campana-item">').attr({ 'data-id': x.noti_id, 'data-url': x.noti_url || '' }).append(
                    $('<strong>').text(x.noti_titulo),
                    x.noti_texto ? $('<span>').text(x.noti_texto) : null,
                    $('<small>').text(haceCuanto(x.fech_crea))
                )
            ));
        });
        /* Las nuevas desde la última vez salen también como aviso (no en la primera carga) */
        var maximo = ultimoVisto, hubo = false;
        $.each(r.lista.slice().reverse(), function (_, x) {
            var id = Number(x.noti_id);
            if (id > maximo) { maximo = id; }
            if (!primera && id > ultimoVisto && Number(x.noti_leida) === 0) {
                Copeba.toast(x.noti_texto || '', { titulo: x.noti_titulo, tipo: 'noti', segundos: 8,
                    alPulsar: x.noti_url ? function () { abrir(x.noti_id, x.noti_url); } : null });
                hubo = true;
            }
        });
        /* Una sola vez por tanda: sonido y la campana se mueve */
        if (hubo) {
            Copeba.sonido();
            $('#cp_campana').removeClass('sonando');
            void document.getElementById('cp_campana').offsetWidth;
            $('#cp_campana').addClass('sonando');
        }
        ultimoVisto = maximo;
        sessionStorage.setItem('cp_noti_ultimo', String(maximo));
        primera = false;
    }

    function consultar() {
        if (document.hidden) { return; }
        $.post(URL + 'resumen').done(function (r) {
            r = Copeba.leer(r);
            if (r && r.lista) { pintar(r); }
            if (r && r.remota) { pedirRemota(r.remota); }
        });
    }

    /* ---------- Asistencia remota: ventana sobre cualquier pantalla ----------
       Informática pidió conectarse; la persona autoriza escribiendo SU contraseña. */
    var remotaAbierta = 0, reloj = null;
    var URL_REM = '../../controller/remota.php?op=';
    function pedirRemota(x) {
        if (remotaAbierta === Number(x.con_id) || Number(x.restan) <= 0) { return; }
        remotaAbierta = Number(x.con_id);
        var restan = Number(x.restan);
        var $d = $('<dialog class="cp-dialogo cp-remota-dlg" aria-labelledby="cp_rem_t">').append(
            $('<form method="dialog" novalidate>').append(
                $('<header>').append(
                    $('<span class="cp-remota-ico">').html('<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>'),
                    $('<h2 id="cp_rem_t">').text('Informática quiere conectarse a tu equipo'),
                    $('<p>').text(x.tecnico + ' · ticket #' + String(x.tick_id).padStart(5, '0') + ' · ' + x.tick_titulo)),
                $('<div class="cp-dialogo-cuerpo">').append(
                    $('<p class="cp-ayuda-caja">').text('Podrá ver y usar tu pantalla para resolver el problema. Si no la pediste o no conoces a esta persona, rechaza.'),
                    $('<div class="cp-campo">').append($('<label for="cp_rem_pass">').text('Escribe tu contraseña para autorizar'),
                        $('<input type="password" class="cp-control" id="cp_rem_pass" autocomplete="current-password">')),
                    $('<p class="cp-remota-reloj">').append(document.createTextNode('Vence en '), $('<strong id="cp_rem_seg">').text(restan), document.createTextNode(' s'))),
                $('<footer>').append(
                    $('<button type="button" class="cp-btn cp-btn-borde" data-rem="rechazar">').text('Rechazar'),
                    $('<button type="submit" class="cp-btn cp-btn-primario">').text('Autorizar conexión')))
        ).appendTo('body');
        function cerrar() { clearInterval(reloj); if ($d[0].open) { $d[0].close(); } $d.remove(); }
        function responder(decision) {
            $.post(URL_REM + 'responder', { con_id: x.con_id, decision: decision, pass: $('#cp_rem_pass').val() }).done(function (r) {
                r = Copeba.leer(r);
                if (r && r.status === 'ok') {
                    cerrar();
                    Copeba.toast(decision === 'aceptar' ? 'Informática se conectará en un momento.' : 'No se conectarán a tu equipo.',
                                 { tipo: decision === 'aceptar' ? 'exito' : 'info', titulo: decision === 'aceptar' ? 'Conexión autorizada' : 'Conexión rechazada' });
                } else {
                    $('#cp_rem_pass').val('').trigger('focus');
                    Copeba.toast((r && r.message) || 'No se pudo responder.', { tipo: 'aviso', titulo: 'Asistencia remota' });
                    if (r && /venció|canceló|respondida/.test(r.message || '')) { cerrar(); }
                }
            });
        }
        $d.on('submit', 'form', function (e) {
            e.preventDefault();
            if (!$('#cp_rem_pass').val()) { $('#cp_rem_pass').trigger('focus'); return; }
            responder('aceptar');
        });
        $d.on('click', '[data-rem="rechazar"]', function () { responder('rechazar'); });
        $d.on('cancel', function (e) { e.preventDefault(); });   /* Esc no la cierra: hay que decidir */
        $d[0].showModal();
        $('#cp_rem_pass').trigger('focus');
        Copeba.sonido();
        reloj = setInterval(function () {
            restan--;
            $('#cp_rem_seg').text(Math.max(0, restan));
            if (restan <= 0) { cerrar(); Copeba.toast('La solicitud de conexión venció.', { tipo: 'aviso', titulo: 'Asistencia remota' }); }
        }, 1000);
    }

    function abrir(id, url) {
        $.post(URL + 'leer', { noti_id: id }).always(function () { if (url) { location.href = url; } else { consultar(); } });
    }

    $(function () {
        if (!$('#cp_campana').length) { return; }
        /* Lugar de la campanita: barra superior en celular; en computadora, junto a los botones del encabezado */
        var $caja = $('.cp-campana-caja');
        function colocar() {
            if (window.matchMedia('(max-width: 991px)').matches) { $caja.removeClass('flotante').appendTo('.cp-topbar'); return; }
            var $enc = $('.cp-encabezado').first(), $acc = $enc.find('.cp-encabezado-acciones').first();
            if (!$enc.length) { $caja.addClass('flotante').appendTo('body'); return; }
            /* Sin grupo de acciones (p. ej. Inicio): se agrupan los botones sueltos con la campanita a la derecha */
            if (!$acc.length) { $acc = $('<div class="cp-encabezado-acciones">').append($enc.children().slice(1).not($caja)).appendTo($enc); }
            $caja.removeClass('flotante').appendTo($acc);
        }
        colocar();
        window.matchMedia('(max-width: 991px)').addEventListener('change', colocar);
        $('#cp_campana').on('click', function (e) {
            e.stopPropagation();
            var abierto = $('#cp_campana_panel').prop('hidden');
            $('#cp_campana_panel').prop('hidden', !abierto);
            $(this).attr('aria-expanded', abierto ? 'true' : 'false');
        });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.cp-campana-caja').length) { $('#cp_campana_panel').prop('hidden', true); $('#cp_campana').attr('aria-expanded', 'false'); }
        });
        $('#cp_campana_lista').on('click', '.cp-campana-item', function () { abrir($(this).data('id'), $(this).data('url')); });
        $('#cp_campana_todas').on('click', function () { $.post(URL + 'leer').always(consultar); });
        /* Sonido de los avisos: se recuerda en este navegador */
        function textoSonido() { $('#cp_campana_sonido').text(sonidoActivo() ? 'Sonido: sí' : 'Sonido: no'); }
        $('#cp_campana_sonido').on('click', function (e) {
            e.stopPropagation();
            localStorage.setItem('cp_sonido', sonidoActivo() ? 'no' : 'si');
            textoSonido();
            Copeba.sonido();
        });
        textoSonido();
        consultar();
        setInterval(consultar, CADA);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { consultar(); } });
    });
})(jQuery);
