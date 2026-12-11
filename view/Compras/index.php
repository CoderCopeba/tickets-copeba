<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Compras</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Adquisiciones · Cooperativa Copeba, R.L.</small>
                    <h1>Solicitudes de compra</h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_config" hidden><?php echo icono("llave", 16, 2); ?> Montos</button>
                    <button type="button" class="cp-btn cp-btn-borde" id="btn_regularizar">Ya lo compré</button>
                    <button type="button" class="cp-btn cp-btn-primario" id="btn_nueva"><?php echo icono("mas", 16, 2); ?> Nueva solicitud</button>
                </div>
            </header>

            <div class="cp-dos-paneles ancho-izq">
                <section class="cp-tarjeta">
                    <div class="cp-panel" style="padding-bottom:10px">
                        <h2 class="cp-panel-titulo" style="margin-bottom:10px">Solicitudes</h2>
                        <nav class="cp-pestanas-pagina" id="filtros" style="margin-bottom:8px">
                            <button type="button" class="activa" data-filtro="toca">Me toca <span class="cp-num" id="n_toca"></span></button>
                            <button type="button" data-filtro="mias">Mías</button>
                            <button type="button" data-filtro="abiertas">En curso</button>
                            <button type="button" data-filtro="todas">Todas</button>
                        </nav>
                        <input type="search" class="cp-control" id="buscar" placeholder="Buscar folio, artículo o persona…" aria-label="Buscar solicitudes">
                    </div>
                    <ul class="cp-sol-lista" id="lista"></ul>
                </section>

                <section class="cp-tarjeta cp-panel" id="detalle">
                    <p class="cp-vacio">Elige una solicitud para ver su detalle, o crea una nueva.</p>
                </section>
            </div>
        </div>
    </div>

    <!-- Nueva solicitud / corregir devuelta / regularizar -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_sol" aria-labelledby="dlg_sol_t">
        <form id="form_sol" method="dialog" novalidate>
            <header><h2 id="dlg_sol_t">Nueva solicitud de compra</h2><p id="dlg_sol_nota">Pide lo que necesitas; el sistema la envía a quien debe revisarla y aprobarla.</p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="sol_id" id="sol_id">
                <input type="hidden" name="regularizar" id="sol_regularizar">
                <input type="hidden" name="tick_id" id="sol_tick">
                <p class="cp-ayuda-caja aviso" id="aviso_regularizar" hidden>Compra ya hecha sin aprobación previa: queda registrada como <b>regularización</b> y pasa a aprobación con la factura.</p>
                <div class="cp-campo">
                    <span class="cp-etiqueta">Qué se necesita</span>
                    <div class="cp-renglones-cab"><span>Categoría</span><span>Qué es (marca, modelo, medida…)</span><span>Cant.</span><span>Q por unidad</span><span></span></div>
                    <div class="cp-renglones" id="renglones"></div>
                    <button type="button" class="cp-btn cp-btn-borde cp-btn-chico" id="btn_renglon"><?php echo icono("mas", 14, 2); ?> Agregar otro artículo</button>
                </div>
                <div class="cp-ayuda-caja aviso" id="aviso_duplicado" hidden></div>
                <div class="cp-total-linea"><span>Total estimado</span><strong id="total_est">Q0.00</strong></div>
                <p class="cp-ayuda-caja" id="quien_aprueba"></p>
                <div class="cp-campo">
                    <label for="sol_motivo">Para qué se necesita</label>
                    <textarea class="cp-control" id="sol_motivo" name="motivo" rows="3" maxlength="2000" required placeholder="Ej. Se agotaron los mouse en la bodega de Tecnología; hay 3 tickets esperando."></textarea>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="sol_prio">Urgencia</label><select class="cp-control" id="sol_prio" name="prio_id"></select></div>
                    <div class="cp-campo"><label for="sol_bod">Entra a la bodega (opcional)</label><select class="cp-control" id="sol_bod" name="bod_id"></select></div>
                </div>
                <details class="cp-sol-opcion" id="campos_opcion">
                    <summary>¿Ya viste dónde comprarlo? Agrega el enlace (opcional)</summary>
                    <div class="cp-campo"><label for="op_enlace">Enlace de la tienda o del producto</label><input type="url" class="cp-control" id="op_enlace" name="op_enlace" maxlength="500" placeholder="https://…"></div>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="op_prov">Proveedor (opcional)</label><input type="text" class="cp-control" id="op_prov" name="op_proveedor" maxlength="150" list="lista_proveedores"></div>
                        <div class="cp-campo"><label for="op_monto">Precio total ahí (Q, opcional)</label><input type="text" class="cp-control" id="op_monto" name="op_monto" inputmode="decimal"></div>
                    </div>
                    <p class="cp-suave" style="font-size:12.5px;margin:0">Quien revisa puede agregar otras opciones si esta no conviene.</p>
                </details>
                <div id="campos_regularizar" hidden>
                    <div class="cp-campo"><label for="reg_ubic">¿Dónde está ahora?</label><input type="text" class="cp-control" id="reg_ubic" name="ubicacion" maxlength="200" placeholder="Ej. Escritorio de Caja 2, Agencia Soloma"></div>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="reg_prov">Proveedor</label><input type="text" class="cp-control" id="reg_prov" name="proveedor" maxlength="150" list="lista_proveedores"></div>
                        <div class="cp-campo"><label for="reg_fact">Serie y número de factura</label><input type="text" class="cp-control" id="reg_fact" name="factura" maxlength="40"></div>
                    </div>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="reg_total">Total pagado (Q)</label><input type="text" class="cp-control" id="reg_total" name="total_real" inputmode="decimal"></div>
                        <div class="cp-campo"><span class="cp-etiqueta">Factura o comprobante</span><input type="file" id="reg_archivo" name="factura_archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube la factura o comprobante"></div>
                    </div>
                </div>
                <div class="cp-campo" id="campo_comentario" hidden><label for="sol_comentario">Qué corregiste</label><input type="text" class="cp-control" id="sol_comentario" name="comentario" maxlength="500"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario" id="sol_enviar">Enviar solicitud</button>
            </footer>
        </form>
    </dialog>

    <!-- Cotización -->
    <dialog class="cp-dialogo" id="dlg_cot" aria-labelledby="dlg_cot_t">
        <form id="form_cot" method="dialog" novalidate>
            <header><h2 id="dlg_cot_t">Agregar opción o cotización</h2><p>Si adjuntas la cotización, lo demás es opcional. Sin archivo, pega el enlace o escribe proveedor y precio.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campo"><label for="cot_enlace">Enlace de la tienda o producto (opcional)</label><input type="url" class="cp-control" id="cot_enlace" name="enlace" maxlength="500" placeholder="https://…"></div>
                <div class="cp-campo"><label for="cot_prov">Proveedor</label><input type="text" class="cp-control" id="cot_prov" name="proveedor" maxlength="150" list="lista_proveedores" placeholder="Si pegas el enlace, puede quedar vacío"></div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="cot_monto">Total con IVA (Q, opcional con archivo)</label><input type="text" class="cp-control" id="cot_monto" name="monto" inputmode="decimal"></div>
                    <div class="cp-campo"><label for="cot_entrega">Entrega</label><input type="text" class="cp-control" id="cot_entrega" name="entrega" maxlength="60" placeholder="Ej. 2 días hábiles"></div>
                </div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="cot_garantia">Garantía</label><input type="text" class="cp-control" id="cot_garantia" name="garantia" maxlength="60" placeholder="Ej. 12 meses"></div>
                    <div class="cp-campo"><label for="cot_nota">Nota</label><input type="text" class="cp-control" id="cot_nota" name="nota" maxlength="300"></div>
                </div>
                <div class="cp-campo"><span class="cp-etiqueta">Cotización (PDF o foto)</span><input type="file" id="cot_archivo" name="archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube la cotización" data-ayuda="Si la adjuntas, lo demás es opcional · máx. 5 MB"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Agregar</button>
            </footer>
        </form>
    </dialog>

    <!-- Registrar la compra -->
    <dialog class="cp-dialogo" id="dlg_comprar" aria-labelledby="dlg_comprar_t">
        <form id="form_comprar" method="dialog" novalidate>
            <header><h2 id="dlg_comprar_t">Registrar la compra</h2><p>Datos de la factura. Al recibirla, lo comprado entra a la bodega.</p></header>
            <div class="cp-dialogo-cuerpo">
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="com_prov">Proveedor</label><input type="text" class="cp-control" id="com_prov" name="proveedor" maxlength="150" list="lista_proveedores" required></div>
                    <div class="cp-campo"><label for="com_fact">Serie y número de factura</label><input type="text" class="cp-control" id="com_fact" name="factura" maxlength="40" required></div>
                </div>
                <div class="cp-campo"><span class="cp-etiqueta">Precio real por unidad (Q)</span><div id="com_precios" class="cp-lista-simple"></div></div>
                <div class="cp-campos-2">
                    <div class="cp-campo"><label for="com_total">Total pagado (Q)</label><input type="text" class="cp-control" id="com_total" name="total_real" inputmode="decimal" required></div>
                    <div class="cp-campo"><span class="cp-etiqueta">Factura (opcional)</span><input type="file" id="com_archivo" name="factura_archivo" accept="application/pdf,image/jpeg,image/png,image/webp" data-cp-archivo data-texto="Sube la factura"></div>
                </div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar compra</button>
            </footer>
        </form>
    </dialog>

    <!-- Configuración: quién hace cada paso y montos (solo administrador) -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_config" aria-labelledby="dlg_config_t">
        <form id="form_config" method="dialog" novalidate>
            <header><h2 id="dlg_config_t">Montos de compras</h2><p>Quién aprueba cada paso se asigna en <b>Permisos</b>. Si nadie tiene un paso, lo hace el Administrador del sistema.</p></header>
            <div class="cp-dialogo-cuerpo" id="config_cuerpo"></div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario">Guardar</button>
            </footer>
        </form>
    </dialog>

    <datalist id="lista_proveedores"></datalist>

    <?php require_once("../MainJs/js.php");?>
    <script src="compras.js?v=<?php echo filemtime(__DIR__."/compras.js"); ?>"></script>
</body>
</html>
