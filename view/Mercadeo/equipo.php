<?php
    /* Pantalla compartida de equipo de Mercadeo. La incluyen view/Bocinas, view/Carrileras
       y view/Toldos después de definir MERCADEO_TIPO (así el menú marca la opción correcta).
       El inventario y los préstamos son los de Bodega (bodega de Mercadeo). */
    require_once("../../config/conexion.php");
    require_once(__DIR__."/../../models/Mercadeo.php");
    requiere_sesion("vista");
    if (!defined("MERCADEO_TIPO") || !isset(Mercadeo::TIPOS[MERCADEO_TIPO])){ auth_denegar(404, "vista", "Pantalla no encontrada."); }
    if (!gestiona_mercadeo()){ auth_denegar(403, "vista", "Solo el área de Mercadeo maneja este equipo. Para pedirlo prestado usa Solicitudes a Mercadeo."); }
    $titulo = Mercadeo::TIPOS[MERCADEO_TIPO][0];
    $palabra = Mercadeo::TIPOS[MERCADEO_TIPO][1];
    $ejemplo = array("bocinas" => "Bocina JBL PartyBox 310", "carrileras" => "Carrilera de 2 m", "toldos" => "Toldo 3×3 m azul")[MERCADEO_TIPO];
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · <?php echo e($titulo); ?></title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid" id="mer_equipo" data-tipo="<?php echo e(MERCADEO_TIPO); ?>" data-titulo="<?php echo e($titulo); ?>">
            <header class="cp-encabezado">
                <div>
                    <small>Mercadeo · Equipo para eventos</small>
                    <h1><?php echo e($titulo); ?></h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <a class="cp-btn cp-btn-borde" href="../SolicitudesMercadeo/"><?php echo icono("solicitud", 16, 2); ?> Solicitudes</a>
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_prestar"><?php echo icono("enviar", 16, 2); ?> Prestar</button>
                    <button type="button" class="cp-btn cp-btn-primario" id="btn_agregar"><?php echo icono("mas", 16, 2); ?> Agregar equipo</button>
                </div>
            </header>

            <section class="cp-kpis" id="kpis"></section>

            <nav class="cp-pestanas-pagina" id="pestanas" role="tablist">
                <button type="button" class="activa" data-vista="equipo">Equipo</button>
                <button type="button" data-vista="prestamos">Préstamos</button>
            </nav>
            <div data-panel="equipo" id="lista_equipo"></div>
            <div data-panel="prestamos" id="lista_prestamos" hidden></div>
        </div>
    </div>

    <!-- Agregar equipo: uno que ya existe o uno nuevo -->
    <dialog class="cp-dialogo" id="dlg_agregar" aria-labelledby="dlg_agregar_t">
        <form id="form_agregar" method="dialog" novalidate>
            <header><h2 id="dlg_agregar_t">Agregar <?php echo e(mb_strtolower($titulo)); ?></h2><p>Lo que entra al inventario de Mercadeo: compra, donación o existencia inicial.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="ag_art">Equipo</label><select class="cp-control" id="ag_art" name="art_id"></select></div>
                <div class="cp-campo" id="campo_nuevo"><label for="ag_nom">Nombre del equipo nuevo</label><input type="text" class="cp-control" id="ag_nom" name="art_nom" maxlength="150" placeholder="Ej. <?php echo e($ejemplo); ?>"><small class="cp-suave">Se guarda en Bodega (categoría Utilería) y debe empezar con «<?php echo e($palabra); ?>»; si no, se agrega solo.</small></div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="ag_cant">Cantidad</label><input type="number" class="cp-control" id="ag_cant" name="cantidad" min="1" step="1" value="1" required></div>
                    <div class="cp-campo"><label for="ag_motivo">De dónde viene</label><input type="text" class="cp-control" id="ag_motivo" name="motivo" maxlength="300" placeholder="Ej. Existencia inicial" required></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Agregar</button>
            </footer>
        </form>
    </dialog>

    <!-- Préstamo directo -->
    <dialog class="cp-dialogo" id="dlg_prestar" aria-labelledby="dlg_prestar_t">
        <form id="form_prestar" method="dialog" novalidate>
            <header><h2 id="dlg_prestar_t">Prestar <?php echo e(mb_strtolower($titulo)); ?></h2><p>Sale del inventario y queda pendiente hasta que vuelva. Si alguien lo pidió por Solicitudes, entrégalo desde ahí.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="pr_art">Equipo</label><select class="cp-control" id="pr_art" name="art_id" required></select></div>
                    <div class="cp-campo"><label for="pr_cant">Cantidad</label><input type="number" class="cp-control" id="pr_cant" name="cantidad" min="1" step="1" value="1" required></div>
                </div>
                <div class="cp-campo"><label for="pr_resp">Responsable (quien se lo lleva)</label><select class="cp-control" id="pr_resp" name="usu_resp" required></select></div>
                <div class="cp-campo"><label for="pr_evento">Evento o actividad</label><input type="text" class="cp-control" id="pr_evento" name="evento" maxlength="200" placeholder="Ej. Feria de ahorro en Soloma" required></div>
                <div class="cp-campo cp-campo-corto"><label for="pr_devolver">Devolver a más tardar</label><input type="date" id="pr_devolver" name="devolver"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Registrar préstamo</button>
            </footer>
        </form>
    </dialog>

    <!-- Conteo físico -->
    <dialog class="cp-dialogo" id="dlg_conteo" aria-labelledby="dlg_conteo_t">
        <form id="form_conteo" method="dialog" novalidate>
            <header><h2 id="dlg_conteo_t">Conteo físico</h2><p id="conteo_art"></p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="art_id" id="co_art">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="co_real">Disponibles contados (sin lo prestado)</label><input type="number" class="cp-control" id="co_real" name="real" min="0" step="1" required></div>
                    <div class="cp-campo"><label for="co_motivo">Motivo</label><input type="text" class="cp-control" id="co_motivo" name="motivo" maxlength="300" placeholder="Ej. Revisión de fin de mes" required></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar conteo</button>
            </footer>
        </form>
    </dialog>

    <?php require_once("../MainJs/js.php");?>
    <script src="../Mercadeo/equipo.js?v=<?php echo filemtime(__DIR__."/equipo.js"); ?>"></script>
</body>
</html>
