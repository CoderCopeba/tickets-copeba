<?php
/* Bitácora de acciones importantes (solo la ve Informática) y notificaciones.
   Se registra SOLO lo que importa: inicios de sesión fallidos, contraseñas, cuentas
   y permisos, bodega, compras, conexiones remotas. Nunca búsquedas ni consultas. */
class Bitacora extends Conectar {

    /* Una acción. Quién: la persona en sesión (o $usu_id si no hay sesión, p. ej. login fallido) */
    public function registrar($accion, $entidad = null, $entidad_id = null, $detalle = null, $usu_id = null){
        try {
            $this->Conexion()->prepare("
                INSERT INTO td_bitacora (usu_id, actor_real, bit_accion, bit_entidad, bit_entidad_id, bit_detalle, bit_ip)
                VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute(array(
                    $usu_id !== null ? (int)$usu_id : usuario_actual_id(),
                    viendo_como() ? admin_real_id() : null,
                    mb_substr((string)$accion, 0, 40),
                    $entidad,
                    $entidad_id === null ? null : (int)$entidad_id,
                    $detalle === null ? null : mb_substr((string)$detalle, 0, 300),
                    substr((string)($_SERVER["REMOTE_ADDR"] ?? "cli"), 0, 45),
                ));
        } catch (Exception $e) {
            /* La bitácora nunca debe impedir la operación */
            error_log("Bitácora no registrada (".$accion."): ".$e->getMessage());
        }
    }

    /* Consulta para Informática: filtros opcionales por fechas, persona y acción */
    public function lista($desde, $hasta, $usu_id = 0, $accion = ""){
        $sql = "SELECT b.bit_id, b.fech_crea, b.bit_accion, b.bit_entidad, b.bit_entidad_id, b.bit_detalle, b.bit_ip,
                       TRIM(CONCAT(COALESCE(u.usu_nom, ''), ' ', COALESCE(u.usu_ape, ''))) AS persona, u.usu_usuario,
                       TRIM(CONCAT(COALESCE(r.usu_nom, ''), ' ', COALESCE(r.usu_ape, ''))) AS actor_real
                FROM td_bitacora b
                LEFT JOIN tm_usuario u ON u.usu_id = b.usu_id
                LEFT JOIN tm_usuario r ON r.usu_id = b.actor_real
                WHERE b.fech_crea >= ? AND b.fech_crea < ? + INTERVAL 1 DAY";
        $p = array($desde, $hasta);
        if ((int)$usu_id > 0){ $sql .= " AND b.usu_id = ?"; $p[] = (int)$usu_id; }
        if ($accion !== ""){ $sql .= " AND b.bit_accion = ?"; $p[] = $accion; }
        $sql .= " ORDER BY b.bit_id DESC LIMIT 2000";
        $s = $this->Conexion()->prepare($sql);
        $s->execute($p);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ===================== Notificaciones ===================== */

    /* Avisa a varias personas a la vez (un solo INSERT). No se avisa a uno mismo. */
    public function notificar(array $usu_ids, $tipo, $titulo, $texto = null, $url = null, $ref_id = null){
        $ids = array_values(array_unique(array_filter(array_map("intval", $usu_ids), function ($x){
            return $x > 0 && $x !== usuario_actual_id();
        })));
        if (!$ids){ return; }
        $marcas = implode(", ", array_fill(0, count($ids), "(?, ?, ?, ?, ?, ?)"));
        $v = array();
        foreach ($ids as $id){
            array_push($v, $id, $tipo, mb_substr((string)$titulo, 0, 200),
                       $texto === null ? null : mb_substr((string)$texto, 0, 300), $url, $ref_id === null ? null : (int)$ref_id);
        }
        try {
            $this->Conexion()->prepare("INSERT INTO td_notificacion (usu_id, noti_tipo, noti_titulo, noti_texto, noti_url, noti_ref_id) VALUES ".$marcas)
                ->execute($v);
        } catch (Exception $e) {
            error_log("Notificación no registrada (".$tipo."): ".$e->getMessage());
        }
    }

    /* Pendientes y últimas 15 de la persona, en una consulta */
    public function mis_notificaciones($usu_id){
        $s = $this->Conexion()->prepare("
            SELECT noti_id, noti_tipo, noti_titulo, noti_texto, noti_url, noti_leida, fech_crea
            FROM td_notificacion WHERE usu_id = ?
            ORDER BY noti_leida, noti_id DESC LIMIT 15");
        $s->execute(array((int)$usu_id));
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sin_leer($usu_id){
        $s = $this->Conexion()->prepare("SELECT COUNT(*) FROM td_notificacion WHERE usu_id = ? AND noti_leida = 0");
        $s->execute(array((int)$usu_id));
        return (int)$s->fetchColumn();
    }

    public function marcar_leida($usu_id, $noti_id = null){
        $sql = "UPDATE td_notificacion SET noti_leida = 1, fech_leida = NOW() WHERE usu_id = ? AND noti_leida = 0";
        $p = array((int)$usu_id);
        if ($noti_id !== null){ $sql .= " AND noti_id = ?"; $p[] = (int)$noti_id; }
        $this->Conexion()->prepare($sql)->execute($p);
    }
}

/* Atajo: bitacora("pass_cambiada", "usuario", $id, "detalle") */
function bitacora($accion, $entidad = null, $entidad_id = null, $detalle = null, $usu_id = null){
    static $b = null;
    if ($b === null){ $b = new Bitacora(); }
    $b->registrar($accion, $entidad, $entidad_id, $detalle, $usu_id);
}

/* Atajo: notificar([ids], "compra_aprobar", "Título", "texto", "../Compras/?sol=5", 5) */
function notificar(array $usu_ids, $tipo, $titulo, $texto = null, $url = null, $ref_id = null){
    static $b = null;
    if ($b === null){ $b = new Bitacora(); }
    $b->notificar($usu_ids, $tipo, $titulo, $texto, $url, $ref_id);
}
