<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
    requiere_rol(array(ROL_ADMIN), "vista");
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Permisos</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Solo Administrador del sistema</small>
                    <h1>Permisos</h1>
                </div>
                <nav class="cp-pestanas-pagina cp-encabezado-acciones" id="vistas">
                    <button type="button" class="activa" data-vista="persona">Por persona</button>
                    <button type="button" data-vista="permiso">Quién tiene cada permiso</button>
                </nav>
            </header>

            <div class="cp-dos-paneles ancho-izq" data-panel="persona">
                <section class="cp-tarjeta cp-permiso-izq">
                    <div class="cp-panel cp-permiso-filtros">
                        <input type="search" class="cp-control" id="buscar" placeholder="Buscar persona o usuario…" aria-label="Buscar persona">
                        <div class="cp-campos-2">
                            <select class="cp-control" id="f_sede" aria-label="Filtrar por agencia o sede"></select>
                            <select class="cp-control" id="f_area" aria-label="Filtrar por área"></select>
                        </div>
                    </div>
                    <ul class="cp-sol-lista cp-permiso-personas" id="personas"></ul>
                </section>
                <section class="cp-tarjeta cp-panel" id="detalle">
                    <p class="cp-vacio">Elige una persona para ver y cambiar sus permisos.</p>
                </section>
            </div>

            <div class="cp-dos-paneles ancho-izq" data-panel="permiso" hidden>
                <section class="cp-tarjeta"><ul class="cp-sol-lista" id="permisos"></ul></section>
                <section class="cp-tarjeta cp-panel" id="quienes">
                    <p class="cp-vacio">Elige un permiso para ver quién lo tiene.</p>
                </section>
            </div>
        </div>
    </div>

    <?php require_once("../MainJs/js.php");?>
    <script src="permisos.js?v=<?php echo filemtime(__DIR__."/permisos.js"); ?>"></script>
</body>
</html>
