<?php
    /* Agenda de promotores (Mercadeo).
       Las actividades donde asignaron a un promotor, día por día, con las columnas de la hoja de control.
       El promotor ve solo las suyas y anota cómo le fue (Estado y Observación sobre estado);
       Mercadeo (y su encargado) ve las de todos y puede filtrar por promotor. */
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
    if (!ve_agenda_promotores()){ auth_denegar(403, "vista", "La agenda es de los promotores y de Mercadeo."); }
    $todos = ve_agenda_de_todos();
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Agenda de promotores</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Mercadeo · Cooperativa Copeba, R.L.</small>
                    <h1><?php echo $todos ? "Agenda de promotores" : "Mi agenda de promotor"; ?></h1>
                </div>
            </header>

            <p class="cp-ayuda-caja"><?php echo $todos
                ? "Actividades donde se asignó a un promotor, día por día. Cada promotor anota en <b>Estado</b> cómo le fue."
                : "Las actividades donde te asignaron como promotor, día por día. Después de cada una, pulsa <b>Marcar</b> y anota cómo te fue."; ?></p>

            <div class="cp-ag-filtro">
                <?php if ($todos) { ?>
                <label for="ag_promotor">Promotor</label>
                <select class="cp-control" id="ag_promotor"><option value="">Todos los promotores</option></select>
                <?php } ?>
                <button type="button" class="cp-btn cp-btn-borde" id="btn_semana"><?php echo icono("descargar", 16, 2); ?> Descargar programación de la semana</button>
            </div>
            <div id="agenda"></div>
        </div>
    </div>

    <!-- El promotor anota cómo le fue -->
    <dialog class="cp-dialogo" id="dlg_marcar" aria-labelledby="dlg_mc_t">
        <form id="form_marcar" method="dialog" novalidate>
            <header><h2 id="dlg_mc_t">Estado de la actividad</h2><p id="mc_sub"></p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="mc_estado">Estado</label><select class="cp-control" id="mc_estado" name="estado"></select></div>
                <div class="cp-campo"><label for="mc_obs">Observación sobre estado</label><textarea class="cp-control" id="mc_obs" name="obs" maxlength="500" rows="3" placeholder="Ej. Asistieron unas 200 personas; se entregaron volantes"></textarea></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar</button>
            </footer>
        </form>
    </dialog>

    <!-- Programación semanal en PDF (formato "Mercadeo: Promoción y Publicidad") -->
    <dialog class="cp-dialogo" id="dlg_semana" aria-labelledby="dlg_sm_t">
        <form id="form_semana" method="dialog" novalidate>
            <header><h2 id="dlg_sm_t">Descargar programación</h2><p>De lunes a domingo, en PDF.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="sm_dia">Un día de la semana</label><input type="date" id="sm_dia" name="semana"></div>
                <p class="cp-suave" id="sm_quien"></p>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Descargar</button>
            </footer>
        </form>
    </dialog>

    <?php require_once("../MainJs/js.php");?>
    <script src="agenda.js?v=<?php echo filemtime(__DIR__."/agenda.js"); ?>"></script>
</body>
</html>
