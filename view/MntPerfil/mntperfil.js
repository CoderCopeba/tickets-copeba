/* Mi perfil: identidad y foto, contacto, apariencia y contraseña.
   El servidor toma el id de la sesión: cada persona solo cambia lo suyo. */
var PERFIL = '../../controller/perfil.php?op=';
var MIN_PASS = parseInt($('script[data-pass-minimo]').data('pass-minimo'), 10) || 8;
var datos = {};

$(function () {
    cargar();

    /* ----- Identidad ----- */
    $('#frm_identidad').on('submit', function (e) {
        e.preventDefault();
        Copeba.enviar(PERFIL + 'identidad', { nom_pref: $('#pf_nom_pref').val() }, 'No se pudo guardar.')
            .done(function () { Copeba.exito('Identidad guardada.'); });
    });

    /* ----- Foto ----- */
    $('#pf_foto').on('change', function () {
        var archivo = this.files[0];
        this.value = '';
        if (!archivo) { return; }
        if (!/^image\/(jpeg|png)$/.test(archivo.type)) { Copeba.aviso('Elige una imagen JPG o PNG.'); return; }
        if (archivo.size > 2 * 1024 * 1024) { Copeba.aviso('La imagen pesa más de 2 MB.'); return; }
        var fd = new FormData();
        fd.append('foto', archivo);
        Copeba.enviar(PERFIL + 'foto_subir', fd, 'No se pudo subir la foto.').done(function (r) {
            datos.foto = (Copeba.leer(r) || {}).foto;
            pintarAvatar();
            Copeba.exito('Foto actualizada.');
        });
    });
    $('#pf_quitar_foto').on('click', function () {
        Copeba.enviar(PERFIL + 'foto_quitar', {}, 'No se pudo quitar la foto.').done(function () {
            datos.foto = null;
            pintarAvatar();
            Copeba.exito('Foto quitada.');
        });
    });

    /* ----- Contacto ----- */
    $('#frm_contacto').on('submit', function (e) {
        e.preventDefault();
        var correo = $.trim($('#pf_correo_personal').val());
        if (correo && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) { Copeba.aviso('Escribe un correo personal válido.'); return; }
        Copeba.enviar(PERFIL + 'contacto', { correo_personal: correo, telefono: $.trim($('#pf_telefono').val()) }, 'No se pudo guardar.')
            .done(function () { Copeba.exito('Contacto guardado.'); });
    });

    /* ----- Apariencia: el tema se ve al instante; se guarda con el botón ----- */
    $('#frm_apariencia').on('change', 'input[name="tema"]', function () {
        aplicarTema(this.value);
    });
    $('#frm_apariencia').on('submit', function (e) {
        e.preventDefault();
        var tema = $('input[name="tema"]:checked').val() || 'claro';
        Copeba.enviar(PERFIL + 'apariencia', { tema: tema, inicio: $('#pf_inicio').val() }, 'No se pudo guardar.')
            .done(function () { datos.tema = tema; Copeba.exito('Apariencia guardada.'); });
    });

    /* ----- Contraseña (misma operación de siempre: exige la actual) ----- */
    $('#frm_pass').on('submit', function (e) {
        e.preventDefault();
        var actual = $('#pf_pass_actual').val(), nueva = $('#pf_pass_nueva').val(), repetir = $('#pf_pass_repetir').val();
        if (!actual || !nueva || !repetir) { Copeba.aviso('Completa los tres campos.'); return; }
        if (nueva.length < MIN_PASS) { Copeba.aviso('La nueva contraseña debe tener al menos ' + MIN_PASS + ' caracteres.'); return; }
        if (nueva !== repetir) { Copeba.aviso('Las contraseñas nuevas no coinciden.'); return; }
        Copeba.enviar('../../controller/usuario.php?op=password', { usu_pass_actual: actual, usu_pass: nueva }, 'No se pudo actualizar.')
            .done(function () {
                $('#frm_pass input').val('');
                Copeba.exito('Contraseña actualizada.');
            });
    });
});

/* Al salir sin guardar, se vuelve al tema guardado */
$(window).on('pagehide', function () {
    if (datos.tema) { aplicarTema(datos.tema); }
});

function cargar() {
    $.post(PERFIL + 'ver').done(function (r) {
        datos = Copeba.leer(r) || {};
        $('#pf_nombre').text(datos.nombre || '');
        $('#pf_usuario').text(datos.usuario || '');
        $('#pf_nom_pref').val(datos.nom_pref || '');
        $('#pf_correo').text(datos.correo || '');
        $('#pf_correo_personal').val(datos.correo_personal || '');
        $('#pf_telefono').val(datos.telefono || '');
        $('input[name="tema"][value="' + (/^(oscuro|azul|morado|oceano|blanco)$/.test(datos.tema) ? datos.tema : 'claro') + '"]').prop('checked', true);
        var $s = $('#pf_inicio').empty();
        $.each(datos.inicios || {}, function (dir, texto) { $s.append($('<option>').val(dir).text(texto)); });
        $s.val(datos.inicio || 'Home');
        pintarAvatar();
    }).fail(function () { Copeba.error('No se pudo cargar tu perfil.'); });
}

function pintarAvatar() {
    var $a = $('#pf_avatar').empty();
    if (datos.foto) {
        $a.append($('<img alt="">').attr('src', datos.foto));
    } else {
        $a.text(Copeba.iniciales(datos.nombre || ''));
    }
    $('#pf_quitar_foto').prop('hidden', !datos.foto);
    /* La tarjeta del menú también */
    var $m = $('.cp-side-perfil .cp-avatar').empty();
    if (datos.foto) { $m.append($('<img alt="">').attr('src', datos.foto)); } else { $m.text(Copeba.iniciales(datos.nombre || '')); }
}

/* Vista previa del tema: paleta (data-tema) y reglas comunes de los oscuros (data-oscuro) */
function aplicarTema(tema) {
    var h = document.documentElement;
    h.setAttribute('data-tema', tema);
    if (tema === 'claro' || tema === 'blanco') { h.removeAttribute('data-oscuro'); } else { h.setAttribute('data-oscuro', ''); }
}
