<?php
    /* Permisos personalizados: solo el Administrador del sistema */
    require_once("../config/conexion.php");
    require_once("../models/Permiso.php");
    requiere_sesion("ajax");
    requiere_rol(array(ROL_ADMIN));
    header("Content-Type: application/json; charset=utf-8");
    $permiso = new Permiso();

    switch ($_GET["op"] ?? "") {
        /* Catálogo y todas las personas con base, ajustes y permisos efectivos */
        case "lista":
            $personas = array();
            foreach ($permiso->personas() as $p){
                $admin = (int)$p["rol_id"] === ROL_ADMIN;
                $personas[] = array(
                    "id" => (int)$p["usu_id"], "nombre" => trim($p["usu_nom"]." ".$p["usu_ape"]), "usuario" => $p["usu_usuario"],
                    "areas" => $p["areas"] ?? "", "admin" => $admin,
                    "base" => array_keys(array_filter(permisos_base($p))),
                    "tiene" => $admin ? array_keys(PERMISOS) : array_keys(array_filter(permisos_efectivos($p))),
                );
            }
            $catalogo = array();
            foreach (PERMISOS as $k => $x){ $catalogo[] = array("clave" => $k, "grupo" => $x[0], "texto" => $x[1], "ayuda" => $x[2], "base" => $x[3]); }
            $sedes = $areas = array();
            foreach ($permiso->sedes_y_areas() as $f){ if ($f["t"] === "sede"){ $sedes[] = $f["nom"]; } else { $areas[] = $f["nom"]; } }
            echo json_encode(array("permisos" => $catalogo, "personas" => $personas, "sedes" => $sedes, "areas" => $areas));
            break;

        case "guardar":
            $p = $permiso->persona((int)($_POST["usu_id"] ?? 0));
            if ($p === null){ echo json_encode(array("status" => "error", "message" => "La persona no existe o está desactivada.")); exit(); }
            if ((int)$p["rol_id"] === ROL_ADMIN){ echo json_encode(array("status" => "error", "message" => "El Administrador del sistema ya tiene todos los permisos.")); exit(); }
            $marcados = array_values(array_intersect(array_map("strval", (array)($_POST["permisos"] ?? array())), array_keys(PERMISOS)));
            $cambios = $permiso->guardar($p, $marcados, usuario_actual_id());
            if ($cambios){ bitacora("permisos_cambiados", "usuario", (int)$p["usu_id"], $p["usu_usuario"]." · ".implode(", ", $cambios)); }
            echo json_encode(array("status" => "ok", "cambios" => count($cambios)));
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
