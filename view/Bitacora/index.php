<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
    if (!tiene_permiso("bitacora_ver")){ auth_denegar(403, "vista", "No tienes permiso para ver la bitácora."); }
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Bitácora</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Solo Informática · Cooperativa Copeba, R.L.</small>
                    <h1>Bitácora de acciones</h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <label class="cp-suave" style="font-size:13px">Desde <input type="date" class="cp-control" id="desde"></label>
                    <label class="cp-suave" style="font-size:13px">Hasta <input type="date" class="cp-control" id="hasta"></label>
                </div>
            </header>
            <p class="cp-ayuda-caja">Lo importante: intentos de acceso fallidos, contraseñas, permisos, documentos, bodega, compras y conexiones remotas. No registra búsquedas ni inicios de sesión correctos.</p>
            <div id="lista"></div>
        </div>
    </div>

    <?php require_once("../MainJs/js.php");?>
    <script src="bitacora.js?v=<?php echo filemtime(__DIR__."/bitacora.js"); ?>"></script>
</body>
</html>
