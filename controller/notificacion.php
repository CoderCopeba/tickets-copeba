<?php
    /* Campanita: la pantalla pregunta cada 30 s (solo con la pestaña visible). Consulta ligera. */
    require_once("../config/conexion.php");
    require_once("../models/Bitacora.php");
    requiere_sesion("ajax");
    header("Content-Type: application/json; charset=utf-8");
    $b = new Bitacora();
    $yo = usuario_actual_id();

    /* Recordatorios de Mercadeo (entregas de mañana y equipo sin devolver): no hay tarea programada,
       así que los revisa la campanita de quien gestiona Mercadeo, como mucho una vez por hora en cada
       computadora. Si algo falla, la campanita sigue funcionando. */
    function noti_toca_revisar($clave, $cada){
        $archivo = sys_get_temp_dir().DIRECTORY_SEPARATOR."copeba_recordatorio_".$clave.".txt";
        if (is_file($archivo) && time() - filemtime($archivo) < $cada){ return false; }
        @touch($archivo);
        return true;
    }
    if (($_GET["op"] ?? "") === "resumen" && !viendo_como() && gestiona_mercadeo() && noti_toca_revisar("mercadeo", 3600)){
        try {
            require_once("../models/Mercadeo.php");
            (new Mercadeo())->recordatorios_equipo();
        } catch (Throwable $e) {
            error_log("Recordatorios de Mercadeo: ".$e->getMessage());
        }
    }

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
