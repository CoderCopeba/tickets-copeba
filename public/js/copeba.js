/* ==========================================================================
   Recursos compartidos de Copeba Tickets (se carga en todas las pantallas).
   Úsalos en lugar de repetir código:
     Copeba.exito(texto)                 círculo de éxito, sin botón, se cierra solo
     Copeba.aviso(texto) / .error(texto) mensaje con botón "Entendido"
     Copeba.confirmar(texto, fn, {peligro:true})
     Copeba.pedirTexto(texto, ayuda, fn)  pide un texto obligatorio (motivo, etc.)
     Copeba.dialogo(id) / (id, false)     abre / cierra un <dialog class="cp-dialogo">
     Copeba.enviar(url, datos, msgError) POST que espera {status:"ok"} (acepta FormData)
     Copeba.leer(respuesta)              JSON seguro (devuelve null si no es JSON)
     Copeba.editor(selector, alto, {barra:'simple', ayuda:'...'}) editor Summernote
     Copeba.param(nombre)                parámetro de la URL (?ID=...)
     Copeba.folio(id), Copeba.fecha(valor), Copeba.hora(valor), Copeba.iniciales(nombre)
     Copeba.estado(texto)                etiqueta de color del estado del ticket
   ========================================================================== */
var Copeba = (function ($) {
    'use strict';

    var TITULO = 'Copeba Tickets';

    /* ---------- Alertas ---------- */
    function exito(texto, titulo) {
        swal({
            title: titulo || '¡Listo!',
            text: texto || '',
            type: 'success',
            timer: 700,
            showConfirmButton: false,
            allowOutsideClick: true
        });
    }

    function mensaje(tipo, texto, titulo) {
        swal({
            title: titulo || (tipo === 'error' ? 'No se pudo completar' : 'Atención'),
            text: texto,
            type: tipo,
            confirmButtonText: 'Entendido',
            confirmButtonClass: tipo === 'error' ? 'btn-danger' : 'btn-warning'
        });
    }
    function aviso(texto, titulo) { mensaje('warning', texto, titulo); }
    function error(texto, titulo) { mensaje('error', texto, titulo); }

    /* La ventana queda abierta al confirmar para que la siguiente alerta
       (éxito o error) la reemplace sin parpadeo. */
    function confirmar(texto, alConfirmar, opciones) {
        var peligro = opciones && opciones.peligro;
        swal({
            title: TITULO,
            text: texto,
            type: peligro ? 'error' : 'warning',
            showCancelButton: true,
            confirmButtonClass: peligro ? 'btn-danger' : 'btn-warning',
            confirmButtonText: 'Sí',
            cancelButtonText: 'No',
            closeOnConfirm: false
        }, function (ok) { if (ok) { alConfirmar(); } });
    }

    /* Pide un texto obligatorio (p. ej. un motivo). alAceptar(texto) */
    function pedirTexto(texto, ayuda, alAceptar) {
        swal({
            title: TITULO,
            text: texto,
            type: 'input',
            inputPlaceholder: ayuda || '',
            showCancelButton: true,
            confirmButtonText: 'Aceptar',
            cancelButtonText: 'Cancelar',
            confirmButtonClass: 'btn-warning',
            closeOnConfirm: false
        }, function (valor) {
            if (valor === false) { return; }
            if ($.trim(valor) === '') { swal.showInputError('Este dato es obligatorio.'); return; }
            alAceptar($.trim(valor));
        });
    }

    /* Ventanas <dialog>: se abren con show() (no showModal) para que las alertas
       queden por encima; el fondo oscuro lo pone la clase del body. Esc cierra. */
    function dialogo(id, abrir) {
        var d = document.getElementById(id);
        if (!d) { return; }
        if (abrir === false) { if (d.open) { d.close(); } return; }
        if (!d.dataset.cpCierre) {          /* "close" no burbujea: se engancha una vez */
            d.dataset.cpCierre = '1';
            /* X para cerrar en la esquina, igual en todas las ventanas */
            var $cab = $(d).find('> header, > form > header').first();
            if ($cab.length && !$cab.find('.cp-dialogo-x').length) {
                $cab.append($('<button type="button" class="cp-dialogo-x" aria-label="Cerrar">').html(
                    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>')
                    .on('click', function () { d.close(); }));
            }
            d.addEventListener('close', function () {
                if (!$('dialog.cp-dialogo[open]').length) { $('body').removeClass('cp-con-dialogo'); }
            });
        }
        if (!d.open) { d.show(); }
        $('body').addClass('cp-con-dialogo');
        var $f = $(d).find('input:not([type=hidden]),select,textarea').first();
        if ($f.length) { $f.trigger('focus'); }
    }
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && !$('.sweet-alert.visible').length && !$(e.target).is('option')) {   /* en una lista desplegada, Esc solo cierra la lista */
            var abiertos = $('dialog.cp-dialogo[open]');
            if (abiertos.length) { abiertos.last()[0].close(); }
        }
    });

    /* ---------- Peticiones al servidor ---------- */
    function leer(respuesta) {
        if (typeof respuesta !== 'string') { return respuesta || null; }
        try { return JSON.parse(respuesta); } catch (e) { return null; }
    }

    function textoError(resp, porDefecto) {
        return (resp && (resp.message || resp.error)) ? (resp.message || resp.error) : porDefecto;
    }

    /* POST a un controlador que responde {status:"ok"} o {status:"error", message}.
       Si falla, muestra el aviso; devuelve una promesa que solo se cumple si todo fue bien. */
    function enviar(url, datos, porDefecto) {
        var formulario = (typeof FormData !== 'undefined') && (datos instanceof FormData);
        var resultado = $.Deferred();
        porDefecto = porDefecto || 'No se pudo completar la operación.';

        $.ajax({
            url: url,
            type: 'POST',
            data: datos || {},
            processData: !formulario,
            contentType: formulario ? false : 'application/x-www-form-urlencoded; charset=UTF-8'
        }).done(function (r) {
            r = leer(r);
            if (r && r.status === 'ok') { resultado.resolve(r); }
            else { aviso(textoError(r, porDefecto)); resultado.reject(r); }
        }).fail(function (xhr) {
            var r = leer(xhr.responseText);
            if (xhr.status === 401) { window.location.href = '../../index.php'; return; }
            aviso(textoError(r, porDefecto));
            resultado.reject(r);
        });
        return resultado.promise();
    }

    /* ---------- Editor de texto (Summernote) ---------- */
    var BARRA_EDITOR = [
        ['style', ['bold', 'italic', 'underline', 'clear']],
        ['font', ['strikethrough', 'superscript', 'subscript']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['height', ['height']],
        ['insert', ['link', 'picture']]
    ];

    var BARRA_SIMPLE = [['style', ['bold', 'italic']], ['para', ['ul', 'ol']], ['insert', ['link', 'picture']]];

    /* Imágenes en el texto (capturas de un error): se reducen en el navegador a un tamaño
       razonable y van dentro del propio texto (el servidor solo acepta PNG/JPEG/GIF/WEBP,
       config/html.php). Se pueden pegar con Ctrl+V, arrastrar o elegir con el botón. */
    var IMAGEN_LADO_MAX = 1600;                 /* px del lado mayor */
    var IMAGEN_BYTES_MAX = 1900000;             /* el servidor admite hasta 2 000 000 */
    var IMAGEN_TIPOS = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    function reducirImagen(archivo, listo) {
        if (IMAGEN_TIPOS.indexOf(archivo.type) === -1) {
            aviso('Solo se pueden insertar imágenes PNG, JPG, GIF o WEBP.');
            return;
        }
        var lector = new FileReader();
        lector.onload = function () {
            var img = new Image();
            img.onload = function () {
                var escala = Math.min(1, IMAGEN_LADO_MAX / Math.max(img.width, img.height));
                var lienzo = document.createElement('canvas');
                lienzo.width = Math.round(img.width * escala);
                lienzo.height = Math.round(img.height * escala);
                var ctx = lienzo.getContext('2d');
                ctx.fillStyle = '#fff';                     /* fondo blanco si la PNG es transparente */
                ctx.fillRect(0, 0, lienzo.width, lienzo.height);
                ctx.drawImage(img, 0, 0, lienzo.width, lienzo.height);
                /* PNG nítida para capturas pequeñas; JPEG si pesa demasiado */
                var datos = lienzo.toDataURL('image/png');
                var calidad = 0.85;
                while (datos.length > IMAGEN_BYTES_MAX / 2 && calidad >= 0.45) {
                    datos = lienzo.toDataURL('image/jpeg', calidad);
                    calidad -= 0.1;
                }
                if (datos.length > IMAGEN_BYTES_MAX) { aviso('La imagen es demasiado grande. Recórtala e inténtalo de nuevo.'); return; }
                listo(datos);
            };
            img.onerror = function () { aviso('No se pudo leer la imagen.'); };
            img.src = lector.result;
        };
        lector.readAsDataURL(archivo);
    }

    /* opciones: { barra: 'simple', ayuda: 'texto de ejemplo' } */
    function editor(selector, alto, opciones) {
        opciones = opciones || {};
        var $editor = $(selector);
        return $editor.summernote({
            height: alto || 200,
            lang: 'es-ES',
            toolbar: opciones.barra === 'simple' ? BARRA_SIMPLE : BARRA_EDITOR,
            placeholder: opciones.ayuda || '',
            /* Sus ventanas (enlace, imagen) van en <body>: dentro de un <dialog> quedaban
               debajo de su propio fondo gris y bloqueaban el editor */
            dialogsInBody: true,
            callbacks: {
                /* Botón de imagen, pegar (Ctrl+V) o arrastrar */
                onImageUpload: function (archivos) {
                    $.each(archivos, function (i, archivo) {
                        reducirImagen(archivo, function (datos) { $editor.summernote('insertImage', datos); });
                    });
                }
            }
        });
    }

    /* ---------- Utilidades ---------- */
    function param(nombre) {
        return new URLSearchParams(window.location.search).get(nombre);
    }

    function folio(id) {
        var s = String(id);   /* rellena a 3 cifras pero nunca recorta (TiDB salta números: 30157) */
        return '#' + (s.length < 3 ? ('000' + s).slice(-3) : s);
    }

    /* "2026-11-23 10:30:00" -> "23/11/2026" */
    function fecha(valor) {
        if (!valor) { return ''; }
        var p = String(valor).substr(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : String(valor);
    }

    /* "2026-11-23 10:30:00" -> "10:30" */
    function hora(valor) {
        return valor ? String(valor).substr(11, 5) : '';
    }

    /* "Ana Martínez" -> "AM" */
    function iniciales(nombre) {
        var partes = String(nombre || '').trim().split(/\s+/);
        return ((partes[0] || '').charAt(0) + (partes[1] || '').charAt(0)).toUpperCase() || '?';
    }

    /* Tickets: Abierto = en atención (azul), En espera = aviso (ámbar), Cerrado = resuelto (verde) */
    var CLASE_ESTADO = { 'Abierto': 'proceso', 'En espera': 'pendiente', 'Cerrado': 'abierto' };
    /* vencido = abierto o en espera que ya superó su tiempo objetivo (SLA): se ve en rojo */
    function estado(texto, vencido) {
        if (vencido && texto !== 'Cerrado') {
            return $('<span class="cp-estado cerrado">').text(texto + ' · vencido').attr('title', 'Superó su tiempo objetivo');
        }
        return $('<span class="cp-estado">').addClass(CLASE_ESTADO[texto] || 'proceso').text(texto);
    }

    /* ---------- Paginación de listas pequeñas (en lugar de scroll) ----------
       Copeba.paginar('#lista') muestra 5 elementos por página y pone debajo
       "‹ Anterior · 1 / 3 · 12 en total · Siguiente ›". No borra nada: solo oculta,
       así las casillas marcadas en otras páginas se conservan. Llámalo de nuevo cada
       vez que vuelvas a dibujar la lista; recuerda la página en la que estabas.
       Si un elemento tiene un radio/casilla marcado y es la primera vez, abre su página. */
    function paginar(contenedor, porPagina) {
        var $c = $(contenedor).first();
        if (!$c.length) { return; }
        porPagina = porPagina || 5;
        var $items = $c.children().not('.cp-vacio, .cp-atencion-ok, .cp-fijo, p');
        var total = Math.max(1, Math.ceil($items.length / porPagina));
        var pag = $c.data('cp-pagina');
        if (pag === undefined) {
            var marcado = $items.index($items.filter(function () { return $(this).find('input:checked').length > 0; }).first());
            pag = marcado > 0 ? Math.floor(marcado / porPagina) : 0;
        }
        pag = Math.max(0, Math.min(pag, total - 1));
        $c.data('cp-pagina', pag);
        $c.addClass('cp-paginado');
        $items.each(function (i) { this.hidden = Math.floor(i / porPagina) !== pag; });

        var $pie = $c.next('.cp-paginas');
        if (!$pie.length) { $pie = $('<div class="cp-paginas">').insertAfter($c); }
        $pie.empty().prop('hidden', total < 2);
        if (total < 2) { return; }
        function ir(texto, destino, activo) {
            return $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').text(texto).prop('disabled', !activo)
                .on('click', function () { $c.data('cp-pagina', destino); paginar($c, porPagina); });
        }
        $pie.append(
            ir('‹ Anterior', pag - 1, pag > 0),
            $('<span class="cp-mono">').text((pag + 1) + ' / ' + total + ' · ' + $items.length + ' en total'),
            ir('Siguiente ›', pag + 1, pag < total - 1)
        );
    }

    /* Abre un panel junto a su botón por encima de todo (capa superior del navegador): no lo recorta
       la ventana que lo contiene. Devuelve false si el navegador no lo permite. */
    function flotar($boton, $panel) {
        var p = $panel[0];
        if (!p.showPopover) { return false; }
        p.setAttribute('popover', 'manual');
        $panel.prop('hidden', false);
        if (!p.matches(':popover-open')) { p.showPopover(); }
        var r = $boton[0].getBoundingClientRect(), an = p.offsetWidth, al = p.offsetHeight;
        var abajo = r.bottom + 6, arriba = r.top - 6 - al;
        var y = abajo + al <= window.innerHeight - 8 || arriba < 8 ? Math.min(abajo, window.innerHeight - al - 8) : arriba;
        $panel.css({ position: 'fixed', margin: 0, right: 'auto', bottom: 'auto',
            left: Math.max(8, Math.min(r.left, window.innerWidth - an - 8)), top: Math.max(8, y) });
        /* Si la página o la ventana se desplaza, el panel ya no estaría junto al botón */
        function alMover(e) {
            if (e.target !== window && p.contains(e.target)) { return; }
            document.removeEventListener('scroll', alMover, true);
            window.removeEventListener('resize', alMover);
            $panel.prop('hidden', true);
        }
        document.addEventListener('scroll', alMover, true);
        window.addEventListener('resize', alMover);
        return true;
    }

    /* ---------- Calendario propio para <input type="date"> ----------
       El calendario del navegador solo avanza con la rueda y no muestra bien en qué
       mes vas. Este muestra siempre mes y año (con listas para saltar a cualquiera),
       flechas, "Hoy" y "Borrar". El <input> original queda oculto y conserva el valor
       en formato AAAA-MM-DD, así el resto del código no cambia (.val() y 'change').
       Se aplica solo a todo input[type=date] al cargar la página. Si cambias el valor
       por código, avisa con: $('#campo').val('2026-01-31').trigger('cp-fecha');
       Rango Desde–Hasta: pon data-rango-con="#otro_campo" en los dos inputs. Así cada
       calendario abre en el mes de la otra fecha (si el suyo está vacío) y pinta el
       rango: el otro extremo marcado y los días de en medio sombreados. */
    var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
                 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    var DIAS = ['LU', 'MA', 'MI', 'JU', 'VI', 'SA', 'DO'];

    function dosDigitos(n) { return (n < 10 ? '0' : '') + n; }
    function aIso(d) { return d.getFullYear() + '-' + dosDigitos(d.getMonth() + 1) + '-' + dosDigitos(d.getDate()); }
    function deIso(v) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
        return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
    }

    function calendario(input) {
        var $in = $(input);
        if ($in.data('cp-calendario')) { return; }
        $in.data('cp-calendario', true);

        var $boton = $('<button type="button" class="cp-control cp-cal-boton" aria-haspopup="dialog">');
        var $panel = $('<div class="cp-cal" role="dialog" aria-label="Elegir fecha" hidden>');
        var $mes = $('<select class="cp-cal-mes" aria-label="Mes">');
        var $anio = $('<select class="cp-cal-anio" aria-label="Año">');
        var $rejilla = $('<div class="cp-cal-dias">');
        var visto = new Date();

        MESES.forEach(function (n, i) { $mes.append($('<option>').val(i).text(n)); });
        var esteAnio = new Date().getFullYear();
        for (var a = esteAnio + 1; a >= esteAnio - 10; a--) { $anio.append($('<option>').val(a).text(a)); }

        $panel.append(
            $('<div class="cp-cal-cabecera">').append(
                $('<button type="button" class="cp-cal-flecha" data-paso="-1" aria-label="Mes anterior">').text('‹'),
                $mes, $anio,
                $('<button type="button" class="cp-cal-flecha" data-paso="1" aria-label="Mes siguiente">').text('›')
            ),
            $('<div class="cp-cal-semana">').append(DIAS.map(function (d) { return $('<span>').text(d); })),
            $rejilla,
            $('<div class="cp-cal-pie">').append(
                $('<button type="button" data-accion="borrar">').text('Borrar'),
                $('<button type="button" data-accion="hoy">').text('Hoy')
            )
        );

        $in.attr('type', 'hidden').after($boton, $panel);
        $in.parent().addClass('cp-cal-contenedor');

        function mostrarValor() {
            var d = deIso($in.val());
            $boton.text(d ? fecha($in.val()) : 'dd/mm/aaaa').toggleClass('vacio', !d);
        }

        /* Fecha del otro extremo del rango (si este input forma parte de uno) */
        function otraFecha() {
            var sel = $in.attr('data-rango-con');
            return sel ? ($(sel).val() || '') : '';
        }

        function pintar(sobre) {
            var anio = visto.getFullYear(), m = visto.getMonth();
            if (!$anio.find('option[value="' + anio + '"]').length) {
                $anio.append($('<option>').val(anio).text(anio));
            }
            $mes.val(m); $anio.val(anio);
            var elegido = $in.val(), hoy = aIso(new Date());
            /* Rango a sombrear: entre la otra fecha y la elegida (o la que está bajo el mouse) */
            var otra = otraFecha(), punta = sobre || elegido, rIni = '', rFin = '';
            if (otra && punta) { rIni = otra < punta ? otra : punta; rFin = otra < punta ? punta : otra; }
            var inicio = (new Date(anio, m, 1).getDay() + 6) % 7;   /* semana empieza en lunes */
            var total = new Date(anio, m + 1, 0).getDate();
            $rejilla.empty();
            for (var i = 0; i < inicio; i++) { $rejilla.append('<span></span>'); }
            for (var dia = 1; dia <= total; dia++) {
                var iso = aIso(new Date(anio, m, dia));
                $rejilla.append($('<button type="button">').text(dia).attr('data-iso', iso)
                    .toggleClass('elegido', iso === elegido).toggleClass('hoy', iso === hoy)
                    .toggleClass('extremo', !!otra && iso === otra)
                    .toggleClass('en-rango', !!rIni && iso > rIni && iso < rFin));
            }
        }

        function abrir() {
            visto = deIso($in.val()) || deIso(otraFecha()) || new Date();
            visto.setDate(1);
            pintar();
            if (flotar($boton, $panel)) {
                var dia0 = $rejilla.find('.elegido, .hoy')[0];
                if (dia0) { dia0.focus({ preventScroll: true }); }
                return;
            }
            $panel.removeClass('arriba').prop('hidden', false);
            /* Si no cabe debajo (dentro de la ventana o del cuadro que lo contiene),
               se abre hacia arriba: así la pantalla no salta para mostrarlo */
            var caja = $boton[0].getBoundingClientRect();
            var limiteAbajo = window.innerHeight, limiteArriba = 0;
            $boton.parents().each(function () {
                var desborde = $(this).css('overflow-y');
                if (desborde === 'auto' || desborde === 'scroll' || desborde === 'hidden') {
                    var r = this.getBoundingClientRect();
                    limiteAbajo = Math.min(limiteAbajo, r.bottom);
                    limiteArriba = Math.max(limiteArriba, r.top);
                }
            });
            var alto = $panel.outerHeight() + 8;
            if (limiteAbajo - caja.bottom < alto && caja.top - limiteArriba >= alto) { $panel.addClass('arriba'); }
            $rejilla.find('.elegido, .hoy').first().trigger('focus');
        }
        function cerrar() { $panel.prop('hidden', true); }
        function elegir(iso) {
            $in.val(iso).trigger('change');
            mostrarValor();
            cerrar();
            $boton.trigger('focus');
        }

        $boton.on('click', function () { if ($panel.prop('hidden')) { abrir(); } else { cerrar(); } });
        $panel.on('click', '.cp-cal-flecha', function () {
            visto.setMonth(visto.getMonth() + Number($(this).data('paso'))); pintar();
        });
        $mes.on('change', function () { visto.setMonth(Number($mes.val())); pintar(); });
        $anio.on('change', function () { visto.setFullYear(Number($anio.val())); pintar(); });
        $rejilla.on('click', 'button', function () { elegir($(this).attr('data-iso')); });
        /* Vista previa del rango al pasar el mouse (solo si hay otra fecha) */
        $rejilla.on('mouseenter', 'button', function () {
            if (!otraFecha()) { return; }
            var iso = $(this).attr('data-iso'), otra = otraFecha();
            var a = otra < iso ? otra : iso, b = otra < iso ? iso : otra;
            $rejilla.find('button').each(function () {
                var d = $(this).attr('data-iso');
                $(this).toggleClass('en-rango', d > a && d < b);
            });
        });
        $rejilla.on('mouseleave', function () { if (!$panel.prop('hidden')) { pintar(); } });
        $panel.on('click', '[data-accion="hoy"]', function () { elegir(aIso(new Date())); });
        $panel.on('click', '[data-accion="borrar"]', function () { elegir(''); });
        $panel.on('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); cerrar(); $boton.trigger('focus'); } });
        $(document).on('mousedown', function (e) {
            if (!$panel.prop('hidden') && !$(e.target).closest($panel.add($boton)).length) { cerrar(); }
        });
        $in.on('cp-fecha', mostrarValor);
        mostrarValor();
    }

    $(function () { $('input[type="date"]').each(function () { calendario(this); }); });

    /* ---------- App instalable (PWA) ----------
       Registra sw.js (raíz del sistema) y muestra "Descargar app" en Mi perfil:
       Chrome/Edge (computadora y Android) abren su instalación; en iPhone/iPad se explica
       cómo agregarla a la pantalla de inicio (Apple no permite un botón directo). */
    var SCRIPT_COPEBA = document.currentScript ? document.currentScript.src : '';
    (function () {
        var instalada = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        var ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        var aviso = null;
        if ('serviceWorker' in navigator && SCRIPT_COPEBA) {
            navigator.serviceWorker.register(new URL('../../sw.js', SCRIPT_COPEBA).href).catch(function () {});
        }
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            aviso = e;
            $('#cp_instalar').prop('hidden', false);
            $('#cp_instalar_nota').text('Funciona en esta computadora o teléfono.');
        });
        window.addEventListener('appinstalled', function () { aviso = null; $('#cp_instalar').prop('hidden', true); $('#cp_instalar_nota').text('Listo: la app quedó instalada.'); });
        $(function () {
            if (instalada) { $('#cp_instalar_nota').text('Ya la tienes instalada en este dispositivo.'); }
            else if (ios) { $('#cp_instalar').prop('hidden', false); $('#cp_instalar_nota').text('En iPhone o iPad se agrega desde Safari.'); }
            $('#cp_instalar').on('click', function () {
                if (aviso) {
                    aviso.prompt();
                    aviso.userChoice.then(function () { aviso = null; $('#cp_instalar').prop('hidden', true); });
                } else if (ios) {
                    swal({ title: 'Instalar en iPhone o iPad', type: 'info',
                        text: 'En Safari, toca el botón Compartir (cuadro con flecha hacia arriba) y elige "Agregar a pantalla de inicio".' });
                }
            });
        });
    })();

    /* ---------- Hora propia (Copeba.selectorHora, reemplaza al reloj gris del navegador) ----------
       Reloj de agujas: casillas HH : MM, a. m./p. m. y una carátula. El input guarda
       "HH:MM" (24 h) oculto; el botón muestra "2:30 p. m.". Sigue el tema.
       Si se cambia el valor por código: .trigger('cp-fecha'). */
    function selectorHora(input) {
        var $in = $(input);
        if ($in.data('cp-hora')) { return; }
        $in.data('cp-hora', true);
        var etiqueta = $in.attr('aria-label') || 'Hora';
        var $boton = $('<button type="button" class="cp-control cp-cal-boton cp-hora-boton" aria-haspopup="dialog">').attr('title', $in.attr('title') || etiqueta);
        var $panel = $('<div class="cp-cal cp-hora" role="dialog" hidden>').attr('aria-label', etiqueta);
        var $cajaH = $('<button type="button" class="cp-hora-caja" data-modo="h" aria-label="Hora">');
        var $cajaM = $('<button type="button" class="cp-hora-caja" data-modo="m" aria-label="Minutos">');
        var $am = $('<button type="button" data-p="am">').text('a. m.'), $pm = $('<button type="button" data-p="pm">').text('p. m.');
        var $esfera = $('<div class="cp-hora-esfera">'), $aguja = $('<span class="cp-hora-aguja">');
        $panel.append(
            $('<small class="cp-hora-titulo">').text('Elige la hora'),
            $('<div class="cp-hora-cuerpo">').append(
                $('<div class="cp-hora-izq">').append(
                    $('<div class="cp-hora-cajas">').append($cajaH, $('<span class="cp-hora-dos">').text(':'), $cajaM),
                    $('<div class="cp-hora-ampm">').append($am, $pm)),
                $esfera.append($aguja, $('<span class="cp-hora-centro">'))),
            $('<div class="cp-cal-pie">').append(
                $('<button type="button" data-accion="borrar">').text('Borrar'),
                $('<span>').append($('<button type="button" data-accion="cancelar">').text('Cancelar'), $('<button type="button" data-accion="listo">').text('Aceptar'))));
        $in.attr('type', 'hidden').after($boton, $panel);
        $in.parent().addClass('cp-cal-contenedor');

        var t = null, modo = 'h';   /* t = {h: 1-12, m: 0-59, p: 'am'|'pm'} mientras está abierto */
        function leer() {
            var r = /^(\d{2}):(\d{2})/.exec($in.val() || '');
            if (!r) { return null; }
            var hh = Number(r[1]);
            return { h: hh % 12 || 12, m: Number(r[2]), p: hh < 12 ? 'am' : 'pm' };
        }
        function dos(n) { return ('0' + n).slice(-2); }
        function mostrarValor() {
            var x = leer();
            $boton.text(x ? x.h + ':' + dos(x.m) + (x.p === 'am' ? ' a. m.' : ' p. m.') : 'Sin hora').toggleClass('vacio', !x);
        }
        /* Números de la carátula: 12 posiciones (horas 1-12 o minutos 00-55) */
        function pintar() {
            $cajaH.text(dos(t.h)).toggleClass('activa', modo === 'h');
            $cajaM.text(dos(t.m)).toggleClass('activa', modo === 'm');
            $am.toggleClass('elegido', t.p === 'am'); $pm.toggleClass('elegido', t.p === 'pm');
            $esfera.find('.cp-hora-num').remove();
            var actual = modo === 'h' ? t.h % 12 : t.m;
            for (var i = 0; i < 12; i++) {
                var valor = modo === 'h' ? (i || 12) : i * 5, ang = i * 30 * Math.PI / 180;
                $esfera.append($('<button type="button" class="cp-hora-num">').text(modo === 'h' ? valor : dos(valor))
                    .attr('data-v', valor).toggleClass('elegido', (modo === 'h' ? valor % 12 : valor) === actual)
                    .css({ left: (50 + 40 * Math.sin(ang)) + '%', top: (50 - 40 * Math.cos(ang)) + '%' }));
            }
            var grados = modo === 'h' ? (t.h % 12) * 30 : t.m * 6;
            $aguja.css('transform', 'rotate(' + grados + 'deg)');
        }
        function abrir() {
            t = leer() || { h: 8, m: 0, p: 'am' };
            modo = 'h'; pintar();
            if (flotar($boton, $panel)) { $cajaH[0].focus({ preventScroll: true }); return; }
            $panel.removeClass('arriba izquierda').prop('hidden', false);
            if ($panel[0].getBoundingClientRect().left < 8) { $panel.addClass('izquierda'); }
            var caja = $boton[0].getBoundingClientRect(), alto = $panel.outerHeight() + 8;
            if (window.innerHeight - caja.bottom < alto && caja.top >= alto) { $panel.addClass('arriba'); }
            $cajaH.trigger('focus');
        }
        function cerrar() { $panel.prop('hidden', true); $boton.trigger('focus'); }
        function fijar(v) {
            if (modo === 'h') { t.h = v; modo = 'm'; } else { t.m = v; }
            pintar();
        }
        /* Clic en cualquier punto de la carátula: el ángulo da la hora o el minuto exacto */
        $esfera.on('click', function (e) {
            var r = this.getBoundingClientRect();
            var x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2;
            if (Math.sqrt(x * x + y * y) < 14) { return; }
            var ang = (Math.atan2(x, -y) * 180 / Math.PI + 360) % 360;
            fijar(modo === 'h' ? (Math.round(ang / 30) % 12 || 12) : Math.round(ang / 6) % 60);
        });
        $panel.on('click', '.cp-hora-caja', function () { modo = $(this).attr('data-modo'); pintar(); });
        $panel.on('click', '[data-p]', function () { t.p = $(this).attr('data-p'); pintar(); });
        $panel.on('click', '[data-accion="listo"]', function () {
            $in.val(dos((t.h % 12) + (t.p === 'pm' ? 12 : 0)) + ':' + dos(t.m)).trigger('change');
            mostrarValor(); cerrar();
        });
        $panel.on('click', '[data-accion="cancelar"]', cerrar);
        $panel.on('click', '[data-accion="borrar"]', function () { $in.val('').trigger('change'); mostrarValor(); cerrar(); });
        $panel.on('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); cerrar(); } });
        $boton.on('click', function () { if ($panel.prop('hidden')) { abrir(); } else { cerrar(); } });
        $(document).on('mousedown', function (e) {
            if (!$panel.prop('hidden') && !$(e.target).closest($panel.add($boton)).length) { $panel.prop('hidden', true); }
        });
        $in.on('cp-fecha', mostrarValor);
        mostrarValor();
    }

    $(function () { $('input[type="time"]').each(function () { selectorHora(this); }); });

    /* ---------- Selector de archivo con vista previa ----------
       <input type="file" data-cp-archivo data-texto="Factura o comprobante" data-ayuda="PDF o foto · máx. 5 MB">
       Cuadro para elegir o arrastrar, miniatura (imagen) o ficha (PDF, Word...) y "Ver en grande". */
    var ICO_SUBIR = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>';
    function verGrande(f, url) {
        var $d = $('#cp_visor');
        if (!$d.length) {
            $d = $('<dialog class="cp-dialogo cp-dialogo-ancho cp-visor" id="cp_visor" aria-label="Vista previa">').append(
                $('<header>').append($('<h2>'), $('<button type="button" class="cp-dialogo-x" aria-label="Cerrar">').text('×').on('click', function () { $d[0].close(); })),
                $('<div class="cp-dialogo-cuerpo cp-visor-cuerpo">')).appendTo('body');
            $d.on('close', function () { $d.find('.cp-visor-cuerpo').empty(); });
        }
        $d.find('h2').text(f.name);
        var $c = $d.find('.cp-visor-cuerpo').empty();
        if (/^image\//.test(f.type)) { $c.append($('<img>').attr({ src: url, alt: f.name })); }
        else if (f.type === 'application/pdf') { $c.append($('<iframe>').attr({ src: url, title: f.name })); }
        else { $c.append($('<p class="cp-vacio">').text('Este tipo de archivo no tiene vista previa aquí. Se subirá tal cual: ' + f.name)); }
        $d[0].showModal();
    }
    function archivo(input) {
        var $in = $(input);
        if ($in.data('cp-archivo-listo')) { return; }
        $in.data('cp-archivo-listo', true).addClass('cp-oculto');
        if (!input.id) { input.id = 'cp_arch_' + Math.random().toString(36).slice(2, 8); }
        var url = null;
        var $zona = $('<label class="cp-adjuntos cp-subir-zona">').attr('for', input.id).append(
            $('<span class="cp-adjuntos-ico">').html(ICO_SUBIR),
            $('<span class="cp-adjuntos-txt">').append($('<strong>').text($in.attr('data-texto') || 'Elige o arrastra el archivo aquí'),
                $('<small>').text($in.attr('data-ayuda') || 'PDF o foto · máx. 5 MB')),
            $('<span class="cp-btn cp-btn-borde cp-btn-chico">').text('Elegir archivo'));
        var $prev = $('<div class="cp-subir-prev" hidden>');
        $in.after($zona, $prev);
        function pintar() {
            if (url) { URL.revokeObjectURL(url); url = null; }
            var f = input.files && input.files[0];
            $zona.prop('hidden', !!f); $prev.prop('hidden', !f).empty();
            if (!f) { return; }
            url = URL.createObjectURL(f);
            var e = String(f.name.split('.').pop() || '').toUpperCase().slice(0, 4);
            var $mini = /^image\//.test(f.type) ? $('<img class="cp-subir-mini" alt="">').attr('src', url) : $('<span class="cp-subir-mini cp-subir-ext">').text(e);
            $prev.append($mini,
                $('<span class="cp-subir-info">').append($('<strong>').text(f.name), $('<small>').text(f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB')),
                $('<span class="cp-subir-acc">').append(
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').text('Ver en grande').on('click', function () { verGrande(f, url); }),
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico">').text('Cambiar').on('click', function () { input.click(); }),
                    $('<button type="button" class="cp-btn cp-btn-borde cp-btn-chico cp-btn-peligro" aria-label="Quitar archivo">').text('Quitar').on('click', function () { input.value = ''; pintar(); })));
        }
        $in.on('change', pintar);
        $zona.on('dragover', function (ev) { ev.preventDefault(); $zona.addClass('cp-arrastrando'); })
             .on('dragleave drop', function () { $zona.removeClass('cp-arrastrando'); })
             .on('drop', function (ev) { ev.preventDefault(); var fs = ev.originalEvent.dataTransfer.files; if (fs.length) { input.files = fs; pintar(); } });
        $in.closest('form').on('reset', function () { setTimeout(pintar, 0); });
    }
    $(function () { $('input[type="file"][data-cp-archivo]').each(function () { archivo(this); }); });

    /* ---------- Excel (.xlsx real, sin librerías) ----------
       Copeba.excel('reporte.xlsx', 'Hoja', [['Título'], ['Columna', 'Valor'], ['A', 12.5]])
       Números van como número; lo demás como texto. Primera columna más ancha. */
    var CRC = null;
    function crc32(b) {
        if (!CRC) { CRC = []; for (var n = 0; n < 256; n++) { var c = n; for (var k = 0; k < 8; k++) { c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; } CRC[n] = c >>> 0; } }
        var x = 0xFFFFFFFF; for (var i = 0; i < b.length; i++) { x = CRC[(x ^ b[i]) & 0xFF] ^ (x >>> 8); } return (x ^ 0xFFFFFFFF) >>> 0;
    }
    function zip(archivos) {   /* [{nombre, texto}] -> Blob ZIP sin compresión */
        var enc = new TextEncoder(), partes = [], central = [], pos = 0;
        function u16(v) { return [v & 255, (v >> 8) & 255]; }
        function u32(v) { return [v & 255, (v >> 8) & 255, (v >> 16) & 255, (v >>> 24) & 255]; }
        archivos.forEach(function (a) {
            var nom = enc.encode(a.nombre), dat = enc.encode(a.texto), crc = crc32(dat);
            var com = [].concat(u16(20), u16(0x0800), u16(0), u16(0), u16(0x21), u32(crc), u32(dat.length), u32(dat.length), u16(nom.length), u16(0));
            var loc = new Uint8Array([0x50, 0x4b, 3, 4].concat(com));
            partes.push(loc, nom, dat);
            central.push(new Uint8Array([0x50, 0x4b, 1, 2].concat(u16(20), com, u16(0), u16(0), u16(0), u32(0), u32(pos))), nom);
            pos += loc.length + nom.length + dat.length;
        });
        var tam = central.reduce(function (s, p) { return s + p.length; }, 0);
        var fin = new Uint8Array([0x50, 0x4b, 5, 6, 0, 0, 0, 0].concat(u16(archivos.length), u16(archivos.length), u32(tam), u32(pos), u16(0)));
        return new Blob(partes.concat(central, [fin]), { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    }
    function excel(nombre, hoja, filas) {
        var x = function (v) { return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, ''); };
        var col = function (i) { var s = ''; i++; while (i) { var m = (i - 1) % 26; s = String.fromCharCode(65 + m) + s; i = Math.floor((i - 1) / 26); } return s; };
        var datos = filas.map(function (f, r) {
            return '<row r="' + (r + 1) + '">' + f.map(function (v, c) {
                var ref = col(c) + (r + 1);
                if (v === null || v === undefined || v === '') { return ''; }
                if (typeof v === 'number' || (/^-?\d+(\.\d+)?$/.test(String(v)) && String(v).length < 15 && !/^0\d/.test(String(v)))) { return '<c r="' + ref + '"><v>' + Number(v) + '</v></c>'; }
                return '<c r="' + ref + '" t="inlineStr"' + (r === 0 ? ' s="1"' : '') + '><is><t xml:space="preserve">' + x(v) + '</t></is></c>';
            }).join('') + '</row>';
        }).join('');
        var cab = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        var blob = zip([
            { nombre: '[Content_Types].xml', texto: cab + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' },
            { nombre: '_rels/.rels', texto: cab + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
            { nombre: 'xl/workbook.xml', texto: cab + '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' + x(String(hoja).slice(0, 31)) + '" sheetId="1" r:id="rId1"/></sheets></workbook>' },
            { nombre: 'xl/_rels/workbook.xml.rels', texto: cab + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' },
            { nombre: 'xl/styles.xml', texto: cab + '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="12"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>' },
            { nombre: 'xl/worksheets/sheet1.xml', texto: cab + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="42" customWidth="1"/><col min="2" max="8" width="16" customWidth="1"/></cols><sheetData>' + datos + '</sheetData></worksheet>' }
        ]);
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob); a.download = nombre;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
    }

    /* ---------- Resumen de un ticket en ventana ----------
       Copeba.resumenTicket(id) muestra lo esencial sin salir de la pantalla; "Ver detalles"
       lleva a la página completa. Cualquier ojo (a.cp-ver) que apunte a DetalleTicket lo usa
       solo; Ctrl+clic o clic central siguen abriendo la página completa en otra pestaña. */
    var resumenActual = 0;
    function resumenTicket(id) {
        id = Number(id);
        if (!id) { return; }
        resumenActual = id;
        var d = document.getElementById('dlg_resumen_ticket');
        if (!d) {
            $('body').append(
                '<dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_resumen_ticket" aria-labelledby="rt_titulo">' +
                '<header><h2 id="rt_titulo"></h2><p id="rt_folio" class="cp-mono"></p></header>' +
                '<div class="cp-dialogo-cuerpo"><dl class="cp-resumen-datos" id="rt_datos"></dl>' +
                '<h3 class="cp-resumen-sub">Descripción</h3><div class="cp-resumen-texto" id="rt_descripcion"></div></div>' +
                '<footer><button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cerrar</button>' +
                '<a class="cp-btn cp-btn-primario" id="rt_ir" href="#">Ver detalles</a></footer></dialog>');
            d = document.getElementById('dlg_resumen_ticket');
            $(d).on('click', '[data-cerrar]', function () { d.close(); });
        }
        var ruta = '../DetalleTicket/?ID=' + encodeURIComponent(id);
        $('#rt_titulo').text('Ticket ' + folio(id));
        $('#rt_folio').text(folio(id));
        $('#rt_datos').empty();
        $('#rt_descripcion').text('Cargando…').addClass('cp-suave');
        $('#rt_ir').attr('href', ruta);
        dialogo('dlg_resumen_ticket');

        $.post('../../controller/ticket.php?op=detalle', { tick_id: id }).done(function (r) {
            if (resumenActual !== id) { return; }               /* ya se abrió otro */
            r = leer(r);
            var t = r && r.ticket;
            if (!t) { $('#rt_descripcion').text('No se pudo cargar el ticket.'); return; }
            var vencido = t.estado !== 'Cerrado' && r.ahora && t.sla_limite && r.ahora > t.sla_limite;
            $('#rt_titulo').text(t.titulo);
            var $d = $('#rt_datos').empty();
            function dato(nombre, valor) { $d.append($('<dt>').text(nombre), $('<dd>').append(valor)); }
            dato('Estado', estado(t.estado, vencido));
            dato('Urgencia', $('<span class="cp-prioridad">').addClass('p' + t.prio_id).text(t.prioridad));
            dato('Categoría', document.createTextNode(t.categoria || '—'));
            dato('Solicitante', $('<span>').text(t.solicitante || '—')
                .append(t.solicitante_usuario ? $('<span class="cp-usuario-acceso">').text(t.solicitante_usuario) : null));
            if (t.creado_por) { dato('Creado por', document.createTextNode(t.creado_por)); }
            dato('Técnico', document.createTextNode(t.asignado || 'Sin asignar'));
            dato('Creado', document.createTextNode(fecha(t.fecha) + ' ' + hora(t.fecha)));
            $('#rt_descripcion').removeClass('cp-suave').html(t.html || '');   /* filtrado por html_limpio() en el servidor */
        }).fail(function (x) {
            if (resumenActual !== id) { return; }
            $('#rt_descripcion').text((leer(x.responseText) || {}).message || 'No se pudo cargar el ticket.');
        });
    }
    $(document).on('click', 'a.cp-ver[href*="DetalleTicket/?ID="]', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) { return; }
        var m = /[?&]ID=(\d+)/.exec(this.getAttribute('href') || '');
        if (!m) { return; }
        e.preventDefault();
        resumenTicket(m[1]);
    });

    /* Select2 en español en todas las pantallas (por defecto trae los textos en inglés) */
    if ($.fn.select2 && $.fn.select2.defaults) {
        $.fn.select2.defaults.set('language', {
            noResults: function () { return 'Sin resultados'; },
            searching: function () { return 'Buscando…'; },
            loadingMore: function () { return 'Cargando más resultados…'; },
            errorLoading: function () { return 'No se pudieron cargar los resultados'; },
            removeAllItems: function () { return 'Quitar todos'; },
            removeItem: function () { return 'Quitar'; },
            search: function () { return 'Buscar'; },
            inputTooShort: function (a) { var n = a.minimum - a.input.length; return 'Escribe ' + n + ' letra' + (n === 1 ? '' : 's') + ' más'; },
            inputTooLong: function (a) { var n = a.input.length - a.maximum; return 'Borra ' + n + ' letra' + (n === 1 ? '' : 's'); },
            maximumSelected: function (a) { return 'Solo puedes elegir ' + a.maximum + ' elemento' + (a.maximum === 1 ? '' : 's'); }
        });
    }

    return {
        exito: exito, aviso: aviso, error: error, confirmar: confirmar, pedirTexto: pedirTexto, dialogo: dialogo,
        leer: leer, enviar: enviar,
        editor: editor, calendario: calendario, selectorHora: selectorHora, paginar: paginar, excel: excel, archivo: archivo,
        param: param, folio: folio, fecha: fecha, hora: hora, iniciales: iniciales, estado: estado,
        resumenTicket: resumenTicket
    };
})(jQuery);
