<?php
    /* Menú lateral común según el rol. Ocultar opciones es solo comodidad:
       cada vista y cada controlador comprueban el permiso en el servidor. */
    /* Grupos desplegables: así el menú no se queda sin espacio al crecer.
       Un grupo con una sola opción visible se muestra como opción suelta. */
    $menu = array(
        array("dir" => "Home", "texto" => "Inicio", "icono" => "inicio", "roles" => ROLES_VALIDOS),
        array("grupo" => "Gestión", "icono" => "tareas", "opciones" => array(
            array("dir" => "NuevoTicket",     "texto" => "Nuevo ticket", "icono" => "nuevo",    "roles" => ROLES_VALIDOS),
            array("dir" => "ConsultarTicket", "texto" => "Tickets",      "icono" => "ticket",   "roles" => ROLES_VALIDOS),
            array("dir" => "Tareas",          "texto" => "Tareas",       "icono" => "tareas",   "roles" => ROLES_VALIDOS),
            array("dir" => "Planificacion",   "texto" => "Planificación", "icono" => "calendario", "roles" => ROLES_VALIDOS),
        )),
        array("grupo" => "Recursos", "icono" => "bodega", "opciones" => array(
            array("dir" => "Documentos",      "texto" => "Documentos",   "icono" => "adjunto",  "permiso" => "puede_usar_documentos"),
            array("dir" => "Compras",         "texto" => gestiona_compras() ? "Compras" : "Mis solicitudes", "icono" => "compras", "roles" => ROLES_VALIDOS),
            array("dir" => "Bodega",          "texto" => "Bodega",       "icono" => "bodega",   "permiso" => "maneja_bodega"),
        )),
        /* Mercadeo: el equipo solo lo ve quien gestiona Mercadeo; Solicitudes, además Atención al Asociado y quienes dan visto bueno */
        array("grupo" => "Mercadeo", "icono" => "megafono", "opciones" => array(
            array("dir" => "Bocinas",         "texto" => "Bocinas",      "icono" => "bocina",    "permiso" => "gestiona_mercadeo"),
            array("dir" => "Carrileras",      "texto" => "Carrileras",   "icono" => "carrilera", "permiso" => "gestiona_mercadeo"),
            array("dir" => "Toldos",          "texto" => "Toldos",       "icono" => "toldo",     "permiso" => "gestiona_mercadeo"),
            array("dir" => "SolicitudesMercadeo", "texto" => "Solicitudes", "suelto" => "Solicitudes a Mercadeo", "icono" => "solicitud", "permiso" => "entra_mercadeo"),
            array("dir" => "AgendaPromotores", "texto" => "Agenda de promotores", "icono" => "calendario", "permiso" => "ve_agenda_promotores"),
        )),
        array("grupo" => "Control", "icono" => "reportes", "opciones" => array(
            array("dir" => "Reportes",        "texto" => "Reportes",     "icono" => "reportes", "reportes" => true),
            array("dir" => "ControlUsuarios", "texto" => "Cuentas",      "icono" => "llave",    "soporte" => true),
            array("dir" => "Bitacora",        "texto" => "Bitácora",     "icono" => "bitacora", "permiso" => "puede_ver_bitacora"),
        )),
        array("grupo" => "Administración", "icono" => "usuarios", "opciones" => array(
            array("dir" => "MntUsuario",      "texto" => "Usuarios",     "icono" => "usuarios", "roles" => array(ROL_ADMIN)),
            array("dir" => "MntArea",         "texto" => "Áreas y sedes", "icono" => "areas",   "roles" => array(ROL_ADMIN)),
            array("dir" => "Permisos",        "texto" => "Permisos",     "icono" => "candado",  "roles" => array(ROL_ADMIN)),
        )),
    );
    function nav_visible($o){
        if (isset($o["permiso"])){ return (bool)call_user_func($o["permiso"]); }
        if (isset($o["reportes"])){ return puede_ver_reportes(); }
        if (isset($o["soporte"])){ return es_soporte(); }
        return in_array(rol_actual(), $o["roles"], true);
    }
    /* $suelto: la opción se muestra fuera de su grupo (usa "suelto" como texto si lo tiene) */
    function nav_enlace($o, $actual, $suelto = false){
        $activa = ($actual === $o["dir"]);
        $texto = ($suelto && isset($o["suelto"])) ? $o["suelto"] : $o["texto"];
        return '<a href="../'.e($o["dir"]).'/" class="'.($activa ? "activa" : "").'"'.($activa ? ' aria-current="page"' : "").'>'
              .icono($o["icono"]).'<span>'.e($texto).'</span></a>';
    }
    /* Carpeta de la pantalla actual, para marcar la opción activa */
    $pantalla_actual = basename(dirname($_SERVER["SCRIPT_NAME"] ?? ""));
    $nombre = trim(($_SESSION["usu_nom"] ?? "")." ".($_SESSION["usu_ape"] ?? ""));
    $iniciales = mb_strtoupper(mb_substr($_SESSION["usu_nom"] ?? "", 0, 1).mb_substr($_SESSION["usu_ape"] ?? "", 0, 1));
    /* Debajo del nombre: "Puesto · Área" (o el tipo de cuenta si aún no tiene área) */
    require_once(__DIR__."/../../models/Area.php");
    $subtitulo = (new Area())->resumen_usuario(usuario_actual_id());
    if (es_admin()) { $subtitulo = "Administrador del sistema"; }
    if ($subtitulo === "") { $subtitulo = rol_nombre(rol_actual()); }

