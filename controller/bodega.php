<?php
    /* Bodegas e inventario. Cada operación comprueba que la persona maneja esa bodega
       (área + sede, persona designada o Administrador del sistema). */
    require_once("../config/conexion.php");
    require_once("../models/Bodega.php");
    /* Ver el acta firmada de una baja (se abre en otra pestaña) */
    if (($_GET["op"] ?? "") === "acta"){
        requiere_sesion("vista");
        require_once("../models/Archivo.php");
        $act = (new Bodega())->activo_por_acta((int)($_GET["id"] ?? 0));
        if ($act === null || (!es_admin() && !es_soporte() && !(new Bodega())->mis_bodegas(usuario_actual_id(), false))){ auth_denegar(404, "vista", "El acta no existe."); }
        $a = (new Archivo())->info((int)$act["arch_acta"]);
        if ($a === null){ auth_denegar(404, "vista", "El acta no existe."); }
        (new Archivo())->enviar($a);
    }
    requiere_sesion("ajax");
    header("Content-Type: application/json; charset=utf-8");
    $bodega = new Bodega();
    $yo = usuario_actual_id();

    function bod_ok($extra = array()){ echo json_encode(array_merge(array("status" => "ok"), $extra)); exit(); }
    function bod_error($mensaje){ echo json_encode(array("status" => "error", "message" => $mensaje)); exit(); }
    function bod_texto($campo, $max){ return trim(mb_substr((string)($_POST[$campo] ?? ""), 0, $max)); }
    function bod_entero($campo){ return (int)($_POST[$campo] ?? 0); }
    function bod_dinero($campo){
        $v = str_replace(array("Q", ",", " "), "", (string)($_POST[$campo] ?? ""));
        return ($v === "" || !is_numeric($v) || (float)$v < 0) ? null : round((float)$v, 2);
    }
    /* "33.33" -> 33.33 (0 a 100); vacío -> null (usa el de la categoría) */
    function bod_porcentaje($campo){
        $v = str_replace(array("%", " ", ","), array("", "", "."), (string)($_POST[$campo] ?? ""));
        if ($v === ""){ return null; }
        if (!is_numeric($v) || (float)$v < 0 || (float)$v > 100){ bod_error("El porcentaje debe estar entre 0 y 100."); }
        return round((float)$v, 2);
    }
    function bod_fecha($campo){
        $v = (string)($_POST[$campo] ?? "");
        if ($v === ""){ return null; }
        $d = DateTime::createFromFormat("!Y-m-d", $v);
        if (!$d || $d->format("Y-m-d") !== $v){ bod_error("La fecha no es válida."); }
        return $v;
    }
    /* Bodega pedida que la persona maneja; si no, 403 */
    function bod_mia(Bodega $bodega, $bod_id){
        if (!$bodega->maneja(usuario_actual_id(), es_admin(), $bod_id)){
            auth_denegar(403, "ajax", "No manejas esta bodega.");
        }
        return $bodega->bodega($bod_id);
    }
    function bod_articulo(Bodega $bodega, $art_id){
        $a = $bodega->articulo($art_id);
        if ($a === null){ bod_error("Elige un artículo."); }
        return $a;
    }
    /* Si quedó en el mínimo o debajo, avisa a quienes manejan la bodega */
    function bod_avisar_minimo(Bodega $bodega, array $b, array $a){
        foreach ($bodega->existencias($b["bod_id"]) as $x){
            if ((int)$x["art_id"] === (int)$a["art_id"] && (int)$x["bajo"] === 1){
                notificar($bodega->encargados($b["bod_id"]), "stock_bajo", "Queda poco: ".$a["art_nom"],
                          "Existencia ".$x["exi_cantidad"]." (mínimo ".$x["exi_minimo"].") en ".$b["bod_nom"].". Hay que comprar más.", "../Bodega/?bod=".(int)$b["bod_id"], $b["bod_id"]);
            }
        }
    }
    function bod_cantidad(){
        $c = bod_entero("cantidad");
        if ($c <= 0 || $c > 100000){ bod_error("La cantidad debe ser mayor que cero."); }
        return $c;
    }
    /* Activos: los ve completos el administrador e Informática; el resto, los de sus sedes */
    function bod_ver_todos_activos(){ return es_admin() || es_soporte(); }

    switch ($_GET["op"] ?? "") {

        /* Datos iniciales de la pantalla */
        case "inicio":
            $mias = $bodega->mis_bodegas($yo, es_admin());
            require_once("../models/Usuario.php");
            require_once("../models/Area.php");
            echo json_encode(array(
                "bodegas"     => $mias,
                "todas"       => $bodega->todas(),
                "categorias"  => $bodega->categorias(),
                "articulos"   => $bodega->articulos(),
                "cuentas"     => $bodega->cuentas(),
                "personas"    => (new Usuario())->directorio(),
                "areas"       => array_map(function ($a){ return array("area_id" => $a["area_id"], "area_nom" => $a["area_nom"]); }, (new Area())->areas()),
                "sedes"       => array_map(function ($s){ return array("sede_id" => $s["sede_id"], "sede_nom" => $s["sede_nom"]); }, (new Area())->sedes()),
                "activo_desde"=> (float)config_valor("activo_desde_valor", 500),
                "admin"       => es_admin(),
            ));
            break;

        /* Existencias e indicadores de una bodega */
        case "bodega":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            echo json_encode(array(
                "bodega"      => $b,
                "indicadores" => $bodega->indicadores($b["bod_id"], $b["sede_id"]),
                "existencias" => $bodega->existencias($b["bod_id"]),
            ));
            break;

        case "movimientos":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            echo json_encode($bodega->movimientos($b["bod_id"]));
            break;

        case "prestamos":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            echo json_encode($bodega->prestamos($b["bod_id"]));
            break;

        case "activos":
            if (!bod_ver_todos_activos() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax"); }
            echo json_encode($bodega->activos($yo, bod_ver_todos_activos()));
            break;

        /* Dónde hay existencia de un artículo (para sugerir traslado en vez de comprar) */
        case "donde_hay":
            echo json_encode($bodega->donde_hay(bod_entero("art_id")));
            break;

        /* Artículo nuevo en el catálogo (o el existente con el mismo nombre) */
        case "articulo_nuevo":
            if (!es_admin() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax", "Solo quien maneja una bodega agrega artículos."); }
            $cat = bod_entero("catart_id");
            $nom = bod_texto("art_nom", 150);
            if (!$bodega->categoria_existe($cat)){ bod_error("Elige la categoría."); }
            if ($nom === ""){ bod_error("Escribe el nombre del artículo."); }
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $c = bod_cantidad();
            $area = bod_entero("para_area");
            $costo = bod_dinero("art_precio_ref");
            if ($costo === null && trim((string)($_POST["art_precio_ref"] ?? "")) !== ""){ bod_error("El costo no es válido."); }
            $origen = (string)($_POST["origen"] ?? "");
            if (!in_array($origen, array("Compra", "Existencia inicial", "Donación recibida"), true)){ bod_error("Indica de dónde viene."); }
            /* ¿Queda en una bodega (la mía u otra agencia) o se usa de una vez en un área? */
            if (($_POST["destino_tipo"] ?? "") === "uso"){
                if ($area <= 0){ bod_error("Elige el área que lo va a usar."); }
                $destino = array("area" => $area);
            } else {
                $otra = $bodega->bodega(bod_entero("destino") ?: (int)$b["bod_id"]);
                if ($otra === null){ bod_error("Elige la bodega donde queda."); }
                $destino = array("bodega" => (int)$otra["bod_id"]);
                /* Si también maneja la otra bodega, entra directo ahí (sin traslado) */
                if ($destino["bodega"] !== (int)$b["bod_id"] && $bodega->maneja($yo, es_admin(), $destino["bodega"])){ $b = $otra; }
            }
            $cta = bod_entero("cta_id") ?: null;
            if ($cta !== null && !$bodega->cuenta_valida($cta, array("anticipado", "gasto"))){ bod_error("La cuenta contable no es válida."); }
            $nota = bod_texto("nota", 200);
            $extra = array("motivo" => $origen.($nota !== "" ? " · ".$nota : ""), "para_area" => $area > 0 ? $area : null, "cta_id" => $cta, "costo" => $costo,
                           "proveedor" => bod_texto("proveedor", 120) ?: null, "factura" => bod_texto("factura", 40) ?: null, "fech_compra" => bod_fecha("fech_compra"));
            $id = $bodega->asegurar_articulo($cat, $nom, bod_texto("art_unidad", 20) ?: "unidad", $costo);
            $a = bod_articulo($bodega, $id);
            $bodega->ingresar($b["bod_id"], $a["art_id"], $c, $extra, $destino);
            if (isset($destino["bodega"]) && bod_entero("minimo") > 0){ $bodega->fijar_minimo($destino["bodega"], $a["art_id"], bod_entero("minimo")); }
            bitacora("bodega_entrada", "bodega", $destino["bodega"] ?? $b["bod_id"], "+".$c." ".$a["art_nom"].(isset($destino["area"]) ? " · uso inmediato" : ""));
            if (isset($destino["bodega"]) && $destino["bodega"] !== (int)$b["bod_id"]){
                notificar($bodega->encargados($destino["bodega"]), "bodega_traslado", "Te enviaron ".$c." ".$a["art_nom"],
                          "Desde ".$b["bod_nom"], "../Bodega/?bod=".$destino["bodega"], $destino["bodega"]);
            }
            bod_ok(array("art_id" => $id, "articulos" => $bodega->articulos()));
            break;

        /* Ingreso a bodega (compra sin solicitud, donación recibida, existencia inicial) */
        case "entrada":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $c = bod_cantidad();
            $motivo = bod_texto("motivo", 300);
            if ($motivo === ""){ bod_error("Indica de dónde viene (compra, existencia inicial, donación...)."); }
            $bodega->movimiento($b["bod_id"], $a["art_id"], "entrada", $c, array("motivo" => $motivo));
            bitacora("bodega_entrada", "bodega", $b["bod_id"], "+".$c." ".$a["art_nom"]." · ".$motivo);
            bod_ok();
            break;

        /* Entrega a una persona o área (o salida de promocionales para una campaña) */
        case "salida":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $c = bod_cantidad();
            $para = bod_entero("para_usu");
            $area = bod_entero("para_area");
            $campania = bod_texto("campania", 120);
            $motivo = bod_texto("motivo", 300);
            if ($para <= 0 && $area <= 0 && $campania === ""){ bod_error("Indica a quién se entrega (persona, área o campaña)."); }
            $id = $bodega->movimiento($b["bod_id"], $a["art_id"], "salida", -$c, array(
                "para_usu" => $para ?: null, "para_area" => $area ?: null, "campania" => $campania ?: null, "motivo" => $motivo ?: null));
            if ($id === false){ bod_error("No hay suficiente existencia de ".$a["art_nom"]."."); }
            bitacora("bodega_salida", "bodega", $b["bod_id"], "-".$c." ".$a["art_nom"].($campania ? " · campaña ".$campania : ""));
            bod_avisar_minimo($bodega, $b, $a);
            bod_ok();
            break;

        /* Conteo físico: deja la existencia en la cantidad contada */
        case "ajuste":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $real = bod_entero("real");
            $motivo = bod_texto("motivo", 300);
            if ($real < 0){ bod_error("La cantidad contada no puede ser negativa."); }
            if ($motivo === ""){ bod_error("Explica el motivo del ajuste."); }
            $r = $bodega->ajustar($b["bod_id"], $a["art_id"], $real, $motivo);
            if ($r !== 0){ bitacora("bodega_ajuste", "bodega", $b["bod_id"], $a["art_nom"]." → ".$real." · ".$motivo); }
            bod_ok();
            break;

        case "traslado":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $c = bod_cantidad();
            $destino = $bodega->bodega(bod_entero("destino"));
            if ($destino === null || (int)$destino["bod_id"] === (int)$b["bod_id"]){ bod_error("Elige la bodega de destino."); }
            if (!$bodega->trasladar($b["bod_id"], $destino["bod_id"], $a["art_id"], $c, bod_texto("motivo", 300) ?: null)){
                bod_error("No hay suficiente existencia de ".$a["art_nom"].".");
            }
            bitacora("bodega_traslado", "bodega", $b["bod_id"], $c." ".$a["art_nom"]." → ".$destino["bod_nom"]);
            bod_avisar_minimo($bodega, $b, $a);
            notificar($bodega->encargados($destino["bod_id"]), "bodega_traslado", "Te enviaron ".$c." ".$a["art_nom"],
                      "Desde ".$b["bod_nom"], "../Bodega/?bod=".(int)$destino["bod_id"], $destino["bod_id"]);
            bod_ok();
            break;

        case "minimo":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $bodega->fijar_minimo($b["bod_id"], $a["art_id"], bod_entero("minimo"));
            bod_ok();
            break;

        /* Préstamo (carpas, vallas...): sale y queda pendiente de devolver */
        case "prestar":
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $c = bod_cantidad();
            $resp = bod_entero("usu_resp");
            $evento = bod_texto("evento", 200);
            require_once("../models/Usuario.php");
            if (!(new Usuario())->activo($resp)){ bod_error("Elige a la persona responsable."); }
            if ($evento === ""){ bod_error("Indica para qué evento o actividad."); }
            if ($bodega->prestar($b["bod_id"], $a["art_id"], $c, $resp, $evento, bod_fecha("devolver")) === false){
                bod_error("No hay suficiente existencia de ".$a["art_nom"].".");
            }
            bitacora("bodega_prestamo", "bodega", $b["bod_id"], $c." ".$a["art_nom"]." · ".$evento);
            bod_ok();
            break;

        case "devolver":
            $p = $bodega->prestamo(bod_entero("pres_id"));
            if ($p === null){ bod_error("El préstamo no existe."); }
            $b = bod_mia($bodega, $p["bod_id"]);
            $estado = bod_texto("estado_vuelta", 300);
            if ($estado === ""){ bod_error("Indica cómo volvió (completo, dañado...)."); }
            if (!$bodega->devolver($p, $estado)){ bod_error("Este préstamo ya estaba devuelto."); }
            bitacora("bodega_devolucion", "bodega", $b["bod_id"], "Préstamo ".$p["pres_id"]." · ".$estado);
            bod_ok();
            break;

        /* Alta o edición de un activo (equipo, mueble...) */
        case "activo_guardar":
            if (!bod_ver_todos_activos() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax"); }
            $id = bod_entero("act_id");
            $estado = (string)($_POST["act_estado"] ?? "en_uso");
            $d = array(
                "act_codigo"      => strtoupper(bod_texto("act_codigo", 30)),
                "art_id"          => bod_entero("art_id") ?: null,
                "act_descrip"     => bod_texto("act_descrip", 200),
                "catart_id"       => bod_entero("catart_id") ?: null,
                "act_tipo"        => bod_texto("act_tipo", 80) ?: null,
                "act_marca"       => bod_texto("act_marca", 80) ?: null,
                "act_modelo"      => bod_texto("act_modelo", 80) ?: null,
                "act_depreciacion"=> bod_porcentaje("act_depreciacion"),
                "act_amortizable" => empty($_POST["act_no_amortizable"]) ? 1 : 0,
                "act_serie"       => bod_texto("act_serie", 80) ?: null,
                "act_valor"       => bod_dinero("act_valor"),
                "usu_resp"        => bod_entero("usu_resp") ?: null,
                "area_id"         => bod_entero("area_id") ?: null,
                "sede_id"         => bod_entero("sede_id") ?: null,
                "act_estado"      => in_array($estado, array("en_uso", "bodega", "reparacion"), true) ? $estado : "en_uso",
                "act_equipo"      => strtoupper(bod_texto("act_equipo", 40)) ?: null,
                "act_rustdesk_id" => preg_replace('/\D/', '', bod_texto("act_rustdesk_id", 20)) ?: null,
                "fech_compra"     => bod_fecha("fech_compra"),
                "bod_id"          => null,
                "act_condicion"   => in_array($_POST["act_condicion"] ?? "", Bodega::CONDICIONES, true) ? $_POST["act_condicion"] : "bueno",
                "act_datos"       => null,
                "act_proveedor"   => bod_texto("act_proveedor", 120) ?: null,
                "act_factura"     => bod_texto("act_factura", 40) ?: null,
                "cta_id"          => bod_entero("cta_id") ?: null,
            );
            /* En bodega: la agencia es la de esa bodega */
            if ($d["act_estado"] === "bodega"){
                $guardado = $bodega->bodega(bod_entero("bod_id"));
                if ($guardado === null){ bod_error("Elige en qué bodega está guardado."); }
                $d["bod_id"] = (int)$guardado["bod_id"]; $d["sede_id"] = (int)$guardado["sede_id"];
            }
            if ($d["cta_id"] !== null && !$bodega->cuenta_valida($d["cta_id"], array("activo_fijo"))){ bod_error("La cuenta contable no es válida."); }
            /* Solo los datos que corresponden a la categoría */
            $categoria = null;
            foreach ($bodega->categorias() as $x){ if ((int)$x["catart_id"] === (int)$d["catart_id"]){ $categoria = $x["catart_nom"]; } }
            $datos = array();
            foreach (Bodega::DATOS_ACTIVO[$categoria] ?? array() as $clave => $campo){
                $v = trim(mb_substr((string)($_POST["datos"][$clave] ?? ""), 0, 120));
                if ($v === "" || (is_array($campo[1]) && !in_array($v, $campo[1], true))){ continue; }
                $datos[$clave] = $clave === "placa" ? mb_strtoupper($v) : $v;
            }
            if ($datos){ $d["act_datos"] = json_encode($datos, JSON_UNESCAPED_UNICODE); }
            if ($d["act_descrip"] === ""){ bod_error("Describe el activo (ej. Laptop Dell Latitude 5430)."); }
            if ($d["sede_id"] === null){ bod_error("Elige la agencia o sede donde está."); }
            if ($d["catart_id"] !== null && $categoria === null){ bod_error("La categoría no es válida."); }
            try {
                if ($id > 0){
                    if ($bodega->activo($id) === null){ bod_error("El activo no existe."); }
                    $bodega->editar_activo($id, $d);
                    bitacora("activo_editado", "activo", $id, $d["act_descrip"]);
                } else {
                    $id = $bodega->crear_activo($d);
                    bitacora("activo_creado", "activo", $id, $d["act_descrip"]);
                }
            } catch (PDOException $e){
                if ($e->getCode() == 23000){ bod_error("Ese número de inventario ya lo tiene otro activo."); }
                throw $e;
            }
            bod_ok(array("act_id" => $id));
            break;

        /* Mantenimientos de un activo: verlos y registrarlos */
        case "mantenimientos":
            if (!bod_ver_todos_activos() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax"); }
            $act = $bodega->activo(bod_entero("act_id"));
            if ($act === null){ bod_error("El activo no existe."); }
            echo json_encode(array("mantenimientos" => $bodega->mantenimientos($act["act_id"])));
            break;

        case "mantenimiento_guardar":
            if (!bod_ver_todos_activos() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax"); }
            $act = $bodega->activo(bod_entero("act_id"));
            if ($act === null){ bod_error("El activo no existe."); }
            $tipo = (string)($_POST["tipo"] ?? "");
            $d = array("fecha" => bod_fecha("fecha"), "tipo" => in_array($tipo, array("preventivo", "correctivo", "mejora"), true) ? $tipo : "preventivo",
                       "descrip" => bod_texto("descrip", 500), "costo" => bod_dinero("costo"), "proveedor" => bod_texto("proveedor", 150) ?: null);
            if ($d["fecha"] === null){ bod_error("Indica la fecha del mantenimiento."); }
            if ($d["descrip"] === ""){ bod_error("Describe qué se hizo."); }
            $bodega->agregar_mantenimiento($act["act_id"], $d);
            bitacora("activo_mantenimiento", "activo", $act["act_id"], $act["act_codigo"]." · ".$d["tipo"]." · ".mb_substr($d["descrip"], 0, 100));
            bod_ok();
            break;

        /* Porcentajes de depreciación por categoría (solo administrador) */
        case "depreciacion_guardar":
            if (!es_admin()){ auth_denegar(403, "ajax", "Solo el administrador cambia los porcentajes."); }
            $cambios = 0;
            foreach ((array)($_POST["pct"] ?? array()) as $cat => $v){
                $v = str_replace(array("%", " ", ","), array("", "", "."), (string)$v);
                if ($v !== "" && (!is_numeric($v) || (float)$v < 0 || (float)$v > 100)){ bod_error("Cada porcentaje debe estar entre 0 y 100."); }
                $cambios += $bodega->guardar_depreciacion((int)$cat, $v === "" ? null : round((float)$v, 2));
            }
            if ($cambios){ bitacora("config_depreciacion", "config", null, $cambios." categoría(s)"); }
            bod_ok(array("categorias" => $bodega->categorias()));
            break;

        /* Baja o donación con acta */
        case "activo_baja":
            if (!bod_ver_todos_activos() && !$bodega->mis_bodegas($yo, false)){ auth_denegar(403, "ajax"); }
            $act = $bodega->activo(bod_entero("act_id"));
            if ($act === null){ bod_error("El activo no existe."); }
            $tipo = ($_POST["tipo"] ?? "") === "donado" ? "donado" : "baja";
            $destino = bod_texto("destino", 200);
            $motivo = bod_texto("motivo", 500);
            $acta = bod_texto("acta", 40);
            if ($tipo === "donado" && $destino === ""){ bod_error("Escribe la institución o escuela que lo recibe."); }
            $causa = in_array($_POST["causa"] ?? "", Bodega::CAUSAS_BAJA, true) ? $_POST["causa"] : null;
            if ($tipo === "baja" && $causa === null){ bod_error("Elige por qué se da de baja."); }
            if ($motivo === ""){ bod_error("Escribe el motivo."); }
            if ($acta === ""){ bod_error("Escribe el número de acta."); }
            require_once("../models/Archivo.php");
            $hay = isset($_FILES["acta_archivo"]) && $_FILES["acta_archivo"]["error"] !== UPLOAD_ERR_NO_FILE;
            if ($hay && ($m = Archivo::validar($_FILES["acta_archivo"])) !== null){ bod_error("Acta: ".$m); }
            $arch = $hay ? (new Archivo())->guardar($_FILES["acta_archivo"], $yo) : null;
            /* Lo que todavía valía en libros (si no se deprecia o falta la fecha, su costo) */
            $valor = Bodega::depreciar($act)["valor_actual"] ?? $act["act_valor"];
            if (!$bodega->dar_baja($act["act_id"], $tipo, $destino ?: null, $motivo, $acta, $arch, $tipo === "baja" ? $causa : null, $valor)){ bod_error("Este activo ya estaba dado de baja."); }
            bitacora($tipo === "donado" ? "activo_donado" : "activo_baja", "activo", $act["act_id"], $act["act_codigo"]." · acta ".$acta);
            bod_ok();
            break;

        /* ===== Desde el detalle de un ticket (solo quien atiende tickets) ===== */

        /* Bodegas que maneja, lo ya descontado en el ticket y los equipos del solicitante */
        case "ticket_panel":
            requiere_soporte();
            require_once("../models/Ticket.php");
            $tick_id = requiere_acceso_ticket(new Ticket(), $_POST["tick_id"] ?? 0);
            $duenio = (new Ticket())->get_ticket_propietario($tick_id);
            $mias = $bodega->mis_bodegas($yo, es_admin());
            $bod_id = bod_entero("bod_id") ?: (int)($mias[0]["bod_id"] ?? 0);
            /* Primero la bodega de Informática, si la maneja */
            if (!bod_entero("bod_id")){
                foreach ($mias as $m){ if ($m["area_nom"] === "Informática"){ $bod_id = (int)$m["bod_id"]; break; } }
            }
            echo json_encode(array(
                "bodegas"     => $mias,
                "bod_id"      => $bod_id,
                "existencias" => $bod_id ? $bodega->existencias($bod_id) : array(),
                "descontado"  => $bodega->movimientos_ticket($tick_id),
                "equipos"     => $bodega->activos_de($duenio),
            ));
            break;

        /* "Descontar de bodega": sale para el solicitante y queda en la bitácora del ticket */
        case "descontar_ticket":
            requiere_soporte();
            require_once("../models/Ticket.php");
            $ticket = new Ticket();
            $tick_id = requiere_acceso_ticket($ticket, $_POST["tick_id"] ?? 0);
            $b = bod_mia($bodega, bod_entero("bod_id"));
            $a = bod_articulo($bodega, bod_entero("art_id"));
            $c = bod_cantidad();
            $duenio = $ticket->get_ticket_propietario($tick_id);
            if ($bodega->movimiento($b["bod_id"], $a["art_id"], "salida", -$c, array(
                    "para_usu" => $duenio, "tick_id" => $tick_id, "motivo" => "Ticket ".$tick_id)) === false){
                bod_error("No hay suficiente existencia de ".$a["art_nom"]." en ".$b["bod_nom"].".");
            }
            $ticket->insert_evento($tick_id, $yo, "Se entregó ".$c." ".$a["art_unidad"]." de ".$a["art_nom"]." (".$b["bod_nom"].")");
            bitacora("bodega_salida", "bodega", $b["bod_id"], "-".$c." ".$a["art_nom"]." · ticket ".$tick_id);
            bod_avisar_minimo($bodega, $b, $a);
            bod_ok();
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
