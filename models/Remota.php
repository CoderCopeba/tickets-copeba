<?php
    /* Conexión remota con RustDesk desde un ticket.
       1) Informática pide conectarse  2) la persona autoriza con SU contraseña (vence en N s)
       3) solo entonces se entrega el ID de RustDesk al técnico, que abre "rustdesk://ID".
       Estados: pendiente, autorizada, rechazada, vencida. */
    require_once(__DIR__."/Bodega.php");   /* config_valor() */
    class Remota extends Conectar{

        public static function vence(){ return (int)config_valor("remota_vence_segundos", 120); }

        private function fila($sql, array $p){
            $s = $this->Conexion()->prepare($sql);
            $s->execute($p);
            return $s->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        /* Nueva solicitud: las pendientes anteriores del mismo ticket quedan vencidas */
        public function solicitar($tick_id, $tecnico, $destino, $rustdesk_id){
            $pdo = $this->Conexion();
            $pdo->prepare("UPDATE td_conexion_remota SET con_estado = 'vencida' WHERE tick_id = ? AND con_estado = 'pendiente'")->execute(array((int)$tick_id));
            $pdo->prepare("INSERT INTO td_conexion_remota (tick_id, usu_tecnico, usu_destino, con_rustdesk_id) VALUES (?, ?, ?, ?)")
                ->execute(array((int)$tick_id, (int)$tecnico, (int)$destino, $rustdesk_id));
            return (int)$pdo->lastInsertId();
        }

        /* Una solicitud con nombres y los segundos que le quedan */
        public function obtener($con_id){
            $f = $this->fila("
                SELECT c.*, t.tick_titulo, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS tecnico,
                       GREATEST(0, ? - TIMESTAMPDIFF(SECOND, c.fech_crea, NOW())) AS restan
                FROM td_conexion_remota c INNER JOIN tm_ticket t ON t.tick_id = c.tick_id
                INNER JOIN tm_usuario u ON u.usu_id = c.usu_tecnico
                WHERE c.con_id = ?", array(self::vence(), (int)$con_id));
            if ($f && $f["con_estado"] === "pendiente" && (int)$f["restan"] === 0){ $f["con_estado"] = "vencida"; }
            return $f;
        }

        /* La solicitud vigente para esta persona (la campanita la muestra como ventana) */
        public function pendiente_de($usu_id){
            return $this->fila("
                SELECT c.con_id, c.tick_id, t.tick_titulo, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS tecnico,
                       ? - TIMESTAMPDIFF(SECOND, c.fech_crea, NOW()) AS restan
                FROM td_conexion_remota c INNER JOIN tm_ticket t ON t.tick_id = c.tick_id
                INNER JOIN tm_usuario u ON u.usu_id = c.usu_tecnico
                WHERE c.usu_destino = ? AND c.con_estado = 'pendiente' AND c.fech_crea >= NOW() - INTERVAL ? SECOND
                ORDER BY c.con_id DESC LIMIT 1", array(self::vence(), (int)$usu_id, self::vence()));
        }

        /* Solo cambia si sigue pendiente y no ha vencido (dos respuestas a la vez no chocan) */
        public function responder($con_id, $estado, $ip){
            $s = $this->Conexion()->prepare("
                UPDATE td_conexion_remota SET con_estado = ?, con_ip_acepta = ?, fech_respuesta = NOW()
                WHERE con_id = ? AND con_estado = 'pendiente' AND fech_crea >= NOW() - INTERVAL ? SECOND");
            $s->execute(array($estado, $ip, (int)$con_id, self::vence()));
            return $s->rowCount() === 1;
        }
    }
