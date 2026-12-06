<?php
    /* "Mi perfil": cada persona edita SOLO sus propios datos (el id sale de la sesión).
       El nombre completo, el usuario y el correo institucional los define Informática. */
    require_once("../config/conexion.php");
    require_once("../models/Usuario.php");
    require_once("../models/Area.php");

    requiere_sesion("ajax");
    $usuario = new Usuario();
    $yo = usuario_actual_id();
    $op = $_GET["op"] ?? "";

    function perfil_error($mensaje){
        echo json_encode(array("status" => "error", "message" => $mensaje));
        exit();
    }
    function perfil_ok($extra = array()){
        echo json_encode(array_merge(array("status" => "ok"), $extra));
    }

    switch ($op) {
        case "ver":
            $p = $usuario->perfil($yo);
            if ($p === null){ auth_denegar(404, "ajax"); }
            $area = (new Area())->resumen_usuario($yo);
            echo json_encode(array(
                "nombre"          => trim($p["usu_nom"]." ".$p["usu_ape"]),
                "usuario"         => $p["usu_usuario"],
                "correo"          => $p["usu_correo"],
                "nom_pref"        => (string)$p["usu_nom_pref"],
                "foto"            => $p["usu_foto"] ? "../../controller/perfil.php?op=foto&id=".(int)$yo."&v=".$p["usu_foto"] : null,
                "correo_personal" => (string)$p["usu_correo_personal"],
                "telefono"        => (string)$p["usu_telefono"],
                "tema"            => $p["usu_tema"] ?: "claro",
                "inicio"          => $p["usu_inicio"] ?: "Home",
                "inicios"         => Usuario::INICIOS,
                "area"            => $area,
            ));
            break;

        case "identidad":
            $pref = trim(preg_replace('/\s+/', ' ', (string)($_POST["nom_pref"] ?? "")));
            if (mb_strlen($pref) > 60){ perfil_error("El nombre preferido puede tener hasta 60 caracteres."); }
            $usuario->guardar_identidad($yo, $pref);
            perfil_ok();
            break;

        case "contacto":
            $correo = trim((string)($_POST["correo_personal"] ?? ""));
            $tel    = trim((string)($_POST["telefono"] ?? ""));
            if ($correo !== "" && (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150)){
                perfil_error("Escribe un correo personal válido.");
            }
            if ($tel !== "" && !preg_match('/^[0-9 +()\-\/ext\.]{4,30}$/i', $tel)){
                perfil_error("El teléfono solo puede tener números, espacios y los signos + - ( ).");
            }
            $usuario->guardar_contacto($yo, $correo, $tel);
            perfil_ok();
            break;

        case "apariencia":
            $tema   = (string)($_POST["tema"] ?? "claro");
            $inicio = (string)($_POST["inicio"] ?? "Home");
            $usuario->guardar_apariencia($yo, $tema, $inicio);
            perfil_ok();
            break;

        /* Foto: JPG o PNG hasta 2 MB; se recorta cuadrada y se guarda como JPEG de 256 px */
        case "foto_subir":
            $f = $_FILES["foto"] ?? null;
            if (!$f || $f["error"] !== UPLOAD_ERR_OK){ perfil_error("Elige una imagen JPG o PNG."); }
            if ($f["size"] > 2 * 1024 * 1024){ perfil_error("La imagen pesa más de 2 MB."); }
            $info = @getimagesize($f["tmp_name"]);
            if (!$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG), true)){ perfil_error("Solo se aceptan imágenes JPG o PNG."); }
            if ($info[0] * $info[1] > 40000000){ perfil_error("La imagen es demasiado grande."); }
            $src = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($f["tmp_name"]) : @imagecreatefromjpeg($f["tmp_name"]);
            if (!$src){ perfil_error("No se pudo leer la imagen."); }
            $lado = min($info[0], $info[1]);
            $dst = imagecreatetruecolor(256, 256);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   /* PNG transparente -> fondo blanco */
            imagecopyresampled($dst, $src, 0, 0, (int)(($info[0] - $lado) / 2), (int)(($info[1] - $lado) / 2), 256, 256, $lado, $lado);
            ob_start(); imagejpeg($dst, null, 85); $jpeg = ob_get_clean();
            $usuario->guardar_foto($yo, $jpeg);
            perfil_ok(array("foto" => "../../controller/perfil.php?op=foto&id=".(int)$yo."&v=".date("YmdHis")));
            break;

        case "foto_quitar":
            $usuario->guardar_foto($yo, null);
            perfil_ok();
            break;

        /* Imagen de cualquier persona (se ve en el menú, tickets y directorio). La URL lleva
           la versión (?v=), así que el navegador la guarda en caché y no la vuelve a pedir. */
        case "foto":
            $jpeg = $usuario->foto((int)($_GET["id"] ?? 0));
            if ($jpeg === null){ http_response_code(404); exit(); }
            header_remove("Pragma");
            header("Content-Type: image/jpeg");
            header("Cache-Control: private, max-age=31536000, immutable");
            header("X-Content-Type-Options: nosniff");
            echo $jpeg;
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
?>
