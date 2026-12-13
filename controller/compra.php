<?php
    /* Solicitudes de compra. Cualquiera pide; cada paso lo hace quien le toca
       (el servidor lo decide en Compra::le_toca). Avisa por notificación al siguiente. */
    require_once("../config/conexion.php");
    require_once("../models/Compra.php");
    require_once("../models/Prioridad.php");
    require_once("../models/Archivo.php");
    /* Ver una factura o comprobante: se abre en otra pestaña, por eso responde como vista */
    if (($_GET["op"] ?? "") === "archivo"){
        requiere_sesion("vista");
        $compra = new Compra();
        $sol_id = $compra->archivo_de((int)($_GET["id"] ?? 0)) ?: $compra->archivo_cotizacion_de((int)($_GET["id"] ?? 0));
        $s = $sol_id ? $compra->solicitud($sol_id) : null;
        if ($s === null || !$compra->puede_ver($s, usuario_actual_id(), es_admin(), $compra->cache_permisos(usuario_actual_id()))){
            auth_denegar(404, "vista", "El archivo no existe.");
        }
        $a = (new Archivo())->info((int)$_GET["id"]);
        if ($a === null){ auth_denegar(404, "vista", "El archivo no existe."); }
        (new Archivo())->enviar($a);
    }
    requiere_sesion("ajax");
    header("Content-Type: application/json; charset=utf-8");
    $compra = new Compra();
    $yo = usuario_actual_id();

    function com_ok($extra = array()){ echo json_encode(array_merge(array("status" => "ok"), $extra)); exit(); }
    /* Responde YA (la pantalla no espera) y sigue en segundo plano con la bitácora y los avisos.
       Cada consulta a TiDB tarda ~150 ms: así quien aprueba no paga los avisos a los demás. */
    function com_responder($extra = array()){
        $json = json_encode(array_merge(array("status" => "ok"), $extra));
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE){ session_write_close(); }
        @ini_set("zlib.output_compression", "0");
        header("Content-Encoding: identity");
        header("Content-Length: ".strlen($json));
        header("Connection: close");
        echo $json;
        while (ob_get_level() > 0){ ob_end_flush(); }
        flush();
        if (function_exists("fastcgi_finish_request")){ fastcgi_finish_request(); }
    }
    /* Lista de solicitudes que la persona puede ver, con lo que le toca */
    function com_lista(Compra $compra, $yo){
        $cache = $compra->cache_permisos($yo);
        $lista = array();
        foreach ($compra->solicitudes() as $s){
            if (!$compra->puede_ver($s, $yo, es_admin(), $cache)){ continue; }
            $s["folio"] = $s["sol_folio"] ?: com_folio($s["sol_id"]);
            $s["mia"] = (int)$s["usu_id"] === $yo;
            $s["me_toca"] = $compra->le_toca($s, $yo, es_admin());
            $s["nivel"] = Compra::nivel($s);
            unset($s["areas_revisan"]);
            $lista[] = $s;
        }
        return $lista;
    }
    /* Enlace http(s) válido; "" si viene vacío, false si no sirve */
    function com_enlace($campo){
        $v = trim(mb_substr((string)($_POST[$campo] ?? ""), 0, 500));
        if ($v === ""){ return ""; }
        if (!preg_match('~^https?://~i', $v) || filter_var($v, FILTER_VALIDATE_URL) === false){ return false; }
        return $v;
    }
    function com_dominio($url){ return preg_replace('~^www\.~', '', (string)parse_url((string)$url, PHP_URL_HOST)) ?: "Tienda en línea"; }
    function com_error($m){ echo json_encode(array("status" => "error", "message" => $m)); exit(); }
    function com_texto($c, $max){ return trim(mb_substr((string)($_POST[$c] ?? ""), 0, $max)); }
    function com_dinero($valor){
        $v = str_replace(array("Q", ",", " "), "", (string)$valor);
        return ($v === "" || !is_numeric($v) || (float)$v < 0) ? null : round((float)$v, 2);
    }
    /* Solicitud que la persona puede ver; si no, 403/404 */
    function com_solicitud(Compra $compra, $sol_id){
        $s = $compra->solicitud($sol_id);
        if ($s === null){ auth_denegar(404, "ajax", "La solicitud no existe."); }
        if (!$compra->puede_ver($s, usuario_actual_id(), es_admin(), $compra->cache_permisos(usuario_actual_id()))){
            auth_denegar(403, "ajax", "No participas en esta solicitud.");
        }
        return $s;
    }
    function com_le_toca(Compra $compra, array $s){
        if (!$compra->le_toca($s, usuario_actual_id(), es_admin())){
            auth_denegar(403, "ajax", "Este paso no te corresponde o la solicitud ya cambió. Recarga la página.");
        }
    }
    function com_folio($id){ return Compra::folio($id); }
    function com_url($id){ return "../Compras/?sol=".(int)$id; }
    /* Avisa a quien le toca el paso actual (y a quien la pidió, si cambia algo de su solicitud) */
    function com_avisar(Compra $compra, $sol_id, $titulo_pidio = null){
        $s = $compra->solicitud($sol_id);
        $textos = array("revision" => "Revisión técnica pendiente", "por_aprobar" => "Compra por aprobar", "gerencia" => "Compra por aprobar (Gerencia)",
                        "aprobada" => "Compra aprobada: realizar la compra", "comprada" => "Compra por recibir", "recibida" => "Compra por liquidar",
                        "devuelta" => "Tu solicitud fue devuelta");
        if (isset($textos[$s["sol_estado"]])){
            notificar($compra->responsables_actuales($s), "compra_".$s["sol_estado"], $textos[$s["sol_estado"]]." · ".com_folio($sol_id),
                      mb_substr((string)$s["resumen"], 0, 250), com_url($sol_id), $sol_id);
        }
        if ($titulo_pidio !== null){
            notificar(array((int)$s["usu_id"]), "compra_estado", $titulo_pidio." · ".com_folio($sol_id), mb_substr((string)$s["resumen"], 0, 250), com_url($sol_id), $sol_id);
        }
    }

    /* Renglones del formulario: [{catart_id, art_id, descrip, cantidad, precio}] */
    function com_renglones(){
        $bodega = new Bodega();
        $lista = json_decode((string)($_POST["renglones"] ?? "[]"), true);
        if (!is_array($lista) || !$lista){ com_error("Agrega al menos un artículo."); }
        if (count($lista) > 50){ com_error("Máximo 50 renglones por solicitud."); }
        $r = array();
        foreach ($lista as $x){
            $cat = (int)($x["catart_id"] ?? 0);
            $art = (int)($x["art_id"] ?? 0);
            $desc = trim(mb_substr((string)($x["descrip"] ?? ""), 0, 200));
            $cant = (int)($x["cantidad"] ?? 0);
            $precio = com_dinero($x["precio"] ?? "");
            if ($art > 0){
                $a = $bodega->articulo($art);
                if ($a === null){ com_error("Un artículo elegido ya no existe."); }
                $cat = (int)$a["catart_id"];
                if ($desc === ""){ $desc = $a["art_nom"]; }
            }
            if (!$bodega->categoria_existe($cat)){ com_error("Elige la categoría de cada artículo."); }
            if ($desc === ""){ com_error("Describe cada artículo."); }
            if ($cant <= 0 || $cant > 100000){ com_error("La cantidad de \"".$desc."\" no es válida."); }
            if ($precio === null){ com_error("Escribe el precio aproximado por unidad de \"".$desc."\"."); }
            $r[] = array("catart_id" => $cat, "art_id" => $art ?: null, "descrip" => $desc, "cantidad" => $cant, "precio" => $precio);
        }
        return $r;
    }

    switch ($_GET["op"] ?? "") {

        /* Lista (solo las que la persona puede ver) y catálogos del formulario */
        /* Solo la lista (después de aprobar, comprar...): sin volver a pedir los catálogos */
        case "lista":
            echo json_encode(array("solicitudes" => com_lista($compra, $yo)));
            break;

        case "inicio":
            $lista = com_lista($compra, $yo);
            $bodega = new Bodega();
            echo json_encode(array(
                "solicitudes" => $lista,
                "categorias"  => $bodega->categorias(),
                "articulos"   => $bodega->articulos(),
                "bodegas"     => $bodega->todas(),
                "prioridades" => (new Prioridad())->listar(),
                "proveedores" => $compra->proveedores(),
                "admin"       => es_admin(),
                "yo"          => $yo,
                "montos"      => array(
                    "jefe_unidad" => (float)config_valor("compra_jefe_agencia_max_unidad", 500),
                    "jefe_total"  => (float)config_valor("compra_jefe_agencia_max_total", 1500),
                    "gerencia"    => (float)config_valor("compra_gerencia_desde_total", 5000),
                ),
            ));
            break;

        /* Quién aprobaría una solicitud de esta persona (nombres), al abrir "Nueva solicitud" */
        case "aprobadores":
            require_once("../models/Area.php");
            $o = (new Area())->area_principal($yo);
            $por_sede = $o["area_id"] ? (int)$compra->area_por_sede((int)$o["area_id"]) : 0;
            echo json_encode(array(
                "jefes"    => ($por_sede && $o["sede_id"]) ? $compra->nombres(array_diff($compra->jefes_sede((int)$o["sede_id"]), array($yo))) : array(),
                "admin"    => $compra->nombres(array_diff($compra->encargados_paso("compra_aprobar"), array($yo))),
                "gerencia" => $compra->nombres(array_diff($compra->encargados_paso("compra_gerencia"), array($yo))),
            ));
            break;

        case "detalle":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            $s["folio"] = $s["sol_folio"] ?: com_folio($s["sol_id"]);
            $s["nivel"] = Compra::nivel($s);
            $s["me_toca"] = $compra->le_toca($s, $yo, es_admin());
            $s["mia"] = (int)$s["usu_id"] === $yo;
            $renglones = $compra->renglones($s["sol_id"]);
            /* Antes de comprar: ¿hay existencia de lo pedido en alguna bodega? */
            $bodega = new Bodega();
            foreach ($renglones as &$r){ $r["donde_hay"] = $r["art_id"] ? $bodega->donde_hay($r["art_id"]) : array(); }
            unset($r);
            echo json_encode(array("solicitud" => $s, "renglones" => $renglones, "archivos" => $compra->archivos($s["sol_id"]),
                                   "cotizaciones" => $compra->cotizaciones($s["sol_id"]), "pasos" => $compra->pasos($s["sol_id"]),
                                   "comentarios" => $compra->comentarios($s["sol_id"])));
            break;

        /* Nueva solicitud, o corregida y reenviada si estaba devuelta */
        case "guardar":
            $sol_id = (int)($_POST["sol_id"] ?? 0);
            $motivo = com_texto("motivo", 2000);
            $prio = (int)($_POST["prio_id"] ?? Prioridad::NORMAL);
            $bod_id = (int)($_POST["bod_id"] ?? 0);
            $regularizar = !empty($_POST["regularizar"]) && $sol_id === 0;
            if ($motivo === ""){ com_error("Explica para qué se necesita."); }
            if (!(new Prioridad())->existe($prio)){ com_error("Elige la urgencia."); }
            if ($bod_id > 0 && (new Bodega())->bodega($bod_id) === null){ com_error("La bodega elegida no es válida."); }
            $renglones = com_renglones();
            $cats = array();
            foreach ((new Bodega())->categorias() as $c){ $cats[(int)$c["catart_id"]] = $c["area_revisa_id"]; }
            $revisan = array_filter(array_map(function ($r) use ($cats){ return $cats[$r["catart_id"]] ?? null; }, $renglones));
            $d = array("motivo" => $motivo, "prio_id" => $prio, "bod_id" => $bod_id ?: null,
                       "estado" => Compra::estado_inicial($revisan, $regularizar), "regularizar" => $regularizar,
                       "total_real" => null, "factura" => null, "proveedor" => null, "tick_id" => null,
                       "comentario" => $sol_id ? (com_texto("comentario", 500) ?: "Corregida y reenviada") : null);
            if ($sol_id > 0){
                $s = com_solicitud($compra, $sol_id);
                if ((int)$s["usu_id"] !== $yo || $s["sol_estado"] !== "devuelta"){ com_error("Solo quien la pidió puede corregirla, y solo si fue devuelta."); }
                $d["estado"] = Compra::estado_inicial($revisan, (int)$s["sol_regularizar"] === 1);
            } else {
                /* Área y sede de quien la pide (foto al crearla) */
                require_once("../models/Area.php");
                $origen = (new Area())->area_principal($yo);
                $d["area_id"] = $origen["area_id"] ?? null;
                $d["sede_id"] = $origen["sede_id"] ?? null;
                $tick = (int)($_POST["tick_id"] ?? 0);
                if ($tick > 0){
                    require_once("../models/Ticket.php");
                    $d["tick_id"] = requiere_acceso_ticket(new Ticket(), $tick);
                }
                if ($regularizar){
                    $d["proveedor"] = com_texto("proveedor", 150);
                    $d["factura"] = com_texto("factura", 40);
                    $d["total_real"] = com_dinero($_POST["total_real"] ?? "");
                    $ubic = com_texto("ubicacion", 200);
                    if ($ubic === ""){ com_error("Indica dónde está ahora lo que compraste."); }
                    $d["motivo"] .= "\nUbicación actual: ".$ubic;
                    if ($d["proveedor"] === "" || $d["factura"] === "" || $d["total_real"] === null){
                        com_error("Para regularizar una compra ya hecha escribe el proveedor, el número de factura y el total pagado.");
                    }
                    if (($m = Archivo::validar($_FILES["factura_archivo"] ?? null)) !== null){ com_error("Factura o comprobante: ".$m); }
                }
            }
            /* Opción sugerida al pedir: enlace de la tienda, proveedor y precio (opcional) */
            $op_enlace = com_enlace("op_enlace");
            if ($op_enlace === false){ com_error("El enlace de la opción sugerida no es válido (debe empezar con http:// o https://)."); }
            $op_prov = com_texto("op_proveedor", 150);
            $id = $compra->guardar($d, $renglones, $sol_id);
            if ($sol_id === 0 && ($op_enlace || $op_prov !== "")){
                $op_monto = com_dinero($_POST["op_monto"] ?? "");
                $compra->agregar_cotizacion($id, array("proveedor" => $op_prov !== "" ? $op_prov : com_dominio($op_enlace), "entrega" => null, "garantia" => null,
                    "monto" => $op_monto !== null ? $op_monto : array_sum(array_map(function ($r){ return $r["cantidad"] * $r["precio"]; }, $renglones)),
                    "nota" => "Opción sugerida por quien pide", "enlace" => $op_enlace ?: null));
            }
            if ($regularizar){ $compra->adjuntar($id, (new Archivo())->guardar($_FILES["factura_archivo"], $yo), "factura"); }
            bitacora($regularizar ? "compra_regularizada" : ($sol_id ? "compra_reenviada" : "compra_solicitada"), "compra", $id, com_folio($id));
            if ($d["tick_id"]){
                (new Ticket())->insert_evento($d["tick_id"], $yo, "Se solicitó la compra ".com_folio($id));
            }
            com_responder(array("sol_id" => $id, "folio" => com_folio($id)));
            com_avisar($compra, $id);
            exit();
            break;

        /* Revisión técnica, aprobación o Gerencia: aprobar / devolver / rechazar */
        case "decidir":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            com_le_toca($compra, $s);
            $decision = (string)($_POST["decision"] ?? "");
            $comentario = com_texto("comentario", 500);
            $estado = $s["sol_estado"];
            if (!in_array($estado, array("revision", "por_aprobar", "gerencia"), true)){ com_error("Esta solicitud no está esperando una decisión."); }
            if (!in_array($decision, array("aprobar", "devolver", "rechazar"), true)){ com_error("Decisión no válida."); }
            if ($decision !== "aprobar" && $comentario === ""){ com_error("Explica el motivo."); }
            $paso = array("revision" => "revision", "por_aprobar" => "aprobacion", "gerencia" => "gerencia")[$estado];
            if ($decision === "aprobar"){
                if ($estado === "revision"){ $nuevo = "por_aprobar"; }
                else {
                    $grande = (float)$s["sol_total_est"] >= (float)config_valor("compra_gerencia_desde_total", 5000)
                           || ((float)$s["sol_total_real"] >= (float)config_valor("compra_gerencia_desde_total", 5000));
                    if ($estado === "por_aprobar" && $grande){ $nuevo = "gerencia"; }
                    else { $nuevo = (int)$s["sol_regularizar"] === 1 ? "comprada" : "aprobada"; }
                }
            } else {
                $nuevo = $decision === "devolver" ? "devuelta" : "rechazada";
            }
            $nombres = array("aprobar" => "aprobado", "devolver" => "devuelto", "rechazar" => "rechazado");
            if (!$compra->avanzar($s["sol_id"], $estado, $nuevo, $paso, $nombres[$decision], $comentario ?: null)){
                com_error("La solicitud ya cambió de estado. Recarga la página.");
            }
            com_responder(array("estado" => $nuevo));
            bitacora("compra_".$nombres[$decision], "compra", $s["sol_id"], com_folio($s["sol_id"])." · ".$paso.($comentario ? " · ".$comentario : ""));
            $aviso = array("aprobada" => "Tu solicitud fue aprobada", "comprada" => "Tu compra fue aprobada",
                           "rechazada" => "Tu solicitud no fue aprobada", "devuelta" => null)[$nuevo] ?? null;
            com_avisar($compra, $s["sol_id"], $aviso);
            exit();
            break;

        /* Opciones y cotizaciones: las agrega cualquiera que pueda ver la solicitud (su área en la central; toda la agencia fuera) */
        case "cotizacion":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            if (!in_array($s["sol_estado"], array("revision", "por_aprobar", "gerencia", "devuelta", "aprobada"), true)){ com_error("Ya no se pueden agregar opciones."); }
            if (viendo_como()){ com_error("No se agregan opciones mientras usas \"Ver como\"."); }
            $enlace = com_enlace("enlace");
            if ($enlace === false){ com_error("El enlace no es válido (debe empezar con http:// o https://)."); }
            $d = array("proveedor" => com_texto("proveedor", 150), "entrega" => com_texto("entrega", 60) ?: null,
                       "garantia" => com_texto("garantia", 60) ?: null, "monto" => com_dinero($_POST["monto"] ?? ""),
                       "nota" => com_texto("nota", 300) ?: null, "enlace" => $enlace ?: null);
            $hay = isset($_FILES["archivo"]) && $_FILES["archivo"]["error"] !== UPLOAD_ERR_NO_FILE;
            /* Con la cotización adjunta basta: el archivo ya trae proveedor y precio */
            if ($d["proveedor"] === "" && $enlace){ $d["proveedor"] = com_dominio($enlace); }
            if ($d["proveedor"] === "" && $hay){ $d["proveedor"] = "Cotización adjunta"; }
            if ($d["proveedor"] === ""){ com_error("Adjunta la cotización, pega el enlace o escribe el proveedor."); }
            if ($d["monto"] === null && $hay){ $d["monto"] = 0; }
            if ($d["monto"] === null){ com_error("Escribe el precio total, o adjunta la cotización."); }
            if ($hay && ($m = Archivo::validar($_FILES["archivo"])) !== null){ com_error("Cotización: ".$m); }
            if ($hay){ $d["arch_id"] = (new Archivo())->guardar($_FILES["archivo"], $yo); }
            $compra->agregar_cotizacion($s["sol_id"], $d);
            com_responder();
            bitacora("compra_opcion", "compra", $s["sol_id"], com_folio($s["sol_id"])." · ".$d["proveedor"]." · Q".number_format($d["monto"], 2));
            exit();

        /* Comentarios: cualquiera que pueda ver la solicitud */
        case "comentar":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            $texto = com_texto("texto", 1000);
            if ($texto === ""){ com_error("Escribe el comentario."); }
            if (viendo_como()){ com_error("No se comenta mientras usas \"Ver como\"."); }
            $compra->comentar($s["sol_id"], $yo, $texto);
            com_responder();
            bitacora("compra_comentario", "compra", $s["sol_id"], com_folio($s["sol_id"])." · ".mb_substr($texto, 0, 120));
            $para = array_values(array_diff($compra->participantes($s["sol_id"]), array($yo)));
            if ($para){ notificar($para, "compra_comentario", "Comentario en ".com_folio($s["sol_id"]), mb_substr($texto, 0, 250), com_url($s["sol_id"]), $s["sol_id"]); }
            exit();
            break;

        case "recomendar":
        case "quitar_cotizacion":
            $cot = $compra->cotizacion((int)($_POST["cot_id"] ?? 0));
            if ($cot === null){ com_error("La cotización no existe."); }
            $s = com_solicitud($compra, $cot["sol_id"]);
            if (!$compra->le_toca($s, $yo, es_admin()) && (int)$s["usu_id"] !== $yo){ auth_denegar(403, "ajax"); }
            if (!in_array($s["sol_estado"], array("revision", "por_aprobar", "gerencia", "devuelta", "aprobada"), true)){ com_error("Ya no se pueden cambiar las opciones."); }
            if ($_GET["op"] === "recomendar"){ $compra->recomendar($cot); } else { $compra->quitar_cotizacion($cot["cot_id"]); }
            com_ok();
            break;

        /* Compra realizada: proveedor, factura, total y precios reales */
        case "comprar":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            com_le_toca($compra, $s);
            if ($s["sol_estado"] !== "aprobada"){ com_error("La solicitud no está aprobada."); }
            $prov = com_texto("proveedor", 150);
            $fact = com_texto("factura", 40);
            $total = com_dinero($_POST["total_real"] ?? "");
            if ($prov === "" || $fact === "" || $total === null){ com_error("Escribe el proveedor, el número de factura y el total pagado."); }
            $hay_archivo = isset($_FILES["factura_archivo"]) && $_FILES["factura_archivo"]["error"] !== UPLOAD_ERR_NO_FILE;
            if ($hay_archivo && ($m = Archivo::validar($_FILES["factura_archivo"])) !== null){ com_error("Factura: ".$m); }
            $precios = array();
            foreach ((array)json_decode((string)($_POST["precios"] ?? "{}"), true) as $ren => $p){
                $v = com_dinero($p);
                if ($v !== null){ $precios[(int)$ren] = $v; }
            }
            if (!$compra->registrar_compra($s["sol_id"], $prov, $fact, $total, $precios, com_texto("comentario", 500) ?: null)){
                com_error("La solicitud ya cambió de estado. Recarga la página.");
            }
            if ($hay_archivo){ $compra->adjuntar($s["sol_id"], (new Archivo())->guardar($_FILES["factura_archivo"], $yo), "factura"); }
            com_responder();
            bitacora("compra_realizada", "compra", $s["sol_id"], com_folio($s["sol_id"])." · ".$prov." · factura ".$fact." · Q".number_format($total, 2));
            com_avisar($compra, $s["sol_id"], "Tu compra ya se realizó");
            exit();
            break;

        /* Recepción: entra a bodega o se registra como activo */
        case "recibir":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            com_le_toca($compra, $s);
            if ($s["sol_estado"] !== "comprada"){ com_error("La compra todavía no está realizada."); }
            if (!$compra->recibir($s, com_texto("comentario", 500) ?: null)){ com_error("La solicitud ya cambió de estado. Recarga la página."); }
            com_responder();
            bitacora("compra_recibida", "compra", $s["sol_id"], com_folio($s["sol_id"]).($s["bod_nom"] ? " · ".$s["bod_nom"] : ""));
            com_avisar($compra, $s["sol_id"], "Tu compra ya se recibió");
            exit();
            break;

        case "liquidar":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            com_le_toca($compra, $s);
            if (!$compra->avanzar($s["sol_id"], "recibida", "liquidada", "liquidacion", "hecho", com_texto("comentario", 500) ?: null)){
                com_error("La solicitud no está lista para liquidar.");
            }
            bitacora("compra_liquidada", "compra", $s["sol_id"], com_folio($s["sol_id"]));
            com_ok();
            break;

        /* Quien la pidió la cancela mientras nadie la haya aprobado */
        case "cancelar":
            $s = com_solicitud($compra, (int)($_POST["sol_id"] ?? 0));
            if ((int)$s["usu_id"] !== $yo){ auth_denegar(403, "ajax", "Solo quien la pidió puede cancelarla."); }
            if (!in_array($s["sol_estado"], array("revision", "por_aprobar", "devuelta"), true)){ com_error("Ya no se puede cancelar."); }
            $compra->avanzar($s["sol_id"], $s["sol_estado"], "cancelada", "enviada", "cancelada", com_texto("comentario", 500) ?: null);
            bitacora("compra_cancelada", "compra", $s["sol_id"], com_folio($s["sol_id"]));
            com_ok();
            break;

        /* ===== Configuración (solo Administrador del sistema) ===== */
        case "config":
            requiere_rol(array(ROL_ADMIN));
            echo json_encode(array("config" => $compra->config()));
            break;

        case "config_guardar":
            requiere_rol(array(ROL_ADMIN));
            foreach ($compra->config() as $c){
                if (!isset($_POST["cfg_".$c["cfg_clave"]])){ continue; }
                $v = com_dinero($_POST["cfg_".$c["cfg_clave"]]);
                if ($v === null){ com_error("Revisa el valor de: ".$c["cfg_descrip"]); }
                $compra->guardar_config($c["cfg_clave"], (string)$v);
            }
            bitacora("config_compras", "config", null, "Montos de compras");
            com_ok();
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
