/* Crear contraseña (primer ingreso con contraseña temporal) */
(function () {
    var MIN = parseInt(document.getElementById('frm_pass').getAttribute('data-min'), 10) || 8;
    var nueva = document.getElementById('pass_nueva');
    var repetir = document.getElementById('pass_repetir');
    var alerta = document.getElementById('alerta');
    var boton = document.getElementById('btn_guardar');

    function revisar() {
        var largo = nueva.value.length >= MIN;
        var igual = nueva.value !== '' && nueva.value === repetir.value;
        document.querySelector('[data-regla="largo"]').classList.toggle('ok', largo);
        document.querySelector('[data-regla="igual"]').classList.toggle('ok', igual);
        return largo && igual;
    }
    function mostrar(texto) { alerta.textContent = texto; alerta.hidden = false; }

    /* Ojo: mostrar u ocultar lo que se escribe */
    document.querySelectorAll('[data-ver]').forEach(function (b) {
        b.addEventListener('click', function () {
            var i = document.getElementById(b.getAttribute('data-ver'));
            var ver = i.type === 'password';
            i.type = ver ? 'text' : 'password';
            b.setAttribute('aria-pressed', ver ? 'true' : 'false');
            b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
            b.style.color = ver ? 'var(--verde-oscuro)' : '';
            i.focus();
        });
    });
    nueva.addEventListener('input', revisar);
    repetir.addEventListener('input', revisar);

    document.getElementById('frm_pass').addEventListener('submit', function (e) {
        e.preventDefault();
        alerta.hidden = true;
        if (!revisar()) {
            mostrar(nueva.value.length < MIN ? 'La contraseña debe tener al menos ' + MIN + ' caracteres.' : 'Las dos contraseñas no coinciden.');
            return;
        }
        boton.disabled = true;
        var datos = new FormData();
        datos.append('pass_nueva', nueva.value);
        datos.append('pass_repetir', repetir.value);
        fetch('../../controller/cuenta.php?op=crear_pass', {
            method: 'POST',
            body: datos,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
        }).then(function (r) { return r.json(); }).then(function (r) {
            if (r && r.status === 'ok') { window.location.href = '../Home/'; return; }
            mostrar((r && r.message) || 'No se pudo guardar la contraseña.');
            boton.disabled = false;
        }).catch(function () {
            mostrar('No se pudo conectar. Inténtalo de nuevo.');
            boton.disabled = false;
        });
    });
})();
