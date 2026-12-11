<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
    if (!maneja_bodega() && !es_soporte()){ auth_denegar(403, "vista", "Solo quien maneja una bodega puede ver esta pantalla."); }
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Bodega e inventario</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Control patrimonial · Cooperativa Copeba, R.L.</small>
                    <h1>Bodega e inventario</h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <select class="cp-control cp-selector-bodega" id="bodega" aria-label="Bodega"></select>
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_articulo"><?php echo icono("mas", 16, 2); ?> Nuevo artículo</button>
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_activo"><?php echo icono("monitor", 16, 2); ?> Nuevo activo</button>
                    <?php if (es_admin()): ?><button type="button" class="cp-btn cp-btn-borde" id="btn_depreciacion">% Depreciación</button><?php endif; ?>
                </div>
            </header>

            <p class="cp-ayuda-caja" id="sin_bodegas" hidden>No manejas ninguna bodega. Si te corresponde una, pide al administrador que te designe como encargado.</p>

            <section class="cp-kpis" id="kpis"></section>

            <nav class="cp-pestanas-pagina" id="pestanas" role="tablist">
                <button type="button" class="activa" data-vista="existencias">Existencias</button>
                <button type="button" data-vista="movimientos">Movimientos</button>
                <button type="button" data-vista="prestamos">Préstamos</button>
                <button type="button" data-vista="activos">Activos</button>
                <button type="button" data-vista="bajas">Bajas y donaciones</button>
            </nav>

            <div class="cp-dos-paneles">
                <div>
                    <div data-panel="existencias" id="lista_existencias"></div>
                    <div data-panel="movimientos" id="lista_movimientos" hidden></div>
                    <div data-panel="prestamos" id="lista_prestamos" hidden></div>
                    <div data-panel="activos" id="lista_activos" hidden></div>
                    <div data-panel="bajas" id="lista_bajas" hidden></div>
                </div>

                <!-- Panel de acciones sobre la bodega elegida -->
                <aside class="cp-tarjeta cp-panel" id="panel_accion">
                    <h2 class="cp-panel-titulo">Registrar movimiento</h2>
                    <div class="cp-acciones-tipo" id="tipos">
                        <button type="button" class="activa" data-tipo="entrada">Ingreso</button>
                        <button type="button" data-tipo="salida">Entrega</button>
                        <button type="button" data-tipo="traslado">Traslado</button>
                        <button type="button" data-tipo="prestar">Préstamo</button>
                        <button type="button" data-tipo="ajuste">Conteo</button>
                        <button type="button" data-tipo="minimo">Mínimo</button>
                    </div>
                    <form id="form_mov" novalidate>
                        <p class="cp-ayuda-caja" id="ayuda_tipo"></p>
                        <div class="cp-campo">
                            <label for="mov_art">Artículo</label>
                            <select class="cp-control" id="mov_art" name="art_id" required></select>
                        </div>
                        <div class="cp-campo" data-para="entrada salida traslado prestar">
                            <label for="mov_cantidad">Cantidad</label>
                            <input type="number" class="cp-control" id="mov_cantidad" name="cantidad" min="1" step="1" value="1">
                        </div>
                        <div class="cp-campo" data-para="ajuste">
                            <label for="mov_real">Cantidad contada (real)</label>
                            <input type="number" class="cp-control" id="mov_real" name="real" min="0" step="1">
                        </div>
                        <div class="cp-campo" data-para="minimo">
                            <label for="mov_minimo">Mínimo (avisa cuando quede esto o menos)</label>
                            <input type="number" class="cp-control" id="mov_minimo" name="minimo" min="0" step="1">
                        </div>
                        <div class="cp-campo" data-para="salida">
                            <label for="mov_para">Para quién</label>
                            <select class="cp-control" id="mov_para" name="para_usu"></select>
                        </div>
                        <div class="cp-campo" data-para="salida">
                            <label for="mov_area">O para un área</label>
                            <select class="cp-control" id="mov_area" name="para_area"></select>
                        </div>
                        <div class="cp-campo" data-para="salida">
                            <label for="mov_campania">Campaña o evento (promocionales)</label>
                            <input type="text" class="cp-control" id="mov_campania" name="campania" maxlength="120" placeholder="Ej. Campaña de ahorro diciembre">
                        </div>
                        <div class="cp-campo" data-para="traslado">
                            <label for="mov_destino">Bodega de destino</label>
                            <select class="cp-control" id="mov_destino" name="destino"></select>
                        </div>
                        <div class="cp-campo" data-para="prestar">
                            <label for="mov_resp">Responsable</label>
                            <select class="cp-control" id="mov_resp" name="usu_resp"></select>
                        </div>
                        <div class="cp-campo" data-para="prestar">
                            <label for="mov_evento">Evento o actividad</label>
                            <input type="text" class="cp-control" id="mov_evento" name="evento" maxlength="200" placeholder="Ej. Feria en Soloma">
                        </div>
                        <div class="cp-campo" data-para="prestar">
                            <label for="mov_devolver">Devolver a más tardar</label>
                            <input type="date" id="mov_devolver" name="devolver">
                        </div>
                        <div class="cp-campo" data-para="entrada salida traslado ajuste">
                            <label for="mov_motivo" id="mov_motivo_lbl">Motivo</label>
                            <input type="text" class="cp-control" id="mov_motivo" name="motivo" maxlength="300">
                        </div>
                        <button type="submit" class="cp-btn cp-btn-primario" id="mov_enviar" style="width:100%">Registrar</button>
                    </form>
                </aside>
            </div>
        </div>
    </div>

    <!-- Nuevo artículo del catálogo -->
    <dialog class="cp-dialogo" id="dlg_articulo" aria-labelledby="dlg_articulo_t">
        <form id="form_articulo" method="dialog" novalidate>
            <header><h2 id="dlg_articulo_t">Nuevo artículo</h2><p>Se agrega al catálogo y queda disponible en todas las bodegas.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="art_catart">Categoría</label><select class="cp-control" id="art_catart" name="catart_id" required></select></div>
                <div class="cp-campo"><label for="art_nom">Nombre</label><input type="text" class="cp-control" id="art_nom" name="art_nom" maxlength="150" required placeholder="Ej. Mouse inalámbrico Logitech M185"></div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="art_unidad">Unidad</label><input type="text" class="cp-control" id="art_unidad" name="art_unidad" maxlength="20" value="unidad"></div>
                    <div class="cp-campo"><label for="art_precio">Precio de referencia (Q)</label><input type="text" class="cp-control" id="art_precio" name="art_precio_ref" inputmode="decimal"></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar artículo</button>
            </footer>
        </form>
    </dialog>

    <!-- Activo: alta y edición -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_activo" aria-labelledby="dlg_activo_t">
        <form id="form_activo" method="dialog" novalidate>
            <header><h2 id="dlg_activo_t">Nuevo activo</h2><p>Equipos, mobiliario y todo lo de Q500 o más por unidad. Los mantenimientos se registran aparte.</p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="act_id" id="act_id">
                <h3 class="cp-form-seccion">Qué es</h3>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_cat">Categoría</label><select class="cp-control" id="act_cat" name="catart_id" required></select></div>
                    <div class="cp-campo"><label for="act_tipo">Tipo de activo</label><input type="text" class="cp-control" id="act_tipo" name="act_tipo" maxlength="80" list="tipos_activo" placeholder="Ej. Impresora, Laptop, Escritorio"></div>
                </div>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="act_marca">Marca</label><input type="text" class="cp-control" id="act_marca" name="act_marca" maxlength="80" placeholder="Ej. Epson"></div>
                    <div class="cp-campo"><label for="act_modelo">Modelo</label><input type="text" class="cp-control" id="act_modelo" name="act_modelo" maxlength="80" placeholder="Ej. L3250"></div>
                    <div class="cp-campo"><label for="act_serie">Número de serie</label><input type="text" class="cp-control" id="act_serie" name="act_serie" maxlength="80"></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_descrip">Descripción</label><input type="text" class="cp-control" id="act_descrip" name="act_descrip" maxlength="200" required placeholder="Se arma sola con tipo, marca y modelo"></div>
                    <div class="cp-campo"><label for="act_codigo">Número de activo (inventario)</label><input type="text" class="cp-control" id="act_codigo" name="act_codigo" maxlength="30" placeholder="Vacío = se numera solo (INV-0001)"></div>
                </div>

                <h3 class="cp-form-seccion">Dónde está y a nombre de quién</h3>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_sede">Agencia o sede</label><select class="cp-control" id="act_sede" name="sede_id" required></select></div>
                    <div class="cp-campo"><label for="act_area">Área donde va a estar</label><select class="cp-control" id="act_area" name="area_id"></select></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_resp">Responsable (a nombre de)</label><select class="cp-control" id="act_resp" name="usu_resp"></select></div>
                    <div class="cp-campo"><label for="act_estado">Estado</label>
                        <select class="cp-control" id="act_estado" name="act_estado">
                            <option value="en_uso">En uso</option><option value="bodega">En bodega</option><option value="reparacion">En reparación</option>
                        </select></div>
                </div>

                <h3 class="cp-form-seccion">Compra y depreciación</h3>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="act_fecha">Fecha de compra</label><input type="date" id="act_fecha" name="fech_compra"></div>
                    <div class="cp-campo"><label for="act_valor">Costo (Q)</label><input type="text" class="cp-control" id="act_valor" name="act_valor" inputmode="decimal"></div>
                    <div class="cp-campo"><label for="act_dep">% anual</label><input type="text" class="cp-control" id="act_dep" name="act_depreciacion" inputmode="decimal" placeholder="El de la categoría"></div>
                </div>
                <label class="cp-check-linea"><input type="checkbox" name="act_no_amortizable" id="act_no_amort" value="1"> No se deprecia (terrenos, obras de arte…)</label>
                <div class="cp-dep-caja" id="act_dep_caja" aria-live="polite"></div>

                <details class="cp-form-mas">
                    <summary>Equipo de cómputo: red y asistencia remota</summary>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="act_equipo">Nombre del equipo en la red</label><input type="text" class="cp-control" id="act_equipo" name="act_equipo" maxlength="40" placeholder="Ej. PC-CONTA-04"></div>
                        <div class="cp-campo"><label for="act_rustdesk">ID de RustDesk</label><input type="text" class="cp-control" id="act_rustdesk" name="act_rustdesk_id" maxlength="20" inputmode="numeric" placeholder="Para la asistencia remota"></div>
                    </div>
                </details>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar activo</button>
            </footer>
        </form>
    </dialog>

    <datalist id="tipos_activo"><option value="Laptop"><option value="Computadora de escritorio"><option value="Monitor"><option value="Impresora"><option value="Multifuncional"><option value="UPS"><option value="Router"><option value="Switch"><option value="Teléfono"><option value="Escritorio"><option value="Silla"><option value="Archivo"><option value="Aire acondicionado"><option value="Vehículo"><option value="Motocicleta"></datalist>

    <!-- Mantenimientos de un activo -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_mant" aria-labelledby="dlg_mant_t">
        <form id="form_mant" method="dialog" novalidate>
            <header><h2 id="dlg_mant_t">Mantenimientos</h2><p id="mant_activo"></p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="act_id" id="mant_act_id">
                <ul class="cp-pasos-hist" id="mant_lista"></ul>
                <h3 class="cp-form-seccion">Registrar mantenimiento</h3>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="mant_fecha">Fecha</label><input type="date" id="mant_fecha" name="fecha"></div>
                    <div class="cp-campo"><label for="mant_tipo">Tipo</label><select class="cp-control" id="mant_tipo" name="tipo"><option value="preventivo">Preventivo</option><option value="correctivo">Correctivo (reparación)</option><option value="mejora">Mejora (ej. más memoria)</option></select></div>
                    <div class="cp-campo"><label for="mant_costo">Costo (Q, opcional)</label><input type="text" class="cp-control" id="mant_costo" name="costo" inputmode="decimal"></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="mant_descrip">Qué se hizo</label><input type="text" class="cp-control" id="mant_descrip" name="descrip" maxlength="500" placeholder="Ej. Limpieza interna y cambio de pasta térmica"></div>
                    <div class="cp-campo"><label for="mant_prov">Quién lo hizo (opcional)</label><input type="text" class="cp-control" id="mant_prov" name="proveedor" maxlength="150" placeholder="Informática o proveedor"></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cerrar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Registrar</button>
            </footer>
        </form>
    </dialog>

    <!-- Porcentajes de depreciación (administrador) -->
    <dialog class="cp-dialogo" id="dlg_dep" aria-labelledby="dlg_dep_t">
        <form id="form_dep" method="dialog" novalidate>
            <header><h2 id="dlg_dep_t">Depreciación por categoría</h2><p>Porcentaje anual en línea recta. Vacío = no se deprecia. Cada activo puede tener el suyo.</p></header>
            <div class="cp-dialogo-cuerpo"><div class="cp-dep-tabla" id="dep_tabla"></div>
                <p class="cp-suave" style="font-size:12.5px">Referencia de la ley del ISR en Guatemala: cómputo 33.33 %, vehículos y mobiliario 20 %, herramientas 25 %, edificios 5 %. Confírmalo con Contabilidad.</p></div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar</button>
            </footer>
        </form>
    </dialog>

    <!-- Baja o donación con acta -->
    <dialog class="cp-dialogo" id="dlg_baja" aria-labelledby="dlg_baja_t">
        <form id="form_baja" method="dialog" novalidate>
            <header><h2 id="dlg_baja_t">Registrar salida del activo</h2><p id="baja_activo"></p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="act_id" id="baja_act_id">
                <div class="cp-acciones-tipo" style="grid-template-columns:1fr 1fr">
                    <button type="button" class="activa" data-baja="donado">Donación</button>
                    <button type="button" data-baja="baja">Dar de baja</button>
                </div>
                <input type="hidden" name="tipo" id="baja_tipo" value="donado">
                <div class="cp-campo" id="campo_destino"><label for="baja_destino">Institución o escuela beneficiaria</label><input type="text" class="cp-control" id="baja_destino" name="destino" maxlength="200" placeholder="Ej. Escuela Rural Mixta El Progreso"></div>
                <div class="cp-campo"><label for="baja_motivo">Motivo</label><textarea class="cp-control" id="baja_motivo" name="motivo" maxlength="500" rows="3" placeholder="Ej. Equipo funcional reemplazado"></textarea></div>
                <div class="cp-campo"><label for="baja_acta">Número de acta</label><input type="text" class="cp-control" id="baja_acta" name="acta" maxlength="40" required></div>
                <div class="cp-campo"><span class="cp-etiqueta">Acta firmada (opcional)</span><input type="file" id="baja_archivo" name="acta_archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube el acta firmada"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Emitir acta de salida</button>
            </footer>
        </form>
    </dialog>

    <?php require_once("../MainJs/js.php");?>
    <script src="bodega.js?v=<?php echo filemtime(__DIR__."/bodega.js"); ?>"></script>
</body>
</html>