?>
<aside class="cp-side" id="cp_side" aria-label="Menú principal">
    <a class="cp-side-marca" href="../Home/">
        <span class="cp-side-logo"><img class="cp-logo-claro" src="../../public/img/copeba/distintivo-copeba.png" alt=""><img class="cp-logo-oscuro" src="../../public/img/copeba/distintivo-copeba-oscuro.png" alt=""></span>
        <span>
            <strong>Copeba, R.L.</strong>
            <small>Sistema Interno</small>
        </span>
    </a>

    <nav class="cp-side-menu">
        <?php foreach ($menu as $m) {
            if (!isset($m["grupo"])) { if (nav_visible($m)) { echo nav_enlace($m, $pantalla_actual); } continue; }
            $visibles = array_values(array_filter($m["opciones"], "nav_visible"));
            if (!$visibles) { continue; }
            if (count($visibles) === 1) { echo nav_enlace($visibles[0], $pantalla_actual, true); continue; }
            $abierto = in_array($pantalla_actual, array_column($visibles, "dir"), true); ?>
        <details class="cp-side-grupo<?php echo $abierto ? " con-activa" : ""; ?>" data-grupo="<?php echo e($m["grupo"]); ?>"<?php echo $abierto ? " open" : ""; ?>>
            <summary><?php echo icono($m["icono"]); ?><span><?php echo e($m["grupo"]); ?></span><span class="cp-side-flecha" aria-hidden="true"></span></summary>
            <div class="cp-side-sub"><?php foreach ($visibles as $o) { echo nav_enlace($o, $pantalla_actual); } ?></div>
        </details>
        <?php } ?>
    </nav>

    <div class="cp-side-usuario">
        <!-- Toda la tarjeta lleva a "Mi perfil" (nombre, correo y contraseña) -->
        <a href="../MntPerfil/" class="cp-side-perfil<?php echo $pantalla_actual === "MntPerfil" ? " activa" : ""; ?>" title="Editar mi perfil">
            <span class="cp-avatar" aria-hidden="true"><?php if (foto_actual()) { ?><img src="<?php echo e(foto_actual()); ?>" alt=""><?php } else { echo e($iniciales ?: "?"); } ?></span>
            <span class="cp-side-usuario-txt">
                <strong><?php echo e($nombre); ?></strong>
                <small><?php echo e($subtitulo); ?></small>
            </span>
            <span class="cp-side-perfil-ico" aria-hidden="true"><?php echo icono("perfil", 18); ?></span>
        </a>
        <a href="../Logout/logout.php" class="cp-side-salir"><?php echo icono("salir", 16); ?><span>Cerrar sesión</span></a>
    </div>
</aside>
<div class="cp-side-fondo" id="cp_side_fondo"></div>
<script>
    /* Recuerda qué grupos dejó abiertos la persona (el de la pantalla actual siempre se abre) */
    (function () {
        var g = document.querySelectorAll('.cp-side-grupo'), guardado = {};
        try { guardado = JSON.parse(localStorage.getItem('cp_menu_grupos') || '{}'); } catch (e) { }
        g.forEach(function (d) {
            if (!d.classList.contains('con-activa') && guardado[d.dataset.grupo]) { d.open = true; }
            d.addEventListener('toggle', function () {
                guardado[d.dataset.grupo] = d.open;
                localStorage.setItem('cp_menu_grupos', JSON.stringify(guardado));
            });
        });
    })();
</script>
