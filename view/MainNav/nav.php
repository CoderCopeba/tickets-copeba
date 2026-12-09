<?php
    /* Menú lateral común según el rol. Ocultar opciones es solo comodidad:
       cada vista y cada controlador comprueban el permiso en el servidor. */
    $menu = array(
        array("dir" => "Home",            "texto" => "Inicio",       "icono" => "inicio",   "roles" => ROLES_VALIDOS),
        array("dir" => "NuevoTicket",     "texto" => "Nuevo ticket", "icono" => "nuevo",    "roles" => ROLES_VALIDOS),
        array("dir" => "ConsultarTicket", "texto" => "Tickets",      "icono" => "ticket",  "roles" => ROLES_VALIDOS),
        array("dir" => "Tareas",          "texto" => "Tareas",       "icono" => "tareas",   "roles" => ROLES_VALIDOS),
        array("dir" => "Planificacion",   "texto" => "Planificación", "icono" => "calendario", "roles" => ROLES_VALIDOS),
        array("dir" => "Documentos",      "texto" => "Documentos",   "icono" => "adjunto",  "roles" => ROLES_VALIDOS),
        array("dir" => "Compras",         "texto" => "Compras",      "icono" => "compras",  "roles" => ROLES_VALIDOS),
        array("dir" => "Bodega",          "texto" => "Bodega",       "icono" => "bodega",   "permiso" => "maneja_bodega"),
        array("dir" => "Reportes",        "texto" => "Reportes",     "icono" => "reportes", "reportes" => true),
        array("dir" => "ControlUsuarios", "texto" => "Cuentas",      "icono" => "llave",    "soporte" => true),
        array("dir" => "Bitacora",        "texto" => "Bitácora",     "icono" => "bitacora", "permiso" => "puede_ver_bitacora"),
        array("dir" => "MntUsuario",      "texto" => "Usuarios",     "icono" => "usuarios", "roles" => array(ROL_ADMIN)),
        array("dir" => "MntArea",         "texto" => "Áreas y sedes", "icono" => "areas",    "roles" => array(ROL_ADMIN)),
        array("dir" => "Permisos",        "texto" => "Permisos",     "icono" => "llave",    "roles" => array(ROL_ADMIN)),
    );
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
        <?php foreach ($menu as $opcion) { if (isset($opcion["permiso"]) ? call_user_func($opcion["permiso"]) : (isset($opcion["reportes"]) ? puede_ver_reportes() : (isset($opcion["soporte"]) ? es_soporte() : in_array(rol_actual(), $opcion["roles"], true)))) {
            $activa = ($pantalla_actual === $opcion["dir"]); ?>
        <a href="../<?php echo e($opcion["dir"]); ?>/" class="<?php echo $activa ? "activa" : ""; ?>"<?php echo $activa ? ' aria-current="page"' : ""; ?>>
            <?php echo icono($opcion["icono"]); ?>
            <span><?php echo e($opcion["texto"]); ?></span>
        </a>
        <?php } } ?>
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
