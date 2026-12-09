<?php
    /* Bitácora de acciones importantes: solo Informática (quien atiende tickets) */
    require_once("../config/conexion.php");
    require_once("../models/Bitacora.php");
    requiere_sesion("ajax");
    if (!tiene_permiso("bitacora_ver")){ auth_denegar(403, "ajax", "No tienes permiso para ver la bitácora."); }
    header("Content-Type: application/json; charset=utf-8");

    switch ($_GET["op"] ?? "") {
        case "lista":
            $desde = (string)($_POST["desde"] ?? date("Y-m-d", strtotime("-30 days")));
            $hasta = (string)($_POST["hasta"] ?? date("Y-m-d"));
            foreach (array($desde, $hasta) as $f){
                $d = DateTime::createFromFormat("!Y-m-d", $f);
                if (!$d || $d->format("Y-m-d") !== $f){ echo json_encode(array("status" => "error", "message" => "Revisa las fechas.")); exit(); }
            }
            echo json_encode((new Bitacora())->lista($desde, $hasta, (int)($_POST["usu_id"] ?? 0), (string)($_POST["accion"] ?? "")));
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
