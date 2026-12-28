<?php
    /* Mercadeo: equipo para eventos (bocinas, carrileras, toldos) y solicitudes.
       - El equipo lo manejan quienes tienen el permiso "Gestionar Mercadeo" (Mercadeo y Diseño).
       - Solicitudes de ACTIVIDAD (institución, persona o grupo de fuera): las registra Atención al Asociado
         con la carta en PDF. Las aprueba quien corresponde a lo que piden (Mercadeo::APROBACION):
         equipo o promotor, el encargado de Mercadeo; patrocinio, donación o presencia, Administración.
       - Solicitudes de TRABAJO (internas): las registra Atención al Asociado o Mercadeo, y Mercadeo las atiende.
       - Se editan mientras no estén confirmadas; las demás áreas no entran.
       - Ven una solicitud: quien la registró, su agencia (y su Jefe de Agencia), Administración y Mercadeo.
       Cada operación vuelve a comprobar el permiso y el estado en el servidor. */
    require_once("../config/conexion.php");
    require_once("../models/Mercadeo.php");
    require_once("../models/Archivo.php");

    /* Ver el PDF de una solicitud: se abre en otra pestaña, por eso responde como vista */
    if (($_GET["op"] ?? "") === "archivo"){
        requiere_sesion("vista");
        if (!entra_mercadeo() && !ve_agenda_promotores()){ auth_denegar(403, "vista"); }
        $m = new Mercadeo();
        try {
            $id = (int)($_GET["id"] ?? 0) > 0 ? $m->solicitud_de_archivo((int)$_GET["id"]) : null;
            $s = $id ? $m->solicitud($id) : null;
        } catch (PDOException $e){ $s = null; }   /* p. ej. migración aún sin aplicar */
        /* El promotor ve la carta de las actividades a las que va */
        $ve = $s !== null && ((entra_mercadeo() && mer_puede_ver($m, $s)) || ve_agenda_de_todos() || $m->es_promotor_de($s["smer_id"], usuario_actual_id()));
        if (!$ve){ auth_denegar(404, "vista", "El archivo no existe."); }
        $a = (new Archivo())->info((int)$s["arch_id"]);
        if ($a === null){ auth_denegar(404, "vista", "El archivo no existe."); }
        (new Archivo())->enviar($a);
    }

    requiere_sesion("ajax");
    /* Los promotores solo entran a su agenda */
    $op_agenda = in_array((string)($_GET["op"] ?? ""), array("agenda", "agenda_marcar"), true);
    if (!entra_mercadeo() && !($op_agenda && ve_agenda_promotores())){ auth_denegar(403, "ajax", "No tienes acceso a Mercadeo."); }
    header("Content-Type: application/json; charset=utf-8");
    $mercadeo = new Mercadeo();
    $bodega = new Bodega();
    $yo = usuario_actual_id();

    function mer_ok($extra = array()){ echo json_encode(array_merge(array("status" => "ok"), $extra)); exit(); }
    function mer_error($mensaje){ echo json_encode(array("status" => "error", "message" => $mensaje)); exit(); }
    function mer_texto($campo, $max){ return trim(mb_substr((string)($_POST[$campo] ?? ""), 0, $max)); }
    function mer_entero($campo){ return (int)($_POST[$campo] ?? 0); }
    function mer_fecha($campo){
        $v = (string)($_POST[$campo] ?? "");
        if ($v === ""){ return null; }
        $d = DateTime::createFromFormat("!Y-m-d", $v);
        if (!$d || $d->format("Y-m-d") !== $v){ mer_error("La fecha no es válida."); }
        return $v;
    }
    /* "HH:MM" (24 h) o null */
    function mer_hora($campo){
        $v = (string)($_POST[$campo] ?? "");
        if ($v === ""){ return null; }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)){ mer_error("La hora no es válida."); }
        return $v;
    }
    /* "Q1,500.50" -> 1500.5; vacío -> null */
    function mer_dinero($campo, $nombre){
        $v = str_replace(array("Q", "q", " "), "", mer_texto($campo, 30));
        if ($v === ""){ return null; }
        if (!preg_match('/^(\d{1,3}(,\d{3})+|\d+)(\.\d{1,2})?$/', $v)){ mer_error("Escribe ".$nombre." solo con números, por ejemplo 1500 o 1,500.50."); }
        $v = round((float)str_replace(",", "", $v), 2);
        if ($v <= 0 || $v > 9999999.99){ mer_error("Revisa ".$nombre.": debe ser mayor que cero y menor de 10 millones."); }
        return $v;
    }
    function mer_folio($id){ return "SM-".str_pad((string)(int)$id, 4, "0", STR_PAD_LEFT); }
    function mer_fmt($fecha){ return $fecha ? date("d/m/Y", strtotime($fecha)) : ""; }
    function mer_gestor(){
        if (!gestiona_mercadeo()){ auth_denegar(403, "ajax", "Solo Mercadeo puede hacer esta operación."); }
    }
    function mer_bodega(Mercadeo $m){
        $b = $m->bodega();
        if ($b === null){ mer_error("Falta aplicar en la base la migración 2026-12-11_mercadeo.sql (avisa a Informática)."); }
        return $b;
    }
    /* Tipo de equipo de la pantalla (bocinas, carrileras, toldos): artículos de Utilería que empiezan con esa palabra */
    function mer_categoria(Mercadeo $m){
        $tipo = (string)($_POST["tipo"] ?? "");
        if (!isset(Mercadeo::TIPOS[$tipo])){ mer_error("Tipo de equipo no válido."); }
        $catart_id = $m->categoria();
        if ($catart_id === null){ mer_error("No existe la categoría Utilería en Bodega (avisa a Informática)."); }
        return array("tipo" => $tipo, "nombre" => Mercadeo::TIPOS[$tipo][0], "palabra" => Mercadeo::TIPOS[$tipo][1], "catart_id" => $catart_id);
    }
    /* ¿El artículo es de Utilería y de este tipo? */
    function mer_es_del_tipo(array $a, array $cat){
        return (int)$a["catart_id"] === (int)$cat["catart_id"] && Mercadeo::tipo_de($a["art_nom"]) === $cat["tipo"];
    }
    /* Artículo de ese tipo; si no, error */
    function mer_articulo(Bodega $bodega, $art_id, array $cat){
        $a = $bodega->articulo($art_id);
        if ($a === null || !mer_es_del_tipo($a, $cat)){ mer_error("Elige el equipo."); }
        return $a;
    }
    function mer_cantidad(){
        $c = mer_entero("cantidad");
        if ($c <= 0 || $c > 10000){ mer_error("La cantidad debe ser mayor que cero."); }
        return $c;
    }

    /* ---------- Quién puede qué en una solicitud ---------- */

    /* Ven todas: Mercadeo, Gerencia y el Administrador del sistema */
    function mer_ve_todas(){ return gestiona_mercadeo() || tiene_permiso("mercadeo_gerencia") || es_admin(); }
    /* "Lado de la agencia": quien la registró o alguien de esa agencia */
    function mer_de_la_agencia(Mercadeo $m, array $s){
        static $sedes = null;
        if ((int)$s["usu_id"] === usuario_actual_id()){ return true; }
        if ($sedes === null){ $sedes = $m->sedes_de(usuario_actual_id()); }
        return $s["sede_id"] !== null && in_array((int)$s["sede_id"], $sedes, true);
    }
    function mer_puede_ver(Mercadeo $m, array $s){ return mer_ve_todas() || mer_de_la_agencia($m, $s); }
    /* Vistos buenos que la persona puede dar en esta solicitud: solo los que pide la solicitud.
       El encargado de Mercadeo da los dos; Administración, el de patrocinio, donación y presencia. */
    function mer_mis_vistos(Mercadeo $m, array $s){
        return array_values(array_filter(Mercadeo::requeridos($s["smer_apoyos"]), function ($q){
            return tiene_permiso("mercadeo_aprobar") || ($q === "gerencia" && tiene_permiso("mercadeo_gerencia"));
        }));
    }
    /* El encargado de Mercadeo da el visto de Administración diciendo con permiso de quién */
    function mer_pide_autoriza($q){ return $q === "gerencia" && !tiene_permiso("mercadeo_gerencia"); }
    /* Solicitud que la persona puede ver; si no, 404 */
    function mer_solicitud(Mercadeo $m, $id){
        $s = $m->solicitud($id);
        if ($s === null || !mer_puede_ver($m, $s)){ auth_denegar(404, "ajax", "La solicitud no existe."); }
        return $s;
    }
    /* Qué acciones ve la persona (los botones). Cada operación lo vuelve a comprobar. */
    function mer_puede(Mercadeo $m, array $s){
        $e = $s["smer_estado"];
        $act = $s["smer_tipo"] === "actividad";
        $mer = gestiona_mercadeo();
        $agencia = mer_de_la_agencia($m, $s);
        $vistos = $act ? mer_mis_vistos($m, $s) : array();
        $pendientes = array_values(array_filter($vistos, function ($q) use ($s){ return empty($s["vb_".$q."_usu"]); }));
        $antes = in_array($e, Mercadeo::ANTES_DE_ENTREGAR, true);
        $hay_equipo = $s["equipo"] !== null && $s["equipo"] !== "";
        return array(
            "vistos"      => $act && in_array($e, array("pendiente", "revision", "reprogramada"), true) ? $pendientes : array(),
            "rechazar"    => $act ? ($antes && $vistos) : ($mer && in_array($e, array("pendiente", "proceso"), true)),
            "cancelar"    => ($agencia || $mer) && ($act ? $antes : $e === "pendiente"),
            "reprogramar" => $act && $antes && ($agencia || $mer || (bool)$vistos),
            "entregar"    => $act && $mer && in_array($e, array("confirmada", "reprogramada"), true) && Mercadeo::con_vistos($s),
            "recibir"     => $act && $mer && $e === "entregada" && $hay_equipo,
            "completar"   => $mer && ($act ? (($e === "entregada" && !$hay_equipo)
                                              || (in_array($e, array("confirmada", "reprogramada"), true) && !$hay_equipo && Mercadeo::con_vistos($s)))
                                           : $e === "proceso"),
            "tomar"       => !$act && $mer && $e === "pendiente",
            "editar"      => tiene_permiso("mercadeo_solicitar") && ($agencia || $mer) && in_array($e, Mercadeo::EDITABLES, true),
            "autoriza"    => in_array("gerencia", $pendientes, true) && mer_pide_autoriza("gerencia"),
            "llamada"     => Mercadeo::resultado($s) !== null,
            "nota"        => true,
        );
    }

    /* Personas a quienes interesa un cambio: quien la registró, quienes dieron visto bueno y quien atiende */
    function mer_interesados(array $s){
        return array_filter(array((int)$s["usu_id"], (int)$s["vb_agencia_usu"], (int)$s["vb_gerencia_usu"],
                                  (int)$s["vb_mercadeo_usu"], (int)$s["usu_atiende"]));
    }
    function mer_avisar(array $ids, array $s, $titulo, $texto = null){
        notificar($ids, "mercadeo_solicitud", $titulo." · ".mer_folio($s["smer_id"]),
                  $texto ?? $s["smer_titulo"], "../SolicitudesMercadeo/?id=".(int)$s["smer_id"], $s["smer_id"]);
    }
    /* Si ya volvió todo el equipo de una solicitud entregada, queda completada */
    function mer_cerrar_si_devuelta(Mercadeo $m, $smer_id, $estado_vuelta){
        if ($smer_id === null){ return; }
        $m->marcar_devueltos($smer_id);
        if ($m->prestamos_abiertos($smer_id)){ return; }
        if ($m->cambiar_estado($smer_id, array("entregada"), "completada", usuario_actual_id(), "Equipo devuelto: ".$estado_vuelta)){
            $s = $m->solicitud($smer_id);
            bitacora("mercadeo_completada", "solicitud_mercadeo", $smer_id, mer_folio($smer_id)." · ".$estado_vuelta);
            if ($s){ mer_avisar(mer_interesados($s), $s, "Equipo devuelto, solicitud completada", $estado_vuelta); }
        }
    }
    /* Fechas de una actividad (al registrar y al reprogramar). Devuelve las columnas. */
    function mer_fechas_actividad($prestacion){
        $hoy = date("Y-m-d");
        $f = array(
            "fech_requerida" => mer_fecha("fech_requerida"),
            "hora_entrega"   => mer_hora("hora_entrega"),
            "fech_evento"    => mer_fecha("fech_evento"),
            "hora_evento"    => mer_hora("hora_evento"),
            "fech_devolver"  => null,
        );
        if ($f["fech_evento"] === null){ mer_error("Elige la fecha de la actividad."); }
        if ($f["fech_evento"] < $hoy){ mer_error("La fecha de la actividad no puede ser pasada."); }
        if ($f["fech_requerida"] === null){ mer_error("Elige la fecha requerida (cuándo se entrega el apoyo)."); }
        if ($f["fech_requerida"] < $hoy){ mer_error("La fecha requerida no puede ser pasada."); }
        if ($f["fech_requerida"] > $f["fech_evento"]){ mer_error("La fecha requerida no puede ser después de la actividad."); }
        if ($prestacion){
            if ($f["hora_entrega"] === null){ mer_error("Elige la hora de entrega del equipo."); }
            $f["fech_devolver"] = mer_fecha("fech_devolver");
            if ($f["fech_devolver"] === null){ mer_error("Elige la fecha de devolución del equipo."); }
            if ($f["fech_devolver"] < $f["fech_evento"]){ mer_error("La devolución no puede ser antes de la actividad."); }
        }
        return $f;
    }

    /* Lee y valida el formulario de una solicitud. $s: la que se edita (la carta es opcional y se queda la actual).
       Devuelve array(datos, renglones [art_id => cantidad], personas [usu_id => apoyo], bod_id) */
    function mer_leer_solicitud(Mercadeo $mercadeo, $tipo, $solicita, $yo, ?array $s = null){
        require_once("../models/Usuario.php");
        $d = array(
            "tipo" => $tipo, "usu_id" => $solicita, "usu_registra" => $yo, "sede_id" => null,
            "solicitante" => null, "contacto" => null, "telefono" => null, "respaldos" => array(),
            "titulo" => mer_texto("titulo", 200), "apoyos" => null, "monto" => null,
            "descrip" => mer_texto("descrip", 2000) ?: null, "lugar" => null,
            "requerida" => null, "hora_entrega" => null, "evento" => null, "hora_evento" => null, "devolver" => null,
            "observacion" => mer_texto("observacion", 1000) ?: null, "arch_id" => null,
        );
        $renglones = array();
        $personas = array();
        $bod_id = null;
        if ($tipo === "actividad"){
            /* Agencia: la de quien registra (su Jefe de Agencia la ve); al editar no cambia */
            $mis = $s !== null && $s["sede_id"] !== null ? array((int)$s["sede_id"]) : $mercadeo->sedes_de($solicita);
            if (!$mis){ mer_error("Tu cuenta no tiene agencia. Pide a Informática que la asigne en Usuarios."); }
            $d["sede_id"] = $mis[0];
            $d["solicitante"] = mer_texto("solicitante", 200);
            $d["contacto"] = mer_texto("contacto", 150);
            $d["telefono"] = preg_replace('/[\s\-]/', "", mer_texto("telefono", 30));
            $d["lugar"] = mer_texto("lugar", 200);
            if ($d["solicitante"] === ""){ mer_error("Escribe la institución, persona o grupo que pide."); }
            if ($d["titulo"] === ""){ mer_error("Escribe el nombre o tipo de actividad."); }
            if ($d["contacto"] === ""){ mer_error("Escribe el nombre del solicitante."); }
            if (!preg_match('/^\d{8}$/', $d["telefono"])){ mer_error("El teléfono del solicitante debe tener 8 dígitos."); }
            /* Solicitantes o teléfonos de respaldo: basta uno de los dos datos por renglón */
            $tels = (array)($_POST["respaldo_telefono"] ?? array());
            foreach ((array)($_POST["respaldo_nombre"] ?? array()) as $i => $nombre){
                $nombre = mb_substr(trim((string)$nombre), 0, 150);
                $tel = preg_replace('/[\s\-]/', "", trim((string)($tels[$i] ?? "")));
                if ($nombre === "" && $tel === ""){ continue; }
                if ($tel !== "" && !preg_match('/^\d{8}$/', $tel)){ mer_error("El teléfono de respaldo debe tener 8 dígitos."); }
                $d["respaldos"][] = array("nombre" => $nombre ?: null, "telefono" => $tel ?: null);
            }
            if (count($d["respaldos"]) > 5){ mer_error("Puedes agregar hasta 5 solicitantes de respaldo."); }
            if ($d["lugar"] === ""){ mer_error("Escribe el lugar de la actividad."); }
            if ($d["descrip"] === null){ mer_error("Describe lo que piden."); }
            $apoyos = array_values(array_intersect(array_keys(Mercadeo::APOYOS), array_map("strval", (array)($_POST["apoyos"] ?? array()))));
            if (!$apoyos){ mer_error("Marca qué apoyo piden (prestación, patrocinio, donación, promotor o presencia)."); }
            $d["apoyos"] = implode(",", $apoyos);
            if (in_array("donacion", $apoyos, true)){ $d["monto"] = mer_dinero("monto", "el monto de la donación"); }
            $prestacion = in_array("prestacion", $apoyos, true);
            $f = mer_fechas_actividad($prestacion);
            $d["requerida"] = $f["fech_requerida"]; $d["hora_entrega"] = $f["hora_entrega"];
            $d["evento"] = $f["fech_evento"]; $d["hora_evento"] = $f["hora_evento"]; $d["devolver"] = $f["fech_devolver"];
            if ($prestacion){
                $b = mer_bodega($mercadeo);
                $bod_id = (int)$b["bod_id"];
                $validos = array_map("intval", array_column($mercadeo->articulos($b["bod_id"]), "art_id"));
                $arts = (array)($_POST["art_id"] ?? array());
                $cants = (array)($_POST["cantidad"] ?? array());
                foreach ($arts as $i => $art){
                    $art = (int)$art; $cant = (int)($cants[$i] ?? 0);
                    if ($art <= 0 && $cant <= 0){ continue; }
                    if (!in_array($art, $validos, true)){ mer_error("Elige el equipo de cada renglón."); }
                    if ($cant <= 0 || $cant > 1000){ mer_error("La cantidad de cada renglón debe ser mayor que cero."); }
                    $renglones[$art] = ($renglones[$art] ?? 0) + $cant;
                }
                if (!$renglones){ mer_error("Agrega al menos un equipo para la prestación."); }
                if (count($renglones) > 30){ mer_error("Son demasiados renglones."); }
            }
            if (in_array("promotor", $apoyos, true)){
                $hay = $mercadeo->promotores();
                /* Al editar sigue valiendo quien ya iba, aunque haya cambiado de puesto */
                $iban = $s === null ? array() : array_column(array_filter($mercadeo->personas_de($s["smer_id"]),
                    function ($p){ return $p["smpe_apoyo"] === "promotor"; }), "usu_id");
                $van = array_values(array_unique(array_map("intval", (array)($_POST["promotores"] ?? array()))));
                /* Sin promotores registrados en el sistema, la solicitud se puede hacer sin elegir */
                if (!$van && $hay){ mer_error("Elige al promotor que va."); }
                if (count($van) > 50 || array_diff($van, $hay, array_map("intval", $iban))){ mer_error("Revisa los promotores que van."); }
                $personas = array_fill_keys($van, "promotor");
            }
            if (in_array("presencia", $apoyos, true)){
                $activos = array_map("intval", array_column((new Usuario())->directorio(), "usu_id"));
                $van = array_values(array_unique(array_map("intval", (array)($_POST["personas"] ?? array()))));
                if (!$van){ mer_error("Elige al personal que va (presencia)."); }
                if (count($van) > 50 || array_diff($van, $activos)){ mer_error("Revisa el personal que va."); }
                if (array_intersect($van, array_keys($personas))){ mer_error("Una misma persona no puede ir como promotor y como presencia: déjala solo en una lista."); }
                $personas += array_fill_keys($van, "presencia");
            }
            /* La carta es obligatoria; al editar, si no suben otra se queda la actual */
            $sube = (int)($_FILES["archivo"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($s !== null && $s["arch_id"] && !$sube){
                $d["arch_id"] = (int)$s["arch_id"];
                return array($d, $renglones, $personas, $bod_id);
            }
            $m = Archivo::validar($_FILES["archivo"] ?? null);
            if ($m !== null){ mer_error("PDF de la solicitud: ".$m); }
            /* Aviso de duplicado: la pantalla pregunta y vuelve a enviar con confirmar=1 */
            $dup = $s !== null ? null : $mercadeo->duplicada($d["solicitante"], $d["evento"]);
            if ($dup !== null && empty($_POST["confirmar"])){
                echo json_encode(array("status" => "duplicado", "smer_id" => $dup,
                    "message" => "Ya hay una solicitud abierta (".mer_folio($dup).") de ".$d["solicitante"]." para el ".mer_fmt($d["evento"]).". ¿Registrar otra de todos modos?"));
                exit();
            }
            $d["arch_id"] = (new Archivo())->guardar($_FILES["archivo"], $yo);
        } else {
            $mis = $s !== null ? array($s["sede_id"]) : $mercadeo->sedes_de($solicita);
            $d["sede_id"] = $mis ? $mis[0] : null;
            $d["requerida"] = mer_fecha("fech_requerida");
            if ($d["titulo"] === ""){ mer_error("Escribe qué trabajo necesitas."); }
            if ($d["descrip"] === null){ mer_error("Describe el trabajo (medidas, textos, cantidad...)."); }
            if ($d["requerida"] !== null && $d["requerida"] < date("Y-m-d")){ mer_error("La fecha en que lo necesitas no puede ser pasada."); }
        }
        return array($d, $renglones, $personas, $bod_id);
    }

    /* Qué cambió al editar, para el historial ("Lugar: A → B; Equipo: ...") */
    function mer_cambios(Mercadeo $m, array $s, array $d, array $renglones, array $personas){
        $fecha = function ($f, $h){ return trim(mer_fmt($f)." ".$h); };
        $apoyos = function ($a){ return implode(", ", array_map(function ($x){ return Mercadeo::APOYOS[$x] ?? $x; }, array_filter(explode(",", (string)$a)))); };
        $q = function ($n){ return $n === null ? "" : "Q".number_format((float)$n, 2); };
        $r = array();
        foreach (array(
            "Institución" => array($s["smer_solicitante"], $d["solicitante"]),
            "Solicitante" => array($s["smer_contacto"], $d["contacto"]),
            "Teléfono" => array($s["smer_telefono"], $d["telefono"]),
            "Respaldos" => array($s["respaldos"], implode(", ", array_map(function ($x){ return implode(" · ", array_filter(array($x["nombre"], $x["telefono"]))); }, $d["respaldos"]))),
            "Título" => array($s["smer_titulo"], $d["titulo"]),
            "Lugar" => array($s["smer_lugar"], $d["lugar"]),
            "Qué piden" => array($apoyos($s["smer_apoyos"]), $apoyos($d["apoyos"])),
            "Monto de la donación" => array($q($s["smer_monto"]), $q($d["monto"])),
            "Fecha requerida" => array($fecha($s["fech_requerida"], $s["hora_entrega"]), $fecha($d["requerida"], $d["hora_entrega"])),
            "Actividad" => array($fecha($s["fech_evento"], $s["hora_evento"]), $fecha($d["evento"], $d["hora_evento"])),
            "Devolución" => array(mer_fmt($s["fech_devolver"]), mer_fmt($d["devolver"])),
        ) as $campo => $v){
            if ((string)$v[0] !== (string)$v[1]){ $r[] = $campo.": ".($v[0] ?: "—")." → ".($v[1] ?: "—"); }
        }
        $antes = array();
        foreach ($m->equipo_de($s) as $x){ $antes[(int)$x["art_id"]] = ($antes[(int)$x["art_id"]] ?? 0) + (int)$x["cantidad"]; }
        ksort($antes); ksort($renglones);
        if ($antes !== $renglones){ $r[] = "Equipo (antes: ".($s["equipo"] ?: "nada").")"; }
        $iban = array_column($m->personas_de($s["smer_id"]), "smpe_apoyo", "usu_id");
        foreach (array("promotor" => array("Promotores", "promotores"), "presencia" => array("Personal que va", "personas")) as $apoyo => $x){
            $antes = array_keys($iban, $apoyo, true); $ahora = array_keys($personas, $apoyo, true);
            sort($antes); sort($ahora);
            if ($antes !== $ahora){ $r[] = $x[0]." (antes: ".($s[$x[1]] ?: "nadie").")"; }
        }
        if ((string)$s["smer_descrip"] !== (string)$d["descrip"]){ $r[] = "Descripción"; }
        if ((string)$s["smer_observacion"] !== (string)$d["observacion"]){ $r[] = "Observación"; }
        if ((int)$s["arch_id"] !== (int)$d["arch_id"]){ $r[] = "Carta nueva"; }
        return $r;
    }

    try {
    switch ($_GET["op"] ?? "") {

        /* ===================== Equipo (solo Mercadeo) ===================== */

        /* Pantalla de un tipo: existencias, préstamos e indicadores */
        case "equipo":
            mer_gestor();
            $cat = mer_categoria($mercadeo);
            $b = mer_bodega($mercadeo);
            $articulos = array_values(array_filter($mercadeo->articulos($b["bod_id"]), function ($a) use ($cat){
                return Mercadeo::tipo_de($a["art_nom"]) === $cat["tipo"];
            }));
            $ids = array_map("intval", array_column($articulos, "art_id"));
            $existencias = array_values(array_filter($bodega->existencias($b["bod_id"]), function ($x) use ($ids){
                return in_array((int)$x["art_id"], $ids, true);
            }));
            $prestamos =array_values(array_filter($bodega->prestamos($b["bod_id"]), function ($p) use ($ids){
                return in_array((int)$p["art_id"], $ids, true);
            }));
            $disponibles = array_sum(array_map("intval", array_column($existencias, "exi_cantidad")));
            $prestados = 0; $atrasados = 0;
            foreach ($prestamos as $p){
                if ($p["fech_devuelto"] === null){ $prestados += (int)$p["pres_cantidad"]; }
                if ((int)$p["atrasado"] === 1){ $atrasados++; }
            }
            require_once("../models/Usuario.php");
            echo json_encode(array(
                "tipo"        => $cat["tipo"],
                "categoria"   => $cat["nombre"],
                "existencias" => $existencias,
                "articulos"   => $articulos,
                "prestamos"   => $prestamos,
                "personas"    => (new Usuario())->directorio(),
                "indicadores" => array("total" => $disponibles + $prestados, "disponibles" => $disponibles,
                                       "prestados" => $prestados, "atrasados" => $atrasados),
            ));
            break;

        /* Ingreso de equipo: uno que ya existe o uno nuevo (se crea en el catálogo) */
        case "equipo_agregar":
            mer_gestor();
            $cat = mer_categoria($mercadeo);
            $b = mer_bodega($mercadeo);
            $c = mer_cantidad();
            $motivo = mer_texto("motivo", 300);
            if ($motivo === ""){ mer_error("Indica de dónde viene (compra, donación, existencia inicial...)."); }
            $art_id = mer_entero("art_id");
            if ($art_id <= 0){
                $nom = mer_texto("art_nom", 150);
                if ($nom === ""){ mer_error("Elige el equipo o escribe el nombre del nuevo."); }
                /* El tipo sale del nombre: "Bocina JBL", "Toldo 3x3"... */
                if (Mercadeo::tipo_de($nom) !== $cat["tipo"]){ $nom = $cat["palabra"]." ".$nom; }
                $art_id = $bodega->asegurar_articulo($cat["catart_id"], mb_substr($nom, 0, 150));
            }
            $a = $bodega->articulo($art_id);
            if ($a === null || !mer_es_del_tipo($a, $cat)){
                mer_error("Ya existe un artículo con ese nombre en otra categoría. Usa un nombre distinto.");
            }
            $bodega->movimiento($b["bod_id"], $a["art_id"], "entrada", $c, array("motivo" => $motivo));
            bitacora("bodega_entrada", "bodega", $b["bod_id"], "+".$c." ".$a["art_nom"]." · ".$motivo);
            mer_ok(array("art_id" => (int)$a["art_id"]));
            break;

        /* Conteo físico: la existencia queda en lo contado */
        case "equipo_conteo":
            mer_gestor();
            $cat = mer_categoria($mercadeo);
            $b = mer_bodega($mercadeo);
            $a = mer_articulo($bodega, mer_entero("art_id"), $cat);
            $real = mer_entero("real");
            $motivo = mer_texto("motivo", 300);
            if ($real < 0){ mer_error("La cantidad contada no puede ser negativa."); }
            if ($motivo === ""){ mer_error("Explica el motivo del conteo."); }
            if ($bodega->ajustar($b["bod_id"], $a["art_id"], $real, $motivo) !== 0){
                bitacora("bodega_ajuste", "bodega", $b["bod_id"], $a["art_nom"]." → ".$real." · ".$motivo);
            }
            mer_ok();
            break;

        /* Préstamo directo (sin solicitud) */
        case "equipo_prestar":
            mer_gestor();
            $cat = mer_categoria($mercadeo);
            $b = mer_bodega($mercadeo);
            $a = mer_articulo($bodega, mer_entero("art_id"), $cat);
            $c = mer_cantidad();
            $resp = mer_entero("usu_resp");
            $evento = mer_texto("evento", 200);
            require_once("../models/Usuario.php");
            if (!(new Usuario())->activo($resp)){ mer_error("Elige a la persona responsable."); }
            if ($evento === ""){ mer_error("Indica para qué evento o actividad."); }
            $devolver = mer_fecha("devolver");
            if ($devolver !== null && $devolver < date("Y-m-d")){ mer_error("La fecha de devolución no puede ser pasada."); }
            if ($bodega->prestar($b["bod_id"], $a["art_id"], $c, $resp, $evento, $devolver) === false){
                mer_error("No hay suficientes disponibles de ".$a["art_nom"].".");
            }
            bitacora("bodega_prestamo", "bodega", $b["bod_id"], $c." ".$a["art_nom"]." · ".$evento);
            mer_ok();
            break;

        /* Recibir un préstamo; si era de una solicitud y ya volvió todo, la solicitud queda completada */
        case "equipo_recibir":
            mer_gestor();
            $b = mer_bodega($mercadeo);
            $p = $bodega->prestamo(mer_entero("pres_id"));
            if ($p === null || (int)$p["bod_id"] !== (int)$b["bod_id"]){ mer_error("El préstamo no existe."); }
            $estado = mer_texto("estado_vuelta", 300);
            if ($estado === ""){ mer_error("Indica cómo volvió (completo, dañado...)."); }
            if (!$bodega->devolver($p, $estado)){ mer_error("Este préstamo ya estaba devuelto."); }
            bitacora("bodega_devolucion", "bodega", $b["bod_id"], "Préstamo ".$p["pres_id"]." · ".$estado);
            mer_cerrar_si_devuelta($mercadeo, $mercadeo->solicitud_de_prestamo($p["pres_id"]), $estado);
            mer_ok();
            break;

        /* ===================== Solicitudes ===================== */

        /* Lista y catálogos para registrar */
        case "sol_inicio":
            $b = $mercadeo->bodega();
            require_once("../models/Usuario.php");
            echo json_encode(array(
                "gestiona"  => gestiona_mercadeo(),
                "todas"     => mer_ve_todas(),
                "yo"        => $yo,
                "hoy"       => date("Y-m-d"),
                "apoyos"    => Mercadeo::APOYOS,
                "vistos"    => Mercadeo::VISTOS,
                "aprobacion" => Mercadeo::APROBACION,
                /* De quién puede tener permiso el encargado de Mercadeo para patrocinio, donación y presencia */
                "autorizan" => tiene_permiso("mercadeo_aprobar") ? $mercadeo->gerentes() : array(),
                "personas"  => (new Usuario())->directorio(),
                "promotores" => $mercadeo->promotores(),
                "articulos" => $b ? $mercadeo->articulos($b["bod_id"]) : array(),
                "lista"     => $mercadeo->lista($yo, mer_ve_todas()),
            ));
            break;

        case "sol_detalle":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            $seguimiento = $mercadeo->seguimiento($s["smer_id"]);
            $puede = mer_puede($mercadeo, $s);
            /* Si ya se le informó este resultado, no hace falta el botón */
            $intentos = 0;
            foreach ($seguimiento as $g){
                if ($g["smseg_tipo"] === "llamada" && $g["smseg_estado"] === Mercadeo::resultado($s)){ $puede["llamada"] = false; }
                if ($g["smseg_tipo"] === "llamada" && $g["smseg_estado"] === "no_contesto"){ $intentos++; }
            }
            /* "No contestó" solo hasta el máximo de intentos; después se llama al contacto de respaldo */
            $puede["no_contesto"] = $puede["llamada"] && $intentos < Mercadeo::MAX_INTENTOS;
            echo json_encode(array(
                "solicitud"   => $s,
                "equipo"      => $mercadeo->equipo_de($s),
                "choques"     => $mercadeo->choques($s),
                "respaldos"   => $mercadeo->respaldos_de($s["smer_id"]),
                "personas"    => $mercadeo->personas_de($s["smer_id"]),
                "seguimiento" => $seguimiento,
                "puede"       => $puede,
            ));
            break;

        /* Registrar (Atención al Asociado o Mercadeo). Una actividad lleva la carta en PDF o foto. */
        case "sol_crear":
            if (!tiene_permiso("mercadeo_solicitar")){ auth_denegar(403, "ajax", "Las solicitudes a Mercadeo las registra Atención al Asociado."); }
            $tipo = (string)($_POST["tipo"] ?? "");
            if (!in_array($tipo, Mercadeo::TIPOS_SOLICITUD, true)){ mer_error("Elige si es una actividad o un trabajo."); }
            /* Quien la hizo siempre sale de la sesión */
            list($d, $renglones, $personas, $bod_id) = mer_leer_solicitud($mercadeo, $tipo, $yo, $yo);
            $id = $mercadeo->crear($d, $renglones, $personas, $bod_id);
            bitacora("mercadeo_solicitada", "solicitud_mercadeo", $id, mer_folio($id)." · ".$tipo." · ".($d["solicitante"] ? $d["solicitante"]." · " : "").$d["titulo"]);
            if ($tipo === "actividad"){
                notificar(array_merge($mercadeo->aprobadores($d["apoyos"]), $mercadeo->gestores()), "mercadeo_solicitud",
                          "Solicitud de actividad por confirmar · ".mer_folio($id), $d["solicitante"]." · ".$d["titulo"]." · ".mer_fmt($d["evento"]),
                          "../SolicitudesMercadeo/?id=".$id, $id);
            } else {
                notificar($mercadeo->gestores(), "mercadeo_solicitud", "Nueva solicitud de trabajo · ".mer_folio($id), $d["titulo"],
                          "../SolicitudesMercadeo/?id=".$id, $id);
            }
            mer_ok(array("smer_id" => $id));
            break;

        /* Editar antes de que se confirme. Si ya tenía vistos buenos, hay que darlos de nuevo. */
        case "sol_editar":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if (!mer_puede($mercadeo, $s)["editar"]){ auth_denegar(403, "ajax", "Esta solicitud ya no se puede editar."); }
            list($d, $renglones, $personas, $bod_id) = mer_leer_solicitud($mercadeo, $s["smer_tipo"], (int)$s["usu_id"], $yo, $s);
            $cambios = mer_cambios($mercadeo, $s, $d, $renglones, $personas);
            if (!$cambios){ mer_error("No cambiaste nada."); }
            $texto = implode("; ", $cambios);
            if ($s["vb_gerencia_usu"] || $s["vb_mercadeo_usu"]){ $texto = "Los vistos buenos se deben dar otra vez. ".$texto; }
            if (!$mercadeo->editar($s, $d, $renglones, $personas, $bod_id, $yo, $texto)){ mer_error("La solicitud cambió mientras tanto y ya no se puede editar."); }
            bitacora("mercadeo_editada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".mb_substr($texto, 0, 200));
            $avisar = $s["smer_tipo"] === "actividad" ? $mercadeo->aprobadores($d["apoyos"]) : array();
            mer_avisar(array_merge(mer_interesados($s), $avisar, $mercadeo->gestores()), $s, "Solicitud editada", $texto);
            mer_ok();
            break;

        /* Visto bueno del encargado de Mercadeo o de Administración, si le toca */
        case "sol_visto":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            $quien = (string)($_POST["quien"] ?? "");
            if ($s["smer_tipo"] !== "actividad" || !in_array($quien, mer_mis_vistos($mercadeo, $s), true)){
                auth_denegar(403, "ajax", "No te corresponde dar este visto bueno.");
            }
            $nota = mer_texto("nota", 1000);
            if (mer_pide_autoriza($quien)){
                /* Solo alguien de Administración que pueda aprobarlo */
                $autoriza = mer_entero("autoriza_id");
                if ($autoriza <= 0){ mer_error("Elige con permiso de qué usuario das el visto bueno."); }
                if (!in_array($autoriza, $mercadeo->gerentes(), true)){ mer_error("Ese usuario no puede autorizar patrocinio, donación ni presencia."); }
                $nota = "Con permiso de ".$mercadeo->nombre_usuario($autoriza).($nota !== "" ? ". ".$nota : "");
            }
            $nuevo = $mercadeo->visto($s["smer_id"], $quien, $yo, $nota ?: null);
            if ($nuevo === null){ mer_error("Este visto bueno ya estaba dado o la solicitud ya no está por confirmar."); }
            bitacora("mercadeo_visto", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".Mercadeo::VISTOS[$quien]);
            /* Antes le faltaba este visto bueno: si ahora tiene todos, este fue el último */
            $s2 = $mercadeo->solicitud($s["smer_id"]);
            if ($s2 && Mercadeo::con_vistos($s2)){
                bitacora("mercadeo_confirmada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"]));
                mer_avisar(array_merge(mer_interesados($s), $mercadeo->gestores()), $s, "Solicitud confirmada", "Tiene todos los vistos buenos.");
            } else {
                mer_avisar(array((int)$s["usu_id"]), $s, "Visto bueno de ".Mercadeo::VISTOS[$quien], $nota ?: null);
            }
            mer_ok(array("estado" => $nuevo));
            break;

        /* Cambio de fecha u hora (antes de entregar), con el motivo */
        case "sol_reprogramar":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            $p = mer_puede($mercadeo, $s);
            if (!$p["reprogramar"]){ auth_denegar(403, "ajax", "Esta solicitud ya no se puede reprogramar."); }
            $obs = mer_texto("obs", 1000);
            if ($obs === ""){ mer_error("Escribe el motivo de la reprogramación."); }
            $f = mer_fechas_actividad(in_array("prestacion", explode(",", (string)$s["smer_apoyos"]), true));
            $texto = "De ".trim(mer_fmt($s["fech_evento"])." ".$s["hora_evento"])." a ".trim(mer_fmt($f["fech_evento"])." ".$f["hora_evento"]).". ".$obs;
            if (!$mercadeo->cambiar_estado($s["smer_id"], Mercadeo::ANTES_DE_ENTREGAR, "reprogramada", $yo, $texto, $f)){
                mer_error("Esta solicitud ya no se puede reprogramar.");
            }
            bitacora("mercadeo_reprogramada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".$texto);
            mer_avisar(array_merge(mer_interesados($s), $mercadeo->gestores()), $s, "Solicitud reprogramada", $texto);
            mer_ok();
            break;

        /* Actividad confirmada: Mercadeo entrega el apoyo. Si hay equipo, sale de bodega como préstamo
           a nombre de quien registró la solicitud (todo o nada). */
        case "sol_entregar":
            mer_gestor();
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if ($s["smer_tipo"] !== "actividad" || !Mercadeo::con_vistos($s)){ mer_error("A la solicitud aún le faltan vistos buenos."); }
            $obs = mer_texto("obs", 1000) ?: null;
            /* Primero se marca (evita entregar dos veces); si no alcanza el equipo, vuelve a su estado */
            $antes = $s["smer_estado"];
            if (!in_array($antes, array("confirmada", "reprogramada"), true)
                || !$mercadeo->cambiar_estado($s["smer_id"], array($antes), "entregada", $yo, $obs, array("usu_atiende" => $yo))){
                mer_error("La solicitud no está confirmada o ya se entregó.");
            }
            $equipo = $mercadeo->equipo_de($s);
            if ($equipo){
                $b = mer_bodega($mercadeo);
                $renglones = array_map(function ($e){ return array("art_id" => $e["art_id"], "cantidad" => $e["cantidad"]); }, $equipo);
                $deshacer = function () use ($mercadeo, $s, $antes, $yo){
                    $mercadeo->cambiar_estado($s["smer_id"], array("entregada"), $antes, $yo, "No se pudo entregar: faltó equipo en bodega");
                };
                try {
                    $ids = $bodega->prestar_lote($b["bod_id"], $renglones, $s["usu_id"],
                                                 mer_folio($s["smer_id"])." · ".$s["smer_solicitante"]." · ".$s["smer_titulo"], $s["fech_devolver"]);
                } catch (Exception $e){ $deshacer(); throw $e; }
                if ($ids === false){
                    $deshacer();
                    mer_error("No hay suficientes disponibles de todo el equipo pedido. Revisa las existencias.");
                }
                $mercadeo->anotar_prestamos(array_combine(array_column($equipo, "evr_id"), $ids));
            }
            bitacora("mercadeo_entregada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"]).($s["equipo"] ? " · ".$s["equipo"] : ""));
            mer_avisar(array((int)$s["usu_id"]), $s, "Apoyo entregado",
                       $equipo ? "Devolver el equipo a más tardar el ".mer_fmt($s["fech_devolver"])."." : $obs);
            mer_ok();
            break;

        /* Recibe todo el equipo que falta; al volver todo, la solicitud queda completada */
        case "sol_recibir":
            mer_gestor();
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if ($s["smer_estado"] !== "entregada"){ mer_error("La solicitud no tiene equipo pendiente de devolver."); }
            $estado = mer_texto("estado_vuelta", 300);
            if ($estado === ""){ mer_error("Indica cómo volvió (completo, dañado...)."); }
            foreach ($mercadeo->prestamos_abiertos($s["smer_id"]) as $p){
                if ($bodega->devolver($p, $estado)){
                    bitacora("bodega_devolucion", "bodega", $p["bod_id"], "Préstamo ".$p["pres_id"]." · ".$estado);
                }
            }
            mer_cerrar_si_devuelta($mercadeo, (int)$s["smer_id"], $estado);
            mer_ok();
            break;

        /* Completar: actividad sin equipo (ya entregada o confirmada) o trabajo en proceso */
        case "sol_completar":
            mer_gestor();
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if (!mer_puede($mercadeo, $s)["completar"]){ mer_error("Esta solicitud no se puede completar así (si tiene equipo, recíbelo)."); }
            $obs = mer_texto("obs", 1000);
            if ($s["smer_tipo"] === "trabajo" && $obs === ""){ mer_error("Escribe qué se entregó o dónde está el trabajo."); }
            if (!$mercadeo->cambiar_estado($s["smer_id"], array($s["smer_estado"]), "completada", $yo, $obs ?: null)){
                mer_error("La solicitud cambió mientras tanto. Vuelve a abrirla.");
            }
            bitacora("mercadeo_completada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"]));
            mer_avisar(mer_interesados($s), $s, $s["smer_tipo"] === "trabajo" ? "Trabajo terminado" : "Solicitud completada", $obs ?: null);
            mer_ok();
            break;

        /* Trabajo: alguien de Mercadeo lo toma */
        case "sol_tomar":
            mer_gestor();
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if ($s["smer_tipo"] !== "trabajo"){ mer_error("Solo las solicitudes de trabajo se toman."); }
            if (!$mercadeo->cambiar_estado($s["smer_id"], array("pendiente"), "proceso", $yo, null, array("usu_atiende" => $yo))){
                mer_error("La solicitud ya no está pendiente.");
            }
            bitacora("mercadeo_en_proceso", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"]));
            mer_avisar(array((int)$s["usu_id"]), $s, "Mercadeo está trabajando en tu solicitud");
            mer_ok();
            break;

        /* Rechazo (antes de entregar): en una actividad, cualquiera de los que dan visto bueno; en un trabajo, Mercadeo */
        case "sol_rechazar":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if (!mer_puede($mercadeo, $s)["rechazar"]){ auth_denegar(403, "ajax", "No puedes rechazar esta solicitud."); }
            $obs = mer_texto("obs", 1000);
            if ($obs === ""){ mer_error("Escribe el motivo del rechazo."); }
            $desde = $s["smer_tipo"] === "actividad" ? Mercadeo::ANTES_DE_ENTREGAR : array("pendiente", "proceso");
            if (!$mercadeo->cambiar_estado($s["smer_id"], $desde, "rechazada", $yo, $obs)){ mer_error("Esta solicitud ya no se puede rechazar."); }
            bitacora("mercadeo_rechazada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".$obs);
            mer_avisar(array_merge(mer_interesados($s), $s["smer_tipo"] === "actividad" ? $mercadeo->gestores() : array()), $s, "Solicitud rechazada", $obs);
            mer_ok();
            break;

        /* Cancelación (la actividad no se hará): la agencia o Mercadeo, antes de entregar, con el motivo */
        case "sol_cancelar":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if (!mer_puede($mercadeo, $s)["cancelar"]){ auth_denegar(403, "ajax", "Ya no se puede cancelar esta solicitud."); }
            $obs = mer_texto("obs", 1000);
            if ($obs === ""){ mer_error("Escribe el motivo de la cancelación."); }
            $desde = $s["smer_tipo"] === "actividad" ? Mercadeo::ANTES_DE_ENTREGAR : array("pendiente");
            if (!$mercadeo->cambiar_estado($s["smer_id"], $desde, "cancelada", $yo, $obs)){ mer_error("Ya no se puede cancelar: Mercadeo ya la está atendiendo."); }
            bitacora("mercadeo_cancelada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".$obs);
            mer_avisar(array_merge(mer_interesados($s), $mercadeo->gestores()), $s, "Solicitud cancelada", $obs);
            mer_ok();
            break;

        /* El solicitante contestó la llamada de la cooperativa y se le informó si fue aceptada o no.
           Queda quién le informó, con fecha y hora. */
        case "sol_llamada":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            if (!mer_puede($mercadeo, $s)["llamada"]){ mer_error("Todavía no hay una respuesta que informarle al solicitante."); }
            $resultado = Mercadeo::resultado($s);
            if (!$mercadeo->llamada_contestada($s["smer_id"], $yo, $resultado)){ mer_error("Ya estaba registrado que el solicitante contestó la llamada."); }
            bitacora("mercadeo_llamada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · ".$resultado);
            mer_ok();
            break;

        /* Se llamó al solicitante y no contestó: queda el intento y la solicitud sigue "por llamar" */
        case "sol_no_contesto":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            $resultado = Mercadeo::resultado($s);
            if ($resultado === null){ mer_error("Todavía no hay una respuesta que informarle al solicitante."); }
            $intentos = 0;
            foreach ($mercadeo->seguimiento($s["smer_id"]) as $g){
                if ($g["smseg_tipo"] === "llamada" && $g["smseg_estado"] === $resultado){ mer_error("Ya estaba registrado que el solicitante contestó la llamada."); }
                if ($g["smseg_tipo"] === "llamada" && $g["smseg_estado"] === "no_contesto"){ $intentos++; }
            }
            if ($intentos >= Mercadeo::MAX_INTENTOS){ mer_error("Ya van ".Mercadeo::MAX_INTENTOS." intentos sin respuesta: llama al contacto de respaldo."); }
            $n = $mercadeo->llamada_sin_respuesta($s["smer_id"], $yo);
            bitacora("mercadeo_llamada", "solicitud_mercadeo", $s["smer_id"], mer_folio($s["smer_id"])." · no contestó (intento ".$n.")");
            mer_ok(array("intento" => $n));
            break;

        /* Nota de seguimiento: cualquiera que pueda ver la solicitud */
        /* Agenda de promotores: el promotor, la suya; el encargado de Mercadeo, la de todos */
        case "agenda":
            if (!ve_agenda_promotores()){ auth_denegar(403, "ajax", "La agenda es de los promotores."); }
            $todos = ve_agenda_de_todos();
            $hoy = new DateTime("today");
            $desde = mer_fecha("desde") ?? (clone $hoy)->modify("-60 days")->format("Y-m-d");
            $hasta = mer_fecha("hasta") ?? (clone $hoy)->modify("+180 days")->format("Y-m-d");
            if ($hasta < $desde){ mer_error("La fecha final es anterior a la inicial."); }
            echo json_encode(array(
                "status"  => "ok",
                "yo"      => $yo,
                "todos"   => $todos,
                "hoy"     => $hoy->format("Y-m-d"),
                "estados" => Mercadeo::ESTADOS_PROMOTOR,
                "filas"   => $mercadeo->agenda($desde, $hasta, $todos ? null : $yo),
            ));
            break;

        /* El promotor anota cómo le fue en una actividad suya (vacío = quitar la marca) */
        case "agenda_marcar":
            $estado = (string)($_POST["estado"] ?? "");
            if ($estado !== "" && !isset(Mercadeo::ESTADOS_PROMOTOR[$estado])){ mer_error("Elige un estado válido."); }
            $obs = mer_texto("obs", 500);
            $smer_id = mer_entero("smer_id");
            if (!$mercadeo->marcar_promotor($smer_id, $yo, $estado === "" ? null : $estado, $obs === "" ? null : $obs)){
                mer_error("No estás asignado como promotor en esa actividad.");
            }
            /* Queda en el seguimiento de la solicitud, para que Mercadeo lo vea */
            $mercadeo->nota($smer_id, $yo, "Promotor: ".($estado === "" ? "quitó la marca" : Mercadeo::ESTADOS_PROMOTOR[$estado]).($obs !== "" ? ". ".$obs : ""));
            bitacora("mercadeo_promotor", "solicitud_mercadeo", $smer_id, mer_folio($smer_id)." · ".($estado ?: "sin marca"));
            mer_ok();
            break;

        case "sol_nota":
            $s = mer_solicitud($mercadeo, mer_entero("smer_id"));
            $texto = mer_texto("texto", 1000);
            if ($texto === ""){ mer_error("Escribe la nota de seguimiento."); }
            $mercadeo->nota($s["smer_id"], $yo, $texto);
            mer_avisar(mer_interesados($s), $s, "Seguimiento", $texto);
            mer_ok();
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
    } catch (PDOException $e) {
        /* 42S02 = la tabla no existe: la migración aún no está aplicada en esta base */
        if ($e->getCode() === "42S02"){
            mer_error("Falta aplicar en la base la migración 2026-12-11_mercadeo.sql (avisa a Informática).");
        }
        /* 42S22 = falta una columna: queda una migración posterior de Mercadeo sin aplicar */
        if ($e->getCode() === "42S22"){
            error_log("Mercadeo: ".$e->getMessage());
            mer_error("Falta aplicar en la base una migración de Mercadeo (avisa a Informática; el diagnóstico dice cuál).");
        }
        throw $e;
    }
