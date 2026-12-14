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
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_articulo_sup" data-nuevo-articulo><?php echo icono("mas", 16, 2); ?> Nuevo artículo</button>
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
                        <div class="cp-campo" data-para="entrada">
                            <button type="button" class="cp-btn cp-btn-borde cp-btn-chico" id="btn_articulo" data-nuevo-articulo><?php echo icono("mas", 14, 2); ?> No está en la lista: agregarlo</button>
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
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_articulo" aria-labelledby="dlg_articulo_t">
        <form id="form_articulo" method="dialog" novalidate>
            <header><h2 id="dlg_articulo_t">Nuevo artículo</h2><p>Lo que se gasta o se entrega por cantidad: papelería, limpieza, tóner, mouse… Al guardar queda en <b>Existencias</b>.</p></header>
            <div class="cp-dialogo-cuerpo">
                <ol class="cp-pasos-form" aria-label="Pasos">
                    <li data-ir="1" class="activo"><span>1</span>Qué es</li>
                    <li data-ir="2"><span>2</span>Cuánto y para quién</li>
                    <li data-ir="3"><span>3</span>Compra y costo</li>
                </ol>
                <section class="cp-paso-form" data-paso="1">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="art_cat">Categoría</label><select class="cp-control" id="art_cat" name="catart_id" required></select></div>
                    <div class="cp-campo"><label for="art_tipo_sel">Tipo de artículo</label><select class="cp-control" id="art_tipo_sel"></select>
                        <input type="text" class="cp-control" id="art_tipo" maxlength="80" aria-label="Escribe el tipo" placeholder="Escribe el tipo" hidden style="margin-top:8px"></div>
                </div>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="art_marca">Marca</label><input type="text" class="cp-control" id="art_marca" maxlength="50" placeholder="Ej. Logitech"></div>
                    <div class="cp-campo"><label for="art_modelo">Modelo o medida</label><input type="text" class="cp-control" id="art_modelo" maxlength="50" placeholder="Ej. M185, carta, 1 galón"></div>
                    <div class="cp-campo"><label for="art_unidad">Se cuenta por</label>
                        <select class="cp-control" id="art_unidad" name="art_unidad">
                            <?php foreach (array("unidad", "caja", "paquete", "resma", "docena", "par", "rollo", "bolsa", "galón", "litro", "libra", "metro", "juego") as $u): ?><option value="<?php echo e($u); ?>"><?php echo e(mb_strtoupper(mb_substr($u, 0, 1)).mb_substr($u, 1)); ?></option><?php endforeach; ?>
                        </select></div>
                </div>
                <div class="cp-campo"><label for="art_nom">Nombre</label><input type="text" class="cp-control" id="art_nom" name="art_nom" maxlength="150" required placeholder="Se arma solo con tipo, marca y modelo"></div>
                </section>
                <section class="cp-paso-form" data-paso="2" hidden>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="art_destino_tipo">¿A dónde va?</label>
                        <select class="cp-control" id="art_destino_tipo" name="destino_tipo"><option value="bodega">Se guarda en una bodega</option><option value="uso">Se usa de una vez (no entra a bodega)</option></select></div>
                    <div class="cp-campo" id="art_campo_bodega"><label for="art_destino">Bodega donde queda</label><select class="cp-control" id="art_destino" name="destino"></select></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="art_cantidad">Cantidad</label><input type="number" class="cp-control" id="art_cantidad" name="cantidad" min="1" step="1" value="1" required></div>
                    <div class="cp-campo"><label for="art_area">Área que lo va a usar</label><select class="cp-control" id="art_area" name="para_area"></select></div>
                </div>
                <div class="cp-campo" id="art_campo_minimo"><label for="art_minimo">Cantidad mínima para alerta</label><input type="number" class="cp-control" id="art_minimo" name="minimo" min="0" step="1" placeholder="Ej. 5">
                    <small class="cp-nota">Cuando quede esta cantidad o menos, avisa que hay que comprar más. Vacío = sin alerta.</small></div>
                </section>
                <section class="cp-paso-form" data-paso="3" hidden>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="art_origen">De dónde viene</label>
                        <select class="cp-control" id="art_origen" name="origen"><option>Compra</option><option>Existencia inicial</option><option>Donación recibida</option></select></div>
                    <div class="cp-campo"><label for="art_proveedor">Dónde se compró</label><input type="text" class="cp-control" id="art_proveedor" name="proveedor" maxlength="120" placeholder="Tienda o proveedor"></div>
                </div>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="art_fecha">Fecha de compra</label><input type="date" id="art_fecha" name="fech_compra"></div>
                    <div class="cp-campo"><label for="art_precio">Costo por unidad (Q)</label><input type="text" class="cp-control" id="art_precio" name="art_precio_ref" inputmode="decimal"></div>
                    <div class="cp-campo"><label for="art_factura">Número de factura</label><input type="text" class="cp-control" id="art_factura" name="factura" maxlength="40"></div>
                </div>
                <div class="cp-campo"><label for="art_cta">Cuenta contable</label><select class="cp-control" id="art_cta" name="cta_id"></select>
                    <small class="cp-nota" id="art_cta_nota"></small></div>
                <div class="cp-campo"><label for="art_nota">Nota (opcional)</label><input type="text" class="cp-control" id="art_nota" name="nota" maxlength="200"></div>
                <div class="cp-dep-caja" id="art_total" aria-live="polite" hidden></div>
                </section>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <span style="flex:1"></span>
                <button type="button" class="cp-btn cp-btn-borde" data-ant hidden>← Anterior</button>
                <button type="button" class="cp-btn cp-btn-primario" data-sig>Siguiente →</button>
                <button type="submit" class="cp-btn cp-btn-primario" hidden>Guardar artículo</button>
            </footer>
        </form>
    </dialog>

    <!-- Activo: alta y edición -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_activo" aria-labelledby="dlg_activo_t">
        <form id="form_activo" method="dialog" novalidate>
            <header><h2 id="dlg_activo_t">Nuevo activo</h2><p>Equipos, mobiliario y todo lo de Q500 o más por unidad. Los mantenimientos se registran aparte.</p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="act_id" id="act_id">
                <ol class="cp-pasos-form" aria-label="Pasos">
                    <li data-ir="1" class="activo"><span>1</span>Qué es</li>
                    <li data-ir="2"><span>2</span>Dónde y quién</li>
                    <li data-ir="3"><span>3</span>Compra y depreciación</li>
                </ol>
                <section class="cp-paso-form" data-paso="1">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_cat">Categoría</label><select class="cp-control" id="act_cat" name="catart_id" required></select></div>
                    <div class="cp-campo"><label for="act_tipo_sel">Tipo de activo</label><select class="cp-control" id="act_tipo_sel"></select>
                        <input type="text" class="cp-control" id="act_tipo" name="act_tipo" maxlength="80" placeholder="Escribe el tipo" hidden style="margin-top:8px"></div>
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
                <div class="cp-campos-3 cp-datos-activo" id="act_datos"></div>
                <div class="cp-campos-2" id="act_red" hidden>
                    <div class="cp-campo"><label for="act_equipo">Nombre del equipo en la red</label><input type="text" class="cp-control" id="act_equipo" name="act_equipo" maxlength="40" placeholder="Ej. PC-CONTA-04"></div>
                    <div class="cp-campo"><label for="act_rustdesk">ID de RustDesk</label><input type="text" class="cp-control" id="act_rustdesk" name="act_rustdesk_id" maxlength="20" inputmode="numeric" placeholder="Para la asistencia remota"></div>
                </div>
                </section>
                <section class="cp-paso-form" data-paso="2" hidden>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_estado">Estado</label>
                        <select class="cp-control" id="act_estado" name="act_estado">
                            <option value="en_uso">Activo (se está usando)</option><option value="bodega">Guardado en bodega</option><option value="reparacion">En reparación</option>
                        </select></div>
                    <div class="cp-campo"><label for="act_condicion">Condición (cómo está)</label>
                        <select class="cp-control" id="act_condicion" name="act_condicion">
                            <option value="nuevo">Nuevo</option><option value="bueno">Bueno</option><option value="regular">Regular</option><option value="malo">Malo</option><option value="danado">Dañado, ya no sirve</option>
                        </select></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo" id="act_campo_bodega" hidden><label for="act_bodega">Bodega donde está</label><select class="cp-control" id="act_bodega" name="bod_id"></select></div>
                    <div class="cp-campo" id="act_campo_sede"><label for="act_sede">Agencia o sede</label><select class="cp-control" id="act_sede" name="sede_id" required></select></div>
                    <div class="cp-campo"><label for="act_area">Área que lo usa o lo va a usar</label><select class="cp-control" id="act_area" name="area_id"></select></div>
                </div>
                <div class="cp-campo"><label for="act_resp">A nombre de quién queda (responsable)</label><select class="cp-control" id="act_resp" name="usu_resp"></select></div>
                <div class="cp-dep-caja alerta" id="act_danado" hidden>Guárdalo así para dejar constancia. Si ya no tiene arreglo, usa el botón "Dar de baja" de la lista: sale del inventario aunque todavía no esté depreciado.</div>
                </section>
                <section class="cp-paso-form" data-paso="3" hidden>
                <div class="cp-campos-3">
                    <div class="cp-campo"><label for="act_fecha">Fecha de compra</label><input type="date" id="act_fecha" name="fech_compra"></div>
                    <div class="cp-campo"><label for="act_valor">Costo (Q)</label><input type="text" class="cp-control" id="act_valor" name="act_valor" inputmode="decimal"></div>
                    <div class="cp-campo"><label for="act_dep">% de depreciación anual</label><input type="text" class="cp-control" id="act_dep" name="act_depreciacion" inputmode="decimal" placeholder="El de la categoría"></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="act_proveedor">Dónde se compró</label><input type="text" class="cp-control" id="act_proveedor" name="act_proveedor" maxlength="120" placeholder="Tienda o proveedor"></div>
                    <div class="cp-campo"><label for="act_factura">Número de factura</label><input type="text" class="cp-control" id="act_factura" name="act_factura" maxlength="40"></div>
                </div>
                <div class="cp-campo"><label for="act_cta">Cuenta contable</label><select class="cp-control" id="act_cta" name="cta_id"></select></div>
                <label class="cp-check-linea"><input type="checkbox" name="act_no_amortizable" id="act_no_amort" value="1"> No se deprecia (terrenos, obras de arte…)</label>
                <div class="cp-dep-caja" id="act_dep_caja" aria-live="polite"></div>
                </section>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <span style="flex:1"></span>
                <button type="button" class="cp-btn cp-btn-borde" data-ant hidden>← Anterior</button>
                <button type="button" class="cp-btn cp-btn-primario" data-sig>Siguiente →</button>
                <button type="submit" class="cp-btn cp-btn-primario" hidden>Guardar activo</button>
            </footer>
        </form>
    </dialog>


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
            <header><h2 id="dlg_baja_t">Dar de baja del inventario</h2><p id="baja_activo"></p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="act_id" id="baja_act_id">
                <div class="cp-acciones-tipo" style="grid-template-columns:1fr 1fr">
                    <button type="button" class="activa" data-baja="baja">Ya no sirve o no está</button>
                    <button type="button" data-baja="donado">Se dona</button>
                </div>
                <input type="hidden" name="tipo" id="baja_tipo" value="baja">
                <div class="cp-campo" id="campo_causa"><label for="baja_causa">¿Por qué sale?</label>
                    <select class="cp-control" id="baja_causa" name="causa"><option value="">Elegir…</option><option value="danado">Se dañó, quemó o quebró</option><option value="perdido">Se perdió</option><option value="robado">Lo robaron</option><option value="obsoleto">Ya es obsoleto</option><option value="vendido">Se vendió</option><option value="otro">Otra causa</option></select></div>
                <div class="cp-dep-caja" id="baja_valor" style="margin-bottom:14px"></div>
                <div class="cp-campo" id="campo_destino"><label for="baja_destino">Institución o escuela beneficiaria</label><input type="text" class="cp-control" id="baja_destino" name="destino" maxlength="200" placeholder="Ej. Escuela Rural Mixta El Progreso"></div>
                <div class="cp-campo"><label for="baja_motivo">Qué pasó</label><textarea class="cp-control" id="baja_motivo" name="motivo" maxlength="500" rows="3" placeholder="Ej. Se cayó y se quebró la pantalla; repararla cuesta más que una nueva"></textarea></div>
                <div class="cp-campo"><label for="baja_acta">Número de acta</label><input type="text" class="cp-control" id="baja_acta" name="acta" maxlength="40" required></div>
                <div class="cp-campo"><span class="cp-etiqueta">Acta firmada (opcional)</span><input type="file" id="baja_archivo" name="acta_archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube el acta firmada"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Sacar del inventario</button>
            </footer>
        </form>
    </dialog>

    <?php require_once("../MainJs/js.php");?>
    <script src="bodega.js?v=<?php echo filemtime(__DIR__."/bodega.js"); ?>"></script>
</body>
</html>
