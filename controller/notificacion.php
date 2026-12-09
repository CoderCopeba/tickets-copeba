<?php
    /* Campanita: la pantalla pregunta cada 30 s (solo con la pestaña visible). Consulta ligera. */
    require_once("../config/conexion.php");
    require_once("../models/Bitacora.php");
    requiere_sesion("ajax");
    header("Content-Type: application/json; charset=utf-8");
    $b = new Bitacora();
    $yo = usuario_actual_id();

    switch ($_GET["op"] ?? "") {
        case "resumen":
            /* Si Informática pidió conectarse a su equipo, la pantalla abre la ventana de autorización */
            require_once("../models/Remota.php");
            echo json_encode(array("sin_leer" => $b->sin_leer($yo), "lista" => $b->mis_notificaciones($yo),
                                   "remota" => (new Remota())->pendiente_de($yo)));
            break;

        case "leer":
            $b->marcar_leida($yo, (int)($_POST["noti_id"] ?? 0) ?: null);
            echo json_encode(array("status" => "ok"));
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
