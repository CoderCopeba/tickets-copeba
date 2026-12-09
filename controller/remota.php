<?php
    /* Asistencia remota (RustDesk) desde el detalle del ticket. Ver models/Remota.php. */
    require_once("../config/conexion.php");
    require_once("../models/Remota.php");
    require_once("../models/Ticket.php");
    require_once("../models/Usuario.php");
    require_once("../models/Bodega.php");
    requiere_sesion("ajax");
    header("Content-Type: application/json; charset=utf-8");
    $remota = new Remota();
    $yo = usuario_actual_id();

    function rem_error($m){ echo json_encode(array("status" => "error", "message" => $m)); exit(); }
    function rem_id_valido($id){ $id = preg_replace('/\s+/', '', (string)$id); return preg_match('/^[0-9]{6,12}$/', $id) ? $id : ""; }

    switch ($_GET["op"] ?? "") {
        /* Informática pide conectarse al equipo de quien reportó el ticket */
        case "solicitar":
            requiere_soporte();
            $ticket = new Ticket();
            $tick_id = requiere_acceso_ticket($ticket, $_POST["tick_id"] ?? 0);
            $destino = (int)$ticket->get_ticket_propietario($tick_id);
            if ($destino === $yo){ rem_error("Es tu propio ticket."); }
            /* ID de RustDesk: el del equipo elegido (debe ser de esa persona) o el de su cuenta */
            $rid = "";
            $act = (int)($_POST["act_id"] ?? 0);
            if ($act > 0){
                foreach ((new Bodega())->activos_de($destino) as $a){
                    if ((int)$a["act_id"] === $act){ $rid = rem_id_valido($a["act_rustdesk_id"]); }
                }
            }
            if ($rid === ""){ $rid = rem_id_valido((new Usuario())->rustdesk_id($destino)); }
            if ($rid === ""){ rem_error("Ese equipo no tiene ID de RustDesk registrado. Anótalo en Bodega → Activos (campo RustDesk)."); }
            $con = $remota->solicitar($tick_id, $yo, $destino, $rid);
            notificar(array($destino), "remota", "Informática quiere conectarse a tu equipo",
                      nombre_saludo()." · ticket #".str_pad((string)$tick_id, 5, "0", STR_PAD_LEFT), "../DetalleTicket/?ID=".$tick_id, $con);
            $ticket->insert_evento($tick_id, $yo, "Se pidió autorización para conectarse por asistencia remota");
            bitacora("remota_solicitada", "ticket", $tick_id, "Equipo RustDesk ".$rid);
            echo json_encode(array("status" => "ok", "con_id" => $con, "vence" => Remota::vence()));
            break;

        /* El técnico pregunta cada pocos segundos; el ID solo se entrega si ya autorizaron */
        case "estado":
            $c = $remota->obtener((int)($_POST["con_id"] ?? 0));
            if ($c === null || (int)$c["usu_tecnico"] !== $yo){ auth_denegar(404, "ajax", "La solicitud no existe."); }
            echo json_encode(array("estado" => $c["con_estado"], "restan" => (int)$c["restan"],
                                   "rustdesk_id" => $c["con_estado"] === "autorizada" ? $c["con_rustdesk_id"] : null));
            break;

        /* La persona autoriza con su contraseña o rechaza */
        case "responder":
            $c = $remota->obtener((int)($_POST["con_id"] ?? 0));
            if ($c === null || (int)$c["usu_destino"] !== $yo){ auth_denegar(404, "ajax", "La solicitud no existe."); }
            if ($c["con_estado"] !== "pendiente"){ rem_error($c["con_estado"] === "vencida" ? "La solicitud ya venció. Pide a Informática que la envíe otra vez." : "Esta solicitud ya fue respondida."); }
            if (viendo_como()){ rem_error("En \"Ver como\" no se puede autorizar en nombre de otra persona."); }
            $ip = substr((string)($_SERVER["REMOTE_ADDR"] ?? ""), 0, 45);
            if (($_POST["decision"] ?? "") === "aceptar"){
                /* Máximo 3 intentos de contraseña por solicitud; luego queda rechazada */
                $k = "remota_intentos_".(int)$c["con_id"];
                if (!(new Usuario())->es_pass_actual($yo, (string)($_POST["pass"] ?? ""))){
                    $_SESSION[$k] = ($_SESSION[$k] ?? 0) + 1;
                    if ($_SESSION[$k] >= 3){
                        $remota->responder($c["con_id"], "rechazada", $ip);
                        bitacora("remota_rechazada", "ticket", $c["tick_id"], "3 contraseñas incorrectas");
                        rem_error("Contraseña incorrecta 3 veces: la solicitud se canceló.");
                    }
                    rem_error("La contraseña no es correcta.");
                }
                if (!$remota->responder($c["con_id"], "autorizada", $ip)){ rem_error("La solicitud ya venció."); }
                (new Ticket())->insert_evento($c["tick_id"], $yo, "Autorizó la asistencia remota");
                bitacora("remota_autorizada", "ticket", $c["tick_id"], "Técnico: ".$c["tecnico"]." · equipo ".$c["con_rustdesk_id"]);
            } else {
                $remota->responder($c["con_id"], "rechazada", $ip);
                (new Ticket())->insert_evento($c["tick_id"], $yo, "Rechazó la asistencia remota");
                bitacora("remota_rechazada", "ticket", $c["tick_id"], "Rechazada por la persona");
            }
            echo json_encode(array("status" => "ok"));
            break;

        default:
            auth_denegar(404, "ajax", "Operación no válida.");
    }
