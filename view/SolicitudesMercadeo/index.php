<?php
    /* Solicitudes a Mercadeo.
       - Actividad: lo que pide una institución, persona o grupo de fuera. La registra Atención al
         Asociado con la carta en PDF; la aprueba el encargado de Mercadeo (en patrocinio, donación
         y presencia elige con permiso de qué usuario de Gerencia) o, en eso, también Administración.
       - Trabajo: pedido interno a Mercadeo (diseño, publicidad).
       Quien registra ve las suyas y las de su agencia; Mercadeo y Gerencia ven todas. */
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
    if (!entra_mercadeo()){ auth_denegar(403, "vista", "Las solicitudes a Mercadeo las registra Atención al Asociado."); }
    $registra = tiene_permiso("mercadeo_solicitar");
    $gestiona = gestiona_mercadeo();
    $todas = $gestiona || tiene_permiso("mercadeo_gerencia") || es_admin();
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Solicitudes a Mercadeo</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid" id="mer_solicitudes" data-gestiona="<?php echo $gestiona ? 1 : 0; ?>" data-todas="<?php echo $todas ? 1 : 0; ?>">
            <header class="cp-encabezado">
                <div>
                    <small>Mercadeo · Cooperativa Copeba, R.L.</small>
                    <h1><?php echo $todas ? "Solicitudes a Mercadeo" : "Solicitudes de mi agencia a Mercadeo"; ?></h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <?php if ($registra) { ?><button type="button" class="cp-btn cp-btn-primario" id="btn_nueva"><?php echo icono("mas", 16, 2); ?> Nueva solicitud</button><?php } ?>
                </div>
            </header>

            <p class="cp-ayuda-caja">Registra aquí lo que una <b>institución, persona o grupo</b> pide a la cooperativa para una actividad (prestación de equipo, patrocinio, donación, promotor o presencia), con su carta en PDF. La aprueba el <b>encargado de Mercadeo</b>. Si piden patrocinio, donación o presencia, elige con permiso de qué usuario de Gerencia (o lo aprueba <b>Administración</b>). También puedes pedir a Mercadeo un <b>trabajo</b> interno (diseño o publicidad).</p>

            <!-- Lista o calendario del mes (con los mismos datos) -->
            <div class="cp-pestanas-pagina" id="vista_sel">
                <button type="button" class="activa" data-vista="lista" aria-pressed="true">Lista</button>
                <button type="button" data-vista="calendario" aria-pressed="false">Calendario</button>
            </div>
            <div id="lista"></div>
            <section class="cp-calmes" id="calendario" aria-label="Calendario de actividades" hidden></section>
        </div>
    </div>

    <!-- Nueva solicitud -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_nueva" aria-labelledby="dlg_nueva_t">
        <form id="form_nueva" method="dialog" novalidate>
            <header><h2 id="dlg_nueva_t">Nueva solicitud a Mercadeo</h2><p>Los campos con <span class="cp-obligatorio" aria-hidden="true">*</span> son obligatorios.</p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="tipo" id="nv_tipo" value="actividad">
                <div class="cp-acciones-tipo" id="nv_tipos" style="grid-template-columns:1fr 1fr">
                    <button type="button" class="activa" data-tipo="actividad">Actividad (institución o persona)</button>
                    <button type="button" data-tipo="trabajo">Trabajo interno</button>
                </div>

                <!-- Actividad -->
                <div data-para="actividad">
                    <div class="cp-campo"><label for="nv_solicitante">Institución, persona o grupo <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="text" class="cp-control" id="nv_solicitante" name="solicitante" maxlength="200" placeholder="Ej. Escuela Oficial Rural Mixta"></div>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="nv_contacto">Solicitante <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="text" class="cp-control" id="nv_contacto" name="contacto" maxlength="150" placeholder="Nombre de la persona que pide"></div>
                        <div class="cp-campo"><label for="nv_telefono">Teléfono del solicitante <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="tel" class="cp-control" id="nv_telefono" name="telefono" maxlength="9" inputmode="numeric" placeholder="8 dígitos"></div>
                    </div>
                    <div class="cp-campo">
                        <div class="cp-renglones" id="nv_respaldos"></div>
                        <button type="button" class="cp-btn cp-btn-borde cp-btn-chico" id="btn_respaldo"><?php echo icono("mas", 14, 2); ?> Agregar solicitante o teléfono de respaldo</button>
                    </div>
                </div>

                <div class="cp-campo"><label for="nv_titulo" id="nv_titulo_lbl">Nombre o tipo de actividad <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="text" class="cp-control" id="nv_titulo" name="titulo" maxlength="200"></div>

                <div data-para="actividad">
                    <div class="cp-campo"><label for="nv_lugar">Lugar <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="text" class="cp-control" id="nv_lugar" name="lugar" maxlength="200" placeholder="Ej. Cancha municipal"></div>
                    <div class="cp-campo">
                        <span class="cp-etiqueta">Qué piden <span class="cp-obligatorio" aria-hidden="true">*</span></span>
                        <div id="nv_apoyos" style="display:flex;flex-wrap:wrap;gap:4px 18px"></div>
                    </div>
                </div>

                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="nv_requerida" id="nv_requerida_lbl">Fecha requerida <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="nv_requerida" name="fech_requerida"></div>
                    <div class="cp-campo" data-para="actividad"><label for="nv_hora_entrega" id="nv_hora_entrega_lbl">Hora de entrega</label><input type="time" id="nv_hora_entrega" name="hora_entrega"></div>
                </div>
                <div class="cp-campos-2" data-para="actividad">
                    <div class="cp-campo"><label for="nv_evento">Fecha de la actividad <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="nv_evento" name="fech_evento"></div>
                    <div class="cp-campo"><label for="nv_hora_evento">Hora de la actividad (opcional)</label><input type="time" id="nv_hora_evento" name="hora_evento"></div>
                </div>

                <div data-para="prestacion">
                    <div class="cp-campo"><label for="nv_devolver">Fecha de devolución del equipo <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="nv_devolver" name="fech_devolver"></div>
                    <div class="cp-campo">
                        <span class="cp-etiqueta">Equipo que se presta <span class="cp-obligatorio" aria-hidden="true">*</span></span>
                        <div class="cp-renglones" id="nv_renglones"></div>
                        <button type="button" class="cp-btn cp-btn-borde cp-btn-chico" id="btn_renglon"><?php echo icono("mas", 14, 2); ?> Agregar otro equipo</button>
                        <p class="cp-ayuda-caja aviso" id="nv_sin_equipo" hidden>Mercadeo aún no tiene equipo registrado para prestar.</p>
                    </div>
                </div>

                <div class="cp-campo" data-para="donacion">
                    <label for="nv_monto">Monto de la donación en quetzales (opcional)</label>
                    <span class="cp-moneda"><input type="text" class="cp-control" id="nv_monto" name="monto" maxlength="15" inputmode="decimal" autocomplete="off" placeholder="1,500.00" aria-describedby="nv_monto_ayuda"></span>
                    <small class="cp-suave cp-bloque" id="nv_monto_ayuda">Si piden cosas y no dinero, déjalo vacío y explícalo en la descripción.</small>
                </div>

                <div class="cp-campo" data-para="promotor">
                    <label for="nv_promotores">Promotor que va <span class="cp-obligatorio" id="nv_promotores_ob" aria-hidden="true">*</span></label>
                    <select class="cp-control" id="nv_promotores" name="promotores" multiple></select>
                    <p class="cp-ayuda-caja aviso" id="nv_sin_promotores" hidden>Aún no hay promotores en el sistema. Informática los agrega al área <b>Promotores</b>, en <b>Usuarios</b>. Mientras tanto puedes registrar la solicitud sin elegir.</p>
                </div>

                <div class="cp-campo" data-para="presencia">
                    <label for="nv_personas">Personal que va (presencia) <span class="cp-obligatorio" aria-hidden="true">*</span></label>
                    <select class="cp-control" id="nv_personas" name="personas" multiple></select>
                </div>

                <div class="cp-campo"><label for="nv_descrip" id="nv_descrip_lbl">Descripción de la solicitud <span class="cp-obligatorio" aria-hidden="true">*</span></label><textarea class="cp-control" id="nv_descrip" name="descrip" maxlength="2000" rows="3"></textarea></div>

                <div data-para="actividad">
                    <div class="cp-campo"><label for="nv_observacion">Observación (opcional)</label><textarea class="cp-control" id="nv_observacion" name="observacion" maxlength="1000" rows="2"></textarea></div>
                    <div class="cp-campo"><span class="cp-etiqueta">Carta de la solicitud <span class="cp-obligatorio" aria-hidden="true">*</span></span><input type="file" id="nv_archivo" name="archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube la carta de la institución" data-ayuda="PDF o foto de la carta · máx. 5 MB"><small class="cp-suave" id="nv_carta_actual" hidden>Ya tiene carta: se queda la misma si no subes otra.</small></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario" id="nv_enviar">Registrar solicitud</button>
            </footer>
        </form>
    </dialog>

    <!-- Detalle de una solicitud -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_detalle" aria-labelledby="det_titulo">
        <header><h2 id="det_titulo"></h2><p id="det_sub"></p></header>
        <div class="cp-dialogo-cuerpo" id="det_cuerpo"></div>
        <footer id="det_acciones"></footer>
    </dialog>

    <!-- Ventanas que se abren encima del detalle: van después de él para quedar por delante -->
    <!-- Reprogramar -->
    <dialog class="cp-dialogo" id="dlg_reprogramar" aria-labelledby="dlg_rep_t">
        <form id="form_reprogramar" method="dialog" novalidate>
            <header><h2 id="dlg_rep_t">Reprogramar</h2><p>Nuevas fechas y el motivo del cambio.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="rp_requerida">Fecha requerida <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="rp_requerida" name="fech_requerida"></div>
                    <div class="cp-campo"><label for="rp_hora_entrega">Hora de entrega</label><input type="time" id="rp_hora_entrega" name="hora_entrega"></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="rp_evento">Fecha de la actividad <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="rp_evento" name="fech_evento"></div>
                    <div class="cp-campo"><label for="rp_hora_evento">Hora de la actividad (opcional)</label><input type="time" id="rp_hora_evento" name="hora_evento"></div>
                </div>
                <div class="cp-campo" id="rp_devolver_caja"><label for="rp_devolver">Fecha de devolución del equipo <span class="cp-obligatorio" aria-hidden="true">*</span></label><input type="date" id="rp_devolver" name="fech_devolver"></div>
                <div class="cp-campo"><label for="rp_obs">Motivo <span class="cp-obligatorio" aria-hidden="true">*</span></label><textarea class="cp-control" id="rp_obs" name="obs" maxlength="1000" rows="2" placeholder="Ej. El comité movió la feria una semana"></textarea></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Reprogramar</button>
            </footer>
        </form>
    </dialog>

    <!-- Visto bueno de Administración que da el encargado de Mercadeo: con permiso de quién -->
    <dialog class="cp-dialogo" id="dlg_permiso" aria-labelledby="dlg_pm_t">
        <form id="form_permiso" method="dialog" novalidate>
            <header><h2 id="dlg_pm_t">Visto bueno</h2><p>Patrocinio, donación o presencia: elige con permiso de qué usuario lo apruebas.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="pm_usuario">Con permiso de <span class="cp-obligatorio" aria-hidden="true">*</span></label><select id="pm_usuario" name="autoriza_id"></select></div>
                <p class="cp-suave" id="pm_vacio" hidden>No hay usuarios de Gerencia que puedan autorizarlo. Pide a Informática que revise el área Gerencia en <b>Usuarios</b>.</p>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Dar visto bueno</button>
            </footer>
        </form>
    </dialog>

    <?php require_once("../MainJs/js.php");?>
    <script src="solicitudes.js?v=<?php echo filemtime(__DIR__."/solicitudes.js"); ?>"></script>
</body>
</html>
