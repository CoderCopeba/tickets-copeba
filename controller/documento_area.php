<?php
    /* Documentos por área con versiones (ver models/DocumentoArea.php) y el editor ONLYOFFICE.
       oo_archivo y oo_guardar los llama el Document Server: no tienen sesión y van firmados. */
    require_once("../config/conexion.php");
    require_once("../config/onlyoffice.php");
    require_once("../models/DocumentoArea.php");
    require_once("../models/Archivo.php");
    $docs = new DocumentoArea();
    $op = $_GET["op"] ?? "";

    /* ===== Llamadas del Document Server (sin sesión) ===== */
    if ($op === "oo_archivo"){
        /* Entrega una versión al editor: ?ver=&exp=&f= (firma de "archivo|ver|exp") */
        $ver = (int)($_GET["ver"] ?? 0);
        $exp = (int)($_GET["exp"] ?? 0);
        if (!oo_activo() || $exp < time() || !oo_firma_ok("archivo|".$ver."|".$exp, $_GET["f"] ?? "")){ http_response_code(403); exit("Firma no válida."); }
        $v = $docs->version($ver);
        $a = $v ? (new Archivo())->info($v["arch_id"]) : null;
        if ($a === null){ http_response_code(404); exit(); }
        (new Archivo())->enviar($a, true);
    }
    if ($op === "oo_guardar"){
        /* Aviso del editor: status 2 (todos cerraron) o 6 (guardado forzado) => versión nueva.
           ?doca=&usu=&f= (firma de "guardar|doca|usu") y además el JWT del cuerpo. */
        header("Content-Type: application/json; charset=utf-8");
        $doca = (int)($_GET["doca"] ?? 0);
        $usu = (int)($_GET["usu"] ?? 0);
        $cuerpo = json_decode((string)file_get_contents("php://input"), true);
        $jwt = $cuerpo["token"] ?? preg_replace('/^Bearer\s+/i', "", (string)($_SERVER["HTTP_AUTHORIZATION"] ?? ""));
        $datos = oo_jwt_leer($jwt);
        if (!oo_activo() || !oo_firma_ok("guardar|".$doca."|".$usu, $_GET["f"] ?? "") || $datos === null){
            http_response_code(403); echo json_encode(array("error" => 1)); exit();
        }
        $datos = $datos["payload"] ?? $datos;   /* versiones antiguas lo envían dentro de "payload" */
        $status = (int)($datos["status"] ?? 0);
        if (in_array($status, array(2, 6), true) && !empty($datos["url"])){
            try {
                $d = $docs->documento($doca);
                $tipo = strtolower((string)($datos["filetype"] ?? pathinfo((string)($d["arch_nombre"] ?? ""), PATHINFO_EXTENSION)));
                if ($d === null || !isset(Archivo::OFFICE[$tipo])){ throw new Exception("Documento o tipo no válido"); }
                $ctx = stream_context_create(array("http" => array("timeout" => 60), "ssl" => array("verify_peer" => true)));
                $bytes = file_get_contents((string)$datos["url"], false, $ctx);
                if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > Archivo::MAX_DOC * 2){ throw new Exception("No se pudo descargar del editor"); }
                /* Quién guardó: el primero de la sesión de edición, si es un usuario válido */
                $quien = isset($datos["users"][0]) && ctype_digit((string)$datos["users"][0]) ? (int)$datos["users"][0] : $usu;
                $arch = (new Archivo())->guardar_datos($bytes, $d["doca_titulo"], Archivo::OFFICE[$tipo], $tipo, $quien);
                $n = $docs->nueva_version($doca, $arch, $status === 6 ? "Guardado desde el editor en línea" : "Editado en línea", $quien);
                bitacora("documento_editado", "documento", $doca, $d["doca_titulo"]." · versión ".$n." (editor en línea)", $quien);
            } catch (Throwable $e){
                error_log("ONLYOFFICE: no se guardó el documento ".$doca.": ".$e->getMessage());
                echo json_encode(array("error" => 1)); exit();
            }
        }
        echo json_encode(array("error" => 0));
        exit();
    }

    /* ===== Pantalla Documentos (con sesión) ===== */
    if ($op === "ver"){ requiere_sesion("vista"); } else { requiere_sesion("ajax"); header("Content-Type: application/json; charset=utf-8"); }
    $yo = usuario_actual_id();

    function doc_error($m){ echo json_encode(array("status" => "error", "message" => $m)); exit(); }
    function doc_sede($v){ return ($v === null || $v === "" || (int)$v === 0) ? null : (int)$v; }
    /* Nivel de la persona en un espacio: "jefe", "editar", "ver" o null (ver models/DocumentoArea.php) */
    function doc_nivel(DocumentoArea $docs, $area_id, $sede_id){
        return $docs->nivel(usuario_actual_id(), $area_id, $sede_id, es_admin(), tiene_permiso("documentos_usar"));
    }
    function doc_requiere(DocumentoArea $docs, $requerido, $area_id, $sede_id, $modo = "ajax"){
        $n = doc_nivel($docs, $area_id, $sede_id);
        if (!DocumentoArea::alcanza($n, $requerido)){ auth_denegar(403, $modo, "No tienes permiso en los documentos de esta área."); }
        return $n;
    }
    /* Documento con el permiso calculado sobre él (respeta si solo le compartieron esa carpeta o ese documento) */
    function doc_documento(DocumentoArea $docs, $doca_id, $requerido, $modo = "ajax"){
        $d = $docs->documento($doca_id);
        if ($d === null){ auth_denegar(404, $modo, "El documento no existe."); }
        $n = $docs->nivel(usuario_actual_id(), $d["area_id"], $d["sede_id"], es_admin(), tiene_permiso("documentos_usar"), $d);
        if (!DocumentoArea::alcanza($n, $requerido)){ auth_denegar(403, $modo, "No tienes permiso sobre este documento."); }
        return $d;
    }

    switch ($op) {
        case "inicio":
            echo json_encode(array("espacios" => $docs->espacios($yo, es_admin(), tiene_permiso("documentos_usar")), "editor" => oo_activo(),
                                   "editables" => OO_EDITABLES, "abre" => array_keys(OO_TIPOS)));
            break;

        case "lista":
            $area = (int)($_POST["area_id"] ?? 0);
            $sede = doc_sede($_POST["sede_id"] ?? null);
            $acc = $docs->acceso_en($yo, $area, $sede, es_admin(), tiene_permiso("documentos_usar"));
            $n = DocumentoArea::nivel_de($acc);
            if (!DocumentoArea::alcanza($n, "ver")){ auth_denegar(403, "ajax", "No tienes permiso en los documentos de esta área."); }
            $lista = DocumentoArea::filtrar($acc, $docs->lista($area, $sede));
            echo json_encode(array("documentos" => $lista, "nivel" => $n, "parcial" => $acc["propio"] === null && $n === "ver" && !array_filter($acc["filas"], function ($f){ return $f["acc_carpeta"] === null && $f["doca_id"] === null; }),
                                   "puede_editar" => DocumentoArea::alcanza($n, "editar"), "puede_quitar" => $n === "jefe"));
            break;

        case "versiones":
            $d = doc_documento($docs, (int)($_POST["doca_id"] ?? 0), "ver");
            echo json_encode(array("documento" => $d, "versiones" => $docs->versiones($d["doca_id"])));
            break;

        /* Documento nuevo, o versión nueva si viene doca_id */
        case "subir":
            $doca = (int)($_POST["doca_id"] ?? 0);
            if (($m = Archivo::validar($_FILES["archivo"] ?? null, true)) !== null){ doc_error($m); }
            if ($doca > 0){
                $d = doc_documento($docs, $doca, "editar");
                $arch = (new Archivo())->guardar($_FILES["archivo"], $yo, true);
                $nota = trim(mb_substr((string)($_POST["nota"] ?? ""), 0, 300)) ?: "Nueva versión subida";
                $n = $docs->nueva_version($doca, $arch, $nota, $yo);
                bitacora("documento_subido", "documento", $doca, $d["doca_titulo"]." · versión ".$n);
                echo json_encode(array("status" => "ok", "version" => $n));
            } else {
                $area = (int)($_POST["area_id"] ?? 0);
                $sede = doc_sede($_POST["sede_id"] ?? null);
                doc_requiere($docs, "editar", $area, $sede);
                $titulo = trim(mb_substr((string)($_POST["titulo"] ?? ""), 0, 200));
                if ($titulo === ""){ $titulo = pathinfo((string)$_FILES["archivo"]["name"], PATHINFO_FILENAME); }
                $carpeta = trim(mb_substr((string)($_POST["carpeta"] ?? ""), 0, 80)) ?: null;
                $descrip = trim(mb_substr((string)($_POST["descrip"] ?? ""), 0, 500)) ?: null;
                $arch = (new Archivo())->guardar($_FILES["archivo"], $yo, true);
                $id = $docs->crear($area, $sede, $titulo, $carpeta, $descrip, $arch, $yo);
                bitacora("documento_subido", "documento", $id, $titulo." · nuevo");
                echo json_encode(array("status" => "ok", "doca_id" => $id));
            }
            break;

        case "quitar":
            $d = doc_documento($docs, (int)($_POST["doca_id"] ?? 0), "jefe");
            $docs->quitar($d["doca_id"]);
            bitacora("documento_quitado", "documento", $d["doca_id"], $d["doca_titulo"]);
            echo json_encode(array("status" => "ok"));
            break;

        /* Ver o descargar una versión (pestaña nueva) */
        case "ver":
            $v = $docs->version((int)($_GET["ver"] ?? 0));
            if ($v === null){ auth_denegar(404, "vista", "La versión no existe."); }
            doc_documento($docs, $v["doca_id"], "ver", "vista");
            $a = (new Archivo())->info($v["arch_id"]);
            if ($a === null){ auth_denegar(404, "vista", "El archivo no existe."); }
            (new Archivo())->enviar($a, !empty($_GET["descargar"]));
            break;

        /* ===== Compartir el espacio (Responsable/Suplente del área o admin) ===== */
        case "accesos":
            $area = (int)($_POST["area_id"] ?? 0);
            $sede = doc_sede($_POST["sede_id"] ?? null);
            doc_requiere($docs, "jefe", $area, $sede);
            require_once("../models/Usuario.php");
            echo json_encode(array("accesos" => $docs->accesos($area, $sede), "personas" => $docs->personas_para_compartir()));
            break;

        case "compartir":
            $area = (int)($_POST["area_id"] ?? 0);
            $sede = doc_sede($_POST["sede_id"] ?? null);
            doc_requiere($docs, "jefe", $area, $sede);
            require_once("../models/Usuario.php");
            $usu = (int)($_POST["usu_id"] ?? 0);
            if (!(new Usuario())->activo($usu)){ doc_error("Elige una persona activa."); }
            $editar = !empty($_POST["editar"]);
            /* Qué se comparte: "area", "c:<carpeta>" o "d:<doca_id>" */
            $que = (string)($_POST["que"] ?? "area");
            $carpeta = null; $doca = null; $texto = "toda el área";
            if (strpos($que, "c:") === 0){
                $carpeta = trim(mb_substr(substr($que, 2), 0, 80));
                if ($carpeta === ""){ doc_error("Elige la carpeta."); }
                $texto = "carpeta ".$carpeta;
            } elseif (strpos($que, "d:") === 0){
                $d = $docs->documento((int)substr($que, 2));
                if ($d === null || (int)$d["area_id"] !== $area || (int)$d["sede_id"] !== (int)$sede){ doc_error("Ese documento no es de esta área."); }
                $doca = (int)$d["doca_id"]; $texto = "documento ".$d["doca_titulo"];
            }
            $docs->dar_acceso($area, $sede, $usu, $editar, $yo, $carpeta, $doca);
            bitacora("documento_compartido", "documento", $doca, "Área ".$area.($sede ? " · sede ".$sede : "")." · ".$texto." → usuario ".$usu.($editar ? " (puede subir)" : " (solo ver)"));
            echo json_encode(array("status" => "ok"));
            break;

        case "dejar_de_compartir":
            $a = $docs->acceso((int)($_POST["acc_id"] ?? 0));
            if ($a === null){ doc_error("Ese acceso ya no existe."); }
            doc_requiere($docs, "jefe", $a["area_id"], $a["sede_id"]);
            $docs->quitar_acceso($a["acc_id"]);
            bitacora("documento_compartido", "documento", null, "Se quitó el acceso del usuario ".$a["usu_id"]." al área ".$a["area_id"]);
            echo json_encode(array("status" => "ok"));
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
