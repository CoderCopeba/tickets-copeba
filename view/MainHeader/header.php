<!-- Barra superior: solo visible en celular/tableta (en computadora el menú lateral está fijo) -->
<header class="cp-topbar">
    <button type="button" class="cp-topbar-menu" id="cp_btn_menu" aria-controls="cp_side" aria-expanded="false" aria-label="Abrir menú">
        <?php echo icono("menu", 22, 2); ?>
    </button>
    <a href="../Home/" class="cp-topbar-logo"><img class="cp-logo-claro" src="../../public/img/copeba/logo-copeba.png" alt="Cooperativa Copeba, R.L."><img class="cp-logo-oscuro" src="../../public/img/copeba/logo-copeba-oscuro.png" alt="Cooperativa Copeba, R.L."></a>
</header>

<!-- Campanita de notificaciones (la llena public/js/copeba-avisos.js) -->
<div class="cp-campana-caja">
    <button type="button" class="cp-campana" id="cp_campana" aria-haspopup="true" aria-expanded="false" aria-label="Notificaciones">
        <?php echo icono("campana", 20, 1.9); ?>
        <span class="cp-campana-num" id="cp_campana_num" hidden>0</span>
    </button>
    <div class="cp-campana-panel" id="cp_campana_panel" hidden>
        <div class="cp-campana-cab">
            <strong>Notificaciones</strong>
            <span class="cp-campana-acc">
                <button type="button" class="cp-link-btn" id="cp_campana_sonido" title="Activar o silenciar el sonido de los avisos"></button>
                <button type="button" class="cp-link-btn" id="cp_campana_todas">Marcar todo como leído</button>
            </span>
        </div>
        <ul class="cp-campana-lista" id="cp_campana_lista"><li class="cp-campana-vacia">Cargando…</li></ul>
    </div>
</div>
<div class="cp-toasts" id="cp_toasts" aria-live="polite"></div>

<!-- Solo para decidir qué mostrar en pantalla; el servidor NO confía en estos valores -->
<input type="hidden" id="user_idx" value="<?php echo (int)usuario_actual_id(); ?>">
<input type="hidden" id="soporte_idx" value="<?php echo es_soporte() ? 1 : 0; ?>">
<input type="hidden" id="admin_idx" value="<?php echo (es_admin() && !viendo_como()) ? 1 : 0; ?>">

<?php if (viendo_como()) { ?>
<!-- "Ver como": marco verde en toda la pantalla y aviso pequeño con la salida -->
<div class="cp-vercomo-marco" aria-hidden="true"></div>
<div class="cp-vercomo" role="status">
    <span>
        <?php echo icono("perfil", 15, 2); ?>
        Viendo como <strong><?php echo e(trim(($_SESSION["usu_nom"] ?? "")." ".($_SESSION["usu_ape"] ?? ""))); ?></strong>
        <small>Solo lectura · tú eres <?php echo e($_SESSION["ver_como_nombre"] ?? ""); ?></small>
    </span>
    <button type="button" class="cp-btn cp-btn-chico" id="cp_btn_volver">Volver a mi cuenta</button>
</div>
<?php } ?>
