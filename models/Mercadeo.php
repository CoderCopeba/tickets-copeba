<?php
/* Área de Mercadeo: equipo para eventos y solicitudes.
   - Equipo: artículos de la categoría "Utilería" en la bodega de Mercadeo. Las pantallas
     Bocinas / Carrileras / Toldos muestran los que empiezan con esa palabra. Inventario,
     préstamos y devoluciones son los de Bodega (models/Bodega.php).
   - Solicitudes:
     - actividad: la pide una institución, persona o grupo de fuera; la registra la agencia
       con la carta en PDF. Crea su evento (tm_evento) y reserva el equipo en td_evento_recurso
       (tablas de 2026-12-11_mercadeo_eventos.sql). Quién la aprueba depende de lo que piden (APROBACION):
       equipo o promotor, el encargado de Mercadeo; patrocinio, donación o presencia, Administración.
     - trabajo: pedido interno a Mercadeo (diseño, publicidad).
   Migración: instalar/migraciones/2026-12-11_mercadeo.sql */
require_once(__DIR__."/Bodega.php");

class Mercadeo extends Conectar {

    /* Categoría del equipo que se presta */
    const CATEGORIA = "Utilería";
    /* Tipo de equipo (carpeta de la pantalla) => [título, palabra con que empieza el nombre] */
    const TIPOS = array("bocinas" => array("Bocinas", "Bocina"), "carrileras" => array("Carrileras", "Carrilera"), "toldos" => array("Toldos", "Toldo"));
    /* Estado del evento según el de la solicitud */
    const ESTADO_EVENTO = array("pendiente" => "planificado", "revision" => "planificado", "confirmada" => "confirmado",
                                "reprogramada" => "confirmado", "entregada" => "en_curso", "completada" => "realizado",
                                "rechazada" => "cancelado", "cancelada" => "cancelado");

    const TIPOS_SOLICITUD = array("actividad", "trabajo");
    /* Apoyos que puede pedir una actividad */
    const APOYOS = array("prestacion" => "Prestación de equipo", "patrocinio" => "Patrocinio", "donacion" => "Donación",
                         "promotor" => "Promotor", "presencia" => "Presencia");
    /* Vistos buenos => quién los da (columnas vb_<clave>_usu). vb_agencia queda en la tabla: ya no se pide. */
    const VISTOS = array("mercadeo" => "Encargado de Mercadeo", "gerencia" => "Administración");
    /* Qué apoyos aprueba cada uno: una actividad necesita el visto bueno de cada uno al que le toque algo */
    const APROBACION = array("mercadeo" => array("prestacion", "promotor"), "gerencia" => array("patrocinio", "donacion", "presencia"));
    /* Estados en los que una solicitud sigue abierta */
    const ABIERTAS = array("pendiente", "revision", "confirmada", "reprogramada", "entregada", "proceso");
    /* Antes de entregar: se puede dar visto bueno, reprogramar, rechazar o cancelar */
    const ANTES_DE_ENTREGAR = array("pendiente", "revision", "confirmada", "reprogramada");
    /* Se puede editar mientras no esté confirmada */
    const EDITABLES = array("pendiente", "revision");

    private function todos($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql);
        $s->execute($p);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    private function fila($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql);
        $s->execute($p);
        $f = $s->fetch(PDO::FETCH_ASSOC);
        return $f === false ? null : $f;
    }
    private function ejecutar($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql);
        $s->execute($p);
        return $s->rowCount();
    }
    private static function marcas(array $lista){ return implode(", ", array_fill(0, count($lista), "?")); }
    private static function ids(array $filas){ return array_map("intval", array_column($filas, "usu_id")); }

    /* ---------- Equipo ---------- */

    /* Bodega de Mercadeo (la primera activa del área), o null si falta la migración */
    public function bodega(){
        return $this->fila("SELECT b.bod_id, b.bod_nom, b.area_id, b.sede_id
                            FROM tm_bodega b INNER JOIN tm_area a ON a.area_id = b.area_id
                            WHERE a.area_nom = ? AND b.est = 1 ORDER BY b.bod_id LIMIT 1", array(AREA_MERCADEO));
    }

    /* catart_id de Utilería, o null */
    public function categoria(){
        $f = $this->fila("SELECT catart_id FROM tm_categoria_articulo WHERE catart_nom = ? AND est = 1", array(self::CATEGORIA));
        return $f ? (int)$f["catart_id"] : null;
    }

    /* Tipo (bocinas, carrileras, toldos) según el nombre del artículo, o null si es otra utilería */
    public static function tipo_de($art_nom){
        $n = mb_strtolower(trim((string)$art_nom));
        foreach (self::TIPOS as $tipo => $t){
            if (strpos($n, mb_strtolower($t[1])) === 0){ return $tipo; }
        }
        return null;
    }
    /* Grupo para mostrar: "Bocinas", "Carrileras", "Toldos" u "Otra utilería" */
    public static function grupo_de($art_nom){
        $t = self::tipo_de($art_nom);
        return $t ? self::TIPOS[$t][0] : "Otra utilería";
    }

    /* Utilería con lo disponible en la bodega de Mercadeo (para pedir y para elegir) */
    public function articulos($bod_id){
        $r = $this->todos("
            SELECT a.art_id, a.art_nom, a.art_unidad, c.catart_id, COALESCE(x.exi_cantidad, 0) AS disponible
            FROM tm_articulo a
            INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
            LEFT JOIN td_existencia x ON x.art_id = a.art_id AND x.bod_id = ?
            WHERE a.est = 1 AND c.est = 1 AND c.catart_nom = ?
            ORDER BY a.art_nom", array((int)$bod_id, self::CATEGORIA));
        foreach ($r as &$a){ $a["grupo"] = self::grupo_de($a["art_nom"]); }
        unset($a);
        return $r;
    }

    /* ---------- Quién gestiona y quién confirma ---------- */

    /* Mercadeo: Mercadeo y Diseño (sin Pasantes) más quien tenga el permiso dado a mano, menos a quien se le quitó */
    public function gestores(){
        return self::ids($this->todos("
            SELECT u.usu_id FROM tm_usuario u
            WHERE u.est = 1 AND (
                  (".SQL_ES_MERCADEO."
                   AND NOT EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_gestionar' AND pu.perm_valor = 0))
               OR EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_gestionar' AND pu.perm_valor = 1))"));
    }

    /* Promotores: quienes están en el área Promotores o tienen "Promotor" (o Promotora) en su Puesto */
    public function promotores(){
        return self::ids($this->todos("
            SELECT DISTINCT u.usu_id FROM tm_usuario u
            INNER JOIN td_area_usuario au ON au.usu_id = u.usu_id AND au.est = 1
            INNER JOIN tm_area a ON a.area_id = au.area_id AND a.est = 1
            WHERE u.est = 1 AND (a.area_nom = ? OR au.au_puesto LIKE '%promotor%')", array(AREA_PROMOTORES)));
    }

    /* Gerencia: Responsable de Gerencia y Administración (salvo que se le quite) y quien tenga el permiso dado */
    public function gerentes(){
        return self::ids($this->todos("
            SELECT u.usu_id FROM tm_usuario u
            WHERE u.est = 1 AND (
                  (EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
                          WHERE au.usu_id = u.usu_id AND au.est = 1 AND au.fun_id = 1 AND a.area_nom = ?)
                   AND NOT EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_gerencia' AND pu.perm_valor = 0))
               OR EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_gerencia' AND pu.perm_valor = 1))",
            array(AREA_GERENCIA)));
    }

    /* ===== Agenda de promotores ===== */
    /* Llamadas sin respuesta al solicitante: después de estas, se llama al contacto de respaldo */
    const MAX_INTENTOS = 2;
    const ESTADOS_PROMOTOR = array("realizada" => "Realizada", "no_realizada" => "No se realizó", "reprogramada" => "Reprogramada");

    /* Actividades donde hay promotores asignados, de $desde a $hasta; con $usu_id, solo las de esa persona */
    public function agenda($desde, $hasta, $usu_id = null){
        $p = array($desde, $hasta);
        $solo = "";
        if ($usu_id !== null){ $solo = " AND sp.usu_id = ?"; $p[] = (int)$usu_id; }
        return $this->todos("
            SELECT sp.usu_id, p.usu_usuario, TRIM(CONCAT(p.usu_nom, ' ', COALESCE(p.usu_ape, ''))) AS promotor, p.usu_telefono,
                   sp.smpe_estado, sp.smpe_obs, sp.smpe_fech,
                   s.smer_id, s.smer_estado, s.smer_solicitante, s.smer_titulo, s.smer_descrip, s.smer_lugar,
                   s.smer_contacto, s.smer_telefono, s.smer_observacion, s.fech_evento,
                   TIME_FORMAT(s.hora_evento, '%H:%i') AS hora_evento, se.sede_nom, s.arch_id, ar.arch_nombre
            FROM td_solicitud_mercadeo_persona sp
            INNER JOIN tm_solicitud_mercadeo s ON s.smer_id = sp.smer_id
            INNER JOIN tm_usuario p ON p.usu_id = sp.usu_id
            LEFT JOIN tm_sede se ON se.sede_id = s.sede_id
            LEFT JOIN tm_archivo ar ON ar.arch_id = s.arch_id
            WHERE sp.est = 1 AND sp.smpe_apoyo = 'promotor' AND s.est = 1 AND s.smer_tipo = 'actividad'
              AND s.smer_estado NOT IN ('rechazada', 'cancelada') AND s.fech_evento BETWEEN ? AND ?".$solo."
            ORDER BY s.fech_evento, s.hora_evento, s.smer_id, p.usu_usuario", $p);
    }

    /* El promotor anota cómo le fue. Solo en una actividad donde está asignado: devuelve false si no */
    public function marcar_promotor($smer_id, $usu_id, $estado, $obs){
        return $this->ejecutar("UPDATE td_solicitud_mercadeo_persona SET smpe_estado = ?, smpe_obs = ?, smpe_fech = NOW()
                                 WHERE smer_id = ? AND usu_id = ? AND smpe_apoyo = 'promotor' AND est = 1",
                                array($estado, $obs, (int)$smer_id, (int)$usu_id)) > 0;
    }

    /* Nombre y celular de una persona, para su hoja de programación aunque no tenga actividades */
    public function persona_agenda($usu_id){
        return $this->fila("SELECT TRIM(CONCAT(usu_nom, ' ', COALESCE(usu_ape, ''))) AS nombre, usu_telefono FROM tm_usuario WHERE usu_id = ?", array((int)$usu_id));
    }

    /* ¿Va como promotor a esta solicitud? (para que pueda ver su carta) */
    public function es_promotor_de($smer_id, $usu_id){
        return (bool)$this->fila("SELECT 1 AS si FROM td_solicitud_mercadeo_persona WHERE smer_id = ? AND usu_id = ? AND smpe_apoyo = 'promotor' AND est = 1",
                                  array((int)$smer_id, (int)$usu_id));
    }

    /* ---------- Recordatorios de equipo (campanita) ----------
       A quienes gestionan Mercadeo: equipo que se entrega mañana (o hoy, si nadie lo vio el día antes)
       y equipo que ya debía haber vuelto. Cada aviso sale una sola vez por persona; si cambia la fecha,
       sale uno nuevo (la fecha va en el título). Devuelve cuántos avisos se crearon. */
    public function recordatorios_equipo($hoy = null){
        $zona = new DateTimeZone("America/Guatemala");
        $dia = $hoy ? new DateTime($hoy, $zona) : new DateTime("today", $zona);
        $h = $dia->format("Y-m-d");
        $m = (clone $dia)->modify("+1 day")->format("Y-m-d");
        $sols = $this->todos("
            SELECT smer_id, smer_estado, smer_titulo, smer_solicitante, smer_lugar,
                   COALESCE(fech_requerida, fech_evento) AS entrega, TIME_FORMAT(hora_entrega, '%H:%i') AS hora_entrega, fech_devolver
            FROM tm_solicitud_mercadeo
            WHERE est = 1 AND smer_tipo = 'actividad' AND FIND_IN_SET('prestacion', smer_apoyos) > 0
              AND ((smer_estado IN ('confirmada', 'reprogramada') AND COALESCE(fech_requerida, fech_evento) BETWEEN ? AND ?)
                OR (smer_estado = 'entregada' AND fech_devolver IS NOT NULL AND fech_devolver < ?))",
            array($h, $m, $h));
        if (!$sols){ return 0; }
        $para = $this->gestores();
        if (!$para){ return 0; }

        $fmt = function ($f){ return date("d/m/Y", strtotime($f)); };
        $avisos = array();
        foreach ($sols as $s){
            $folio = "SM-".str_pad((string)(int)$s["smer_id"], 4, "0", STR_PAD_LEFT);
            $quien = trim($s["smer_titulo"].($s["smer_solicitante"] ? " · ".$s["smer_solicitante"] : ""));
            if ($s["smer_estado"] === "entregada"){
                $avisos[] = array("mercadeo_devolucion", "Equipo sin devolver · ".$folio." (debía volver el ".$fmt($s["fech_devolver"]).")",
                                  $quien.". Revisa con quién está y registra la devolución en la pestaña Préstamos.", (int)$s["smer_id"]);
            } else {
                $cuando = $s["entrega"] === $h ? "Hoy" : "Mañana";
                $avisos[] = array("mercadeo_entrega", "Entrega de equipo el ".$fmt($s["entrega"])." · ".$folio,
                                  $cuando.($s["hora_entrega"] ? " a las ".$s["hora_entrega"] : "").": ".$quien.($s["smer_lugar"] ? " (".$s["smer_lugar"].")" : "").".",
                                  (int)$s["smer_id"]);
            }
        }

        /* Los que ya se mandaron (misma persona, tipo, solicitud y título) no se repiten */
        $ids = array_values(array_unique(array_column($avisos, 3)));
        $marcas = implode(", ", array_fill(0, count($ids), "?"));
        $ya = array();
        foreach ($this->todos("SELECT usu_id, noti_tipo, noti_ref_id, noti_titulo FROM td_notificacion
                               WHERE noti_tipo IN ('mercadeo_entrega', 'mercadeo_devolucion') AND noti_ref_id IN (".$marcas.")", $ids) as $n){
            $ya[$n["usu_id"]."|".$n["noti_tipo"]."|".$n["noti_ref_id"]."|".$n["noti_titulo"]] = true;
        }
        $filas = array(); $v = array();
        foreach ($avisos as $a){
            foreach ($para as $u){
                $titulo = mb_substr($a[1], 0, 200);
                if (isset($ya[$u."|".$a[0]."|".$a[3]."|".$titulo])){ continue; }
                $filas[] = "(?, ?, ?, ?, ?, ?)";
                array_push($v, (int)$u, $a[0], $titulo, mb_substr($a[2], 0, 300), "../SolicitudesMercadeo/?id=".$a[3], $a[3]);
            }
        }
        if (!$filas){ return 0; }
        $this->ejecutar("INSERT INTO td_notificacion (usu_id, noti_tipo, noti_titulo, noti_texto, noti_url, noti_ref_id) VALUES ".implode(", ", $filas), $v);
        return count($filas);
    }

    /* Nombre para mostrar: "Nombre Apellido (usuario)", o null si no existe */
    public function nombre_usuario($usu_id){
        $f = $this->fila("SELECT usu_nom, usu_ape, usu_usuario FROM tm_usuario WHERE usu_id = ?", array((int)$usu_id));
        return $f ? trim($f["usu_nom"]." ".$f["usu_ape"])." (".$f["usu_usuario"].")" : null;
    }

    /* Encargado de Mercadeo: Responsable o Suplente de Mercadeo (salvo que se le quite) y quien tenga el permiso dado */
    public function encargados(){
        return self::ids($this->todos("
            SELECT u.usu_id FROM tm_usuario u
            WHERE u.est = 1 AND (
                  (".SQL_ES_ENCARGADO_MERCADEO."
                   AND NOT EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_aprobar' AND pu.perm_valor = 0))
               OR EXISTS(SELECT 1 FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id AND pu.perm_clave = 'mercadeo_aprobar' AND pu.perm_valor = 1))"));
    }

    /* Quienes deben aprobar una actividad con esos apoyos ("prestacion,donacion") */
    public function aprobadores($apoyos){
        $req = self::requeridos($apoyos);
        if (!$req){ return array(); }
        /* El encargado de Mercadeo aprueba todo; Administración, además, lo suyo */
        $r = in_array("gerencia", $req, true) ? array_merge($this->encargados(), $this->gerentes()) : $this->encargados();
        return array_values(array_unique($r));
    }

    /* Sedes de una persona: primero la de su cuenta, después las de sus áreas */
    public function sedes_de($usu_id){
        return array_values(array_unique(array_map("intval", array_column($this->todos("
            SELECT sede_id, 0 AS orden FROM tm_usuario WHERE usu_id = ? AND sede_id IS NOT NULL
            UNION ALL SELECT sede_id, au_id FROM td_area_usuario WHERE usu_id = ? AND est = 1 AND sede_id IS NOT NULL
            ORDER BY orden",
            array((int)$usu_id, (int)$usu_id)), "sede_id"))));
    }

    /* ---------- Solicitudes ---------- */

    const SQL_SOLICITUD = "
        SELECT s.smer_id, s.smer_tipo, s.eve_id, s.usu_id, s.sede_id, s.smer_solicitante, s.smer_contacto, s.smer_telefono,
               s.smer_titulo, s.smer_apoyos, s.smer_monto, s.smer_descrip, s.smer_lugar,
               s.fech_requerida, TIME_FORMAT(s.hora_entrega, '%H:%i') AS hora_entrega,
               s.fech_evento, TIME_FORMAT(s.hora_evento, '%H:%i') AS hora_evento, s.fech_devolver,
               s.smer_observacion, s.arch_id, s.smer_estado, s.smer_estado_obs,
               s.vb_agencia_usu, s.vb_agencia_fech, s.vb_gerencia_usu, s.vb_gerencia_fech, s.vb_mercadeo_usu, s.vb_mercadeo_fech,
               s.usu_atiende, s.fech_crea, s.fech_modi,
               TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS registro, u.usu_usuario AS registro_usuario, se.sede_nom,
               TRIM(CONCAT(COALESCE(t.usu_nom, ''), ' ', COALESCE(t.usu_ape, ''))) AS atiende,
               TRIM(CONCAT(COALESCE(va.usu_nom, ''), ' ', COALESCE(va.usu_ape, ''))) AS vb_agencia,
               TRIM(CONCAT(COALESCE(vg.usu_nom, ''), ' ', COALESCE(vg.usu_ape, ''))) AS vb_gerencia,
               TRIM(CONCAT(COALESCE(vm.usu_nom, ''), ' ', COALESCE(vm.usu_ape, ''))) AS vb_mercadeo,
               ar.arch_nombre,
               (s.smer_estado = 'entregada' AND s.fech_devolver IS NOT NULL AND s.fech_devolver < CURDATE()) AS atrasada,
               (SELECT GROUP_CONCAT(CONCAT(r.evr_cantidad, ' × ', a.art_nom) ORDER BY r.evr_id SEPARATOR ', ')
                  FROM td_evento_recurso r INNER JOIN tm_articulo a ON a.art_id = r.art_id
                 WHERE r.eve_id = s.eve_id AND r.evr_estado <> 'cancelado') AS equipo,
               (SELECT GROUP_CONCAT(p.usu_usuario ORDER BY p.usu_usuario SEPARATOR ', ')
                  FROM td_solicitud_mercadeo_persona sp INNER JOIN tm_usuario p ON p.usu_id = sp.usu_id
                 WHERE sp.smer_id = s.smer_id AND sp.est = 1 AND sp.smpe_apoyo = 'presencia') AS personas,
               (SELECT GROUP_CONCAT(p.usu_usuario ORDER BY p.usu_usuario SEPARATOR ', ')
                  FROM td_solicitud_mercadeo_persona sp INNER JOIN tm_usuario p ON p.usu_id = sp.usu_id
                 WHERE sp.smer_id = s.smer_id AND sp.est = 1 AND sp.smpe_apoyo = 'promotor') AS promotores,
               (SELECT GROUP_CONCAT(CONCAT_WS(' · ', c.smco_nombre, c.smco_telefono) ORDER BY c.smco_id SEPARATOR ', ')
                  FROM td_solicitud_mercadeo_contacto c WHERE c.smer_id = s.smer_id AND c.est = 1) AS respaldos
        FROM tm_solicitud_mercadeo s
        INNER JOIN tm_usuario u ON u.usu_id = s.usu_id
        LEFT JOIN tm_sede se ON se.sede_id = s.sede_id
        LEFT JOIN tm_usuario t ON t.usu_id = s.usu_atiende
        LEFT JOIN tm_usuario va ON va.usu_id = s.vb_agencia_usu
        LEFT JOIN tm_usuario vg ON vg.usu_id = s.vb_gerencia_usu
        LEFT JOIN tm_usuario vm ON vm.usu_id = s.vb_mercadeo_usu
        LEFT JOIN tm_archivo ar ON ar.arch_id = s.arch_id";

    /* Todas (Mercadeo, Gerencia) o las que registró la persona y las de sus agencias */
    public function lista($usu_id, $todas){
        $sql = self::SQL_SOLICITUD." WHERE s.est = 1";
        $p = array();
        if (!$todas){
            $sql .= " AND (s.usu_id = ?
                           OR s.sede_id IN (SELECT x.sede_id FROM tm_usuario x WHERE x.usu_id = ?)
                           OR s.sede_id IN (SELECT au.sede_id FROM td_area_usuario au WHERE au.usu_id = ? AND au.est = 1))";
            array_push($p, (int)$usu_id, (int)$usu_id, (int)$usu_id);
        }
        $filas = $this->todos($sql." ORDER BY s.smer_id DESC LIMIT 1000", $p);
        /* Falta llamar: ya hay respuesta (aceptada o no) y aún no se registró que se le informó esa respuesta */
        $ids = array_column($filas, "smer_id");
        $informadas = array(); $intentos = array(); $ultimo = array();
        if ($ids){
            foreach ($this->todos("SELECT smer_id, smseg_estado, fech_crea FROM td_solicitud_mercadeo_seguimiento
                                   WHERE smseg_tipo = 'llamada' AND smer_id IN (".implode(", ", array_fill(0, count($ids), "?")).")", $ids) as $g){
                $informadas[$g["smer_id"]."|".$g["smseg_estado"]] = true;
                /* Intentos sin respuesta: cuántos y el último */
                if ($g["smseg_estado"] === "no_contesto"){
                    $intentos[$g["smer_id"]] = ($intentos[$g["smer_id"]] ?? 0) + 1;
                    $ultimo[$g["smer_id"]] = max($ultimo[$g["smer_id"]] ?? "", $g["fech_crea"]);
                }
            }
        }
        foreach ($filas as &$f){
            $r = self::resultado($f);
            $f["por_llamar"] = $r !== null && !isset($informadas[$f["smer_id"]."|".$r]);
            $f["intentos"] = $intentos[$f["smer_id"]] ?? 0;
            $f["ultimo_intento"] = $ultimo[$f["smer_id"]] ?? null;
        }
        unset($f);
        return $filas;
    }

    public function solicitud($smer_id){
        return $this->fila(self::SQL_SOLICITUD." WHERE s.smer_id = ? AND s.est = 1", array((int)$smer_id));
    }

    /* Equipo reservado para la actividad (en su evento), con su préstamo si ya se entregó */
    public function equipo_de(array $s){
        if (empty($s["eve_id"])){ return array(); }
        $r = $this->todos("
            SELECT r.evr_id, r.art_id, r.evr_cantidad AS cantidad, r.evr_estado, r.pres_id, a.art_nom, a.art_unidad,
                   p.fech_salida, p.fech_devuelto, p.pres_estado_vuelta
            FROM td_evento_recurso r
            INNER JOIN tm_articulo a ON a.art_id = r.art_id
            LEFT JOIN td_prestamo p ON p.pres_id = r.pres_id
            WHERE r.eve_id = ? AND r.evr_estado <> 'cancelado' ORDER BY r.evr_id", array((int)$s["eve_id"]));
        foreach ($r as &$x){ $x["grupo"] = self::grupo_de($x["art_nom"]); }
        unset($x);
        return $r;
    }

    /* Choques: el mismo equipo reservado o prestado en OTROS eventos en fechas que se cruzan.
       Por renglón: lo pedido, lo comprometido en otros eventos y cuánto hay en total en la bodega
       (en existencia + prestado). Solo devuelve los renglones que se cruzan con algo. */
    public function choques(array $s){
        if (empty($s["eve_id"])){ return array(); }
        return $this->todos("
            SELECT r.evr_id, r.art_id, a.art_nom, r.evr_cantidad,
                   SUM(o.evr_cantidad) AS otros,
                   GROUP_CONCAT(DISTINCT e.eve_nombre ORDER BY e.eve_nombre SEPARATOR ', ') AS eventos,
                   (SELECT COALESCE(SUM(x.exi_cantidad), 0) FROM td_existencia x WHERE x.art_id = r.art_id AND x.bod_id = r.bod_id)
                 + (SELECT COALESCE(SUM(p.pres_cantidad), 0) FROM td_prestamo p WHERE p.art_id = r.art_id AND p.bod_id = r.bod_id AND p.fech_devuelto IS NULL) AS total
            FROM td_evento_recurso r
            INNER JOIN td_evento_recurso o ON o.art_id = r.art_id AND o.eve_id <> r.eve_id
                   AND o.evr_estado IN ('reservado', 'entregado')
                   AND o.fech_salida < r.fech_devolver AND o.fech_devolver > r.fech_salida
            INNER JOIN tm_evento e ON e.eve_id = o.eve_id AND e.est = 1
            INNER JOIN tm_articulo a ON a.art_id = r.art_id
            WHERE r.eve_id = ? AND r.evr_estado = 'reservado'
            GROUP BY r.evr_id, r.art_id, r.bod_id, a.art_nom, r.evr_cantidad
            ORDER BY r.evr_id", array((int)$s["eve_id"]));
    }

    /* Personal que va (smpe_apoyo: presencia o promotor), con su código de usuario */
    public function personas_de($smer_id){
        return $this->todos("
            SELECT u.usu_id, u.usu_usuario, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS nombre, sp.smpe_apoyo
            FROM td_solicitud_mercadeo_persona sp INNER JOIN tm_usuario u ON u.usu_id = sp.usu_id
            WHERE sp.smer_id = ? AND sp.est = 1 ORDER BY u.usu_usuario", array((int)$smer_id));
    }

    /* Solicitantes o teléfonos de respaldo */
    public function respaldos_de($smer_id){
        return $this->todos("SELECT smco_nombre, smco_telefono FROM td_solicitud_mercadeo_contacto
                             WHERE smer_id = ? AND est = 1 ORDER BY smco_id", array((int)$smer_id));
    }

    /* Historial: cambios de estado, vistos buenos y notas, del más antiguo al más reciente */
    public function seguimiento($smer_id){
        return $this->todos("
            SELECT g.smseg_id, g.smseg_tipo, g.smseg_estado, g.smseg_texto, g.fech_crea, g.usu_id,
                   TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS persona
            FROM td_solicitud_mercadeo_seguimiento g INNER JOIN tm_usuario u ON u.usu_id = g.usu_id
            WHERE g.smer_id = ? ORDER BY g.smseg_id", array((int)$smer_id));
    }

    /* ¿Ya hay otra solicitud abierta de la misma institución para esa fecha? Devuelve su id o null */
    public function duplicada($solicitante, $fech_evento){
        $f = $this->fila("SELECT smer_id FROM tm_solicitud_mercadeo
                          WHERE est = 1 AND smer_tipo = 'actividad' AND smer_solicitante = ? AND fech_evento = ?
                            AND smer_estado IN (".self::marcas(self::ABIERTAS).") ORDER BY smer_id LIMIT 1",
                         array_merge(array($solicitante, $fech_evento), self::ABIERTAS));
        return $f ? (int)$f["smer_id"] : null;
    }

    /* Fechas del evento y de las reservas a partir de las de la solicitud ("AAAA-MM-DD HH:MM:SS") */
    private static function fechas_evento(array $d){
        $hora = function ($h, $porDefecto){ return ($h ?: $porDefecto).(strlen((string)($h ?: $porDefecto)) === 5 ? ":00" : ""); };
        return array(
            "inicio"  => $d["fech_evento"]." ".$hora($d["hora_evento"], "08:00"),
            "fin"     => $d["fech_evento"]." 23:59:59",
            "salida"  => ($d["fech_requerida"] ?: $d["fech_evento"])." ".$hora($d["hora_entrega"], "08:00"),
            "vuelve"  => ($d["fech_devolver"] ?: $d["fech_evento"])." 23:59:59",
        );
    }

    /* Alta, todo o nada. Una actividad crea su evento (tm_evento) y reserva el equipo en td_evento_recurso.
       $d["usu_id"]: quien hizo la solicitud; $d["usu_registra"]: quien la subió (queda en el historial).
       $renglones: [art_id => cantidad]; $personas: [usu_id => 'presencia' | 'promotor']; $bod_id: bodega de Mercadeo (si hay equipo) */
    public function crear(array $d, array $renglones, array $personas, $bod_id = null){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $eve_id = null;
            if ($d["tipo"] === "actividad"){
                $f = self::fechas_evento(array("fech_evento" => $d["evento"], "hora_evento" => $d["hora_evento"],
                                               "fech_requerida" => $d["requerida"], "hora_entrega" => $d["hora_entrega"], "fech_devolver" => $d["devolver"]));
                $pdo->prepare("INSERT INTO tm_evento (eve_nombre, eve_tipo, eve_descrip, area_id, sede_id, eve_lugar, fech_inicio, fech_fin, eve_estado, usu_crea)
                               SELECT ?, 'solicitud externa', ?, (SELECT area_id FROM tm_area WHERE area_nom = ? LIMIT 1), ?, ?, ?, ?, 'planificado', ?")
                    ->execute(array(mb_substr($d["titulo"]." · ".$d["solicitante"], 0, 150), $d["descrip"], AREA_MERCADEO,
                                    $d["sede_id"], $d["lugar"], $f["inicio"], $f["fin"], (int)$d["usu_registra"]));
                $eve_id = (int)$pdo->lastInsertId();
                $res = $pdo->prepare("INSERT INTO td_evento_recurso (eve_id, bod_id, art_id, evr_cantidad, fech_salida, fech_devolver, usu_crea)
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($renglones as $art_id => $cantidad){
                    $res->execute(array($eve_id, (int)$bod_id, (int)$art_id, (int)$cantidad, $f["salida"], $f["vuelve"], (int)$d["usu_registra"]));
                }
            }
            $pdo->prepare("INSERT INTO tm_solicitud_mercadeo
                    (smer_tipo, eve_id, usu_id, sede_id, smer_solicitante, smer_contacto, smer_telefono, smer_titulo, smer_apoyos,
                     smer_descrip, smer_lugar, fech_requerida, hora_entrega, fech_evento, hora_evento, fech_devolver,
                     smer_observacion, arch_id, smer_monto)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute(array($d["tipo"], $eve_id, (int)$d["usu_id"], $d["sede_id"], $d["solicitante"], $d["contacto"], $d["telefono"],
                                $d["titulo"], $d["apoyos"], $d["descrip"], $d["lugar"], $d["requerida"], $d["hora_entrega"],
                                $d["evento"], $d["hora_evento"], $d["devolver"], $d["observacion"], $d["arch_id"], $d["monto"]));
            $id = (int)$pdo->lastInsertId();
            $per = $pdo->prepare("INSERT INTO td_solicitud_mercadeo_persona (smer_id, usu_id, smpe_apoyo) VALUES (?, ?, ?)");
            foreach ($personas as $usu => $apoyo){ $per->execute(array($id, (int)$usu, $apoyo)); }
            $con = $pdo->prepare("INSERT INTO td_solicitud_mercadeo_contacto (smer_id, smco_nombre, smco_telefono) VALUES (?, ?, ?)");
            foreach ($d["respaldos"] ?? array() as $r){ $con->execute(array($id, $r["nombre"], $r["telefono"])); }
            $pdo->prepare("INSERT INTO td_solicitud_mercadeo_seguimiento (smer_id, usu_id, smseg_tipo, smseg_estado, smseg_texto)
                           VALUES (?, ?, 'estado', 'pendiente', 'Solicitud registrada')")->execute(array($id, (int)$d["usu_registra"]));
            $pdo->commit();
            return $id;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    /* Edición antes de confirmarse, todo o nada. Los vistos buenos se borran: se dieron sobre otros datos.
       La cuenta de la aplicación no puede borrar filas: lo que ya no va queda con est = 0 (o la reserva, cancelada).
       Devuelve false si la solicitud ya no se puede editar. */
    public function editar(array $s, array $d, array $renglones, array $personas, $bod_id, $usu_id, $texto){
        $id = (int)$s["smer_id"];
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $n = $this->ejecutar("
                UPDATE tm_solicitud_mercadeo SET sede_id = ?, smer_solicitante = ?, smer_contacto = ?, smer_telefono = ?, smer_titulo = ?,
                       smer_apoyos = ?, smer_descrip = ?, smer_lugar = ?, fech_requerida = ?, hora_entrega = ?, fech_evento = ?, hora_evento = ?,
                       fech_devolver = ?, smer_observacion = ?, arch_id = ?, smer_monto = ?, smer_estado = 'pendiente',
                       vb_agencia_usu = NULL, vb_agencia_fech = NULL, vb_gerencia_usu = NULL, vb_gerencia_fech = NULL,
                       vb_mercadeo_usu = NULL, vb_mercadeo_fech = NULL, fech_modi = NOW()
                WHERE smer_id = ? AND est = 1 AND smer_estado IN (".self::marcas(self::EDITABLES).")",
                array_merge(array($d["sede_id"], $d["solicitante"], $d["contacto"], $d["telefono"], $d["titulo"], $d["apoyos"], $d["descrip"],
                      $d["lugar"], $d["requerida"], $d["hora_entrega"], $d["evento"], $d["hora_evento"], $d["devolver"], $d["observacion"],
                      $d["arch_id"], $d["monto"], $id), self::EDITABLES));
            if ($n === 0){ $pdo->rollBack(); return false; }
            if (!empty($s["eve_id"])){
                $eve_id = (int)$s["eve_id"];
                $this->ejecutar("UPDATE tm_evento SET eve_nombre = ?, eve_descrip = ?, sede_id = ? WHERE eve_id = ?",
                    array(mb_substr($d["titulo"]." · ".$d["solicitante"], 0, 150), $d["descrip"], $d["sede_id"], $eve_id));
                $this->ejecutar("UPDATE td_evento_recurso SET evr_estado = 'cancelado' WHERE eve_id = ? AND evr_estado = 'reservado'", array($eve_id));
                $f = self::fechas_evento(array("fech_evento" => $d["evento"], "hora_evento" => $d["hora_evento"],
                                               "fech_requerida" => $d["requerida"], "hora_entrega" => $d["hora_entrega"], "fech_devolver" => $d["devolver"]));
                foreach ($renglones as $art_id => $cantidad){
                    $this->ejecutar("INSERT INTO td_evento_recurso (eve_id, bod_id, art_id, evr_cantidad, fech_salida, fech_devolver, usu_crea)
                                     VALUES (?, ?, ?, ?, ?, ?, ?)",
                        array($eve_id, (int)$bod_id, (int)$art_id, (int)$cantidad, $f["salida"], $f["vuelve"], (int)$usu_id));
                }
            }
            $this->ejecutar("UPDATE td_solicitud_mercadeo_persona SET est = 0 WHERE smer_id = ?", array($id));
            foreach ($personas as $usu => $apoyo){
                $this->ejecutar("INSERT INTO td_solicitud_mercadeo_persona (smer_id, usu_id, smpe_apoyo, est) VALUES (?, ?, ?, 1)
                                 ON DUPLICATE KEY UPDATE smpe_apoyo = VALUES(smpe_apoyo), est = 1", array($id, (int)$usu, $apoyo));
            }
            $this->ejecutar("UPDATE td_solicitud_mercadeo_contacto SET est = 0 WHERE smer_id = ?", array($id));
            foreach ($d["respaldos"] as $r){
                $this->ejecutar("INSERT INTO td_solicitud_mercadeo_contacto (smer_id, smco_nombre, smco_telefono) VALUES (?, ?, ?)",
                                array($id, $r["nombre"], $r["telefono"]));
            }
            $this->anotar($id, $usu_id, "edicion", "pendiente", $texto);
            $this->sincronizar_evento($id);
            $pdo->commit();
            return true;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    private function anotar($smer_id, $usu_id, $tipo, $estado, $texto){
        $this->ejecutar("INSERT INTO td_solicitud_mercadeo_seguimiento (smer_id, usu_id, smseg_tipo, smseg_estado, smseg_texto)
                         VALUES (?, ?, ?, ?, ?)", array((int)$smer_id, (int)$usu_id, $tipo, $estado,
                         $texto === null ? null : mb_substr((string)$texto, 0, 1000)));
    }

    /* Lleva al evento lo que cambió en la solicitud: estado, fechas y lugar; las reservas aún no
       entregadas siguen las fechas nuevas, y se cancelan si la solicitud se rechaza o cancela. */
    private function sincronizar_evento($smer_id){
        $s = $this->fila("SELECT eve_id, smer_estado, smer_lugar, fech_requerida, TIME_FORMAT(hora_entrega, '%H:%i') AS hora_entrega,
                                 fech_evento, TIME_FORMAT(hora_evento, '%H:%i') AS hora_evento, fech_devolver
                          FROM tm_solicitud_mercadeo WHERE smer_id = ?", array((int)$smer_id));
        if (!$s || empty($s["eve_id"]) || !isset(self::ESTADO_EVENTO[$s["smer_estado"]])){ return; }
        $f = self::fechas_evento($s);
        $this->ejecutar("UPDATE tm_evento SET eve_estado = ?, fech_inicio = ?, fech_fin = ?, eve_lugar = ?, fech_modi = NOW() WHERE eve_id = ?",
                        array(self::ESTADO_EVENTO[$s["smer_estado"]], $f["inicio"], $f["fin"], $s["smer_lugar"], (int)$s["eve_id"]));
        if (in_array($s["smer_estado"], array("rechazada", "cancelada"), true)){
            $this->ejecutar("UPDATE td_evento_recurso SET evr_estado = 'cancelado' WHERE eve_id = ? AND evr_estado = 'reservado'", array((int)$s["eve_id"]));
        } else {
            $this->ejecutar("UPDATE td_evento_recurso SET fech_salida = ?, fech_devolver = ? WHERE eve_id = ? AND evr_estado = 'reservado'",
                            array($f["salida"], $f["vuelve"], (int)$s["eve_id"]));
        }
    }

    /* Cambia el estado solo si sigue en uno de $desde (dos clics o dos personas a la vez no lo repiten)
       y lo anota en el historial. $campos: columnas extra permitidas (fechas al reprogramar, quién atiende).
       Devuelve true si cambió. */
    public function cambiar_estado($smer_id, array $desde, $hacia, $usu_id, $obs = null, array $campos = array()){
        $permitidas = array("usu_atiende", "fech_requerida", "hora_entrega", "fech_evento", "hora_evento", "fech_devolver");
        /* La columna admite 1000 caracteres; al reprogramar, el motivo lleva delante las fechas */
        $obs = $obs === null ? null : mb_substr((string)$obs, 0, 1000);
        $set = "smer_estado = ?, smer_estado_obs = ?, fech_modi = NOW()";
        $p = array($hacia, $obs);
        foreach ($campos as $col => $valor){
            if (!in_array($col, $permitidas, true)){ continue; }
            $set .= ", ".$col." = ?";
            $p[] = $valor;
        }
        $p[] = (int)$smer_id;
        $n = $this->ejecutar("UPDATE tm_solicitud_mercadeo SET ".$set." WHERE smer_id = ? AND est = 1
                              AND smer_estado IN (".self::marcas($desde).")", array_merge($p, array_values($desde)));
        if ($n > 0){
            $this->anotar($smer_id, $usu_id, "estado", $hacia, $obs);
            $this->sincronizar_evento($smer_id);
        }
        return $n > 0;
    }

    /* Visto bueno de "mercadeo" o "gerencia". Con todos los que le tocan (requeridos), la actividad queda
       confirmada (o sigue reprogramada); con el primero pasa de pendiente a revisión.
       Devuelve el estado nuevo, o null si ya lo había dado, no le toca o ya no se puede. */
    public function visto($smer_id, $quien, $usu_id, $nota = null){
        $s = $this->solicitud($smer_id);
        if ($s === null || !in_array($quien, self::requeridos($s["smer_apoyos"]), true)){ return null; }
        $n = $this->ejecutar("
            UPDATE tm_solicitud_mercadeo SET vb_".$quien."_usu = ?, vb_".$quien."_fech = NOW(), fech_modi = NOW()
            WHERE smer_id = ? AND est = 1 AND smer_tipo = 'actividad' AND vb_".$quien."_usu IS NULL
              AND smer_estado IN ('pendiente', 'revision', 'reprogramada')", array((int)$usu_id, (int)$smer_id));
        if ($n === 0){ return null; }
        /* Se lee de nuevo: si otro aprobó al mismo tiempo, el último en leer ve los dos y la confirma */
        $s = $this->solicitud($smer_id);
        if (self::con_vistos($s)){
            $this->ejecutar("UPDATE tm_solicitud_mercadeo SET smer_estado = 'confirmada' WHERE smer_id = ? AND smer_estado IN ('pendiente', 'revision')", array((int)$smer_id));
        } else {
            $this->ejecutar("UPDATE tm_solicitud_mercadeo SET smer_estado = 'revision' WHERE smer_id = ? AND smer_estado = 'pendiente'", array((int)$smer_id));
        }
        $estado = $this->fila("SELECT smer_estado FROM tm_solicitud_mercadeo WHERE smer_id = ?", array((int)$smer_id))["smer_estado"];
        $this->anotar($smer_id, $usu_id, "visto", $estado, "Visto bueno de ".self::VISTOS[$quien].($nota ? ": ".$nota : ""));
        if ($estado === "confirmada"){ $this->sincronizar_evento($smer_id); }
        return $estado;
    }

    /* Nota de seguimiento (de la agencia, Mercadeo o quien confirma) */
    public function nota($smer_id, $usu_id, $texto){
        $this->anotar($smer_id, $usu_id, "nota", null, $texto);
        $this->ejecutar("UPDATE tm_solicitud_mercadeo SET fech_modi = NOW() WHERE smer_id = ?", array((int)$smer_id));
    }

    /* Respuesta que hay que informarle por teléfono al solicitante: "aceptada", "rechazada" o null si aún no hay */
    public static function resultado(array $s){
        if ($s["smer_tipo"] !== "actividad"){ return null; }
        if ($s["smer_estado"] === "rechazada"){ return "rechazada"; }
        return in_array($s["smer_estado"], array("confirmada", "reprogramada", "entregada", "completada"), true) && self::con_vistos($s) ? "aceptada" : null;
    }

    /* Se le llamó al solicitante y no contestó: queda el intento (la solicitud sigue "por llamar"). Devuelve el número de intento. */
    public function llamada_sin_respuesta($smer_id, $usu_id){
        $n = 1 + (int)$this->fila("SELECT COUNT(*) AS n FROM td_solicitud_mercadeo_seguimiento WHERE smer_id = ? AND smseg_tipo = 'llamada' AND smseg_estado = 'no_contesto'",
                                  array((int)$smer_id))["n"];
        $this->anotar($smer_id, $usu_id, "llamada", "no_contesto", "Se llamó al solicitante y no contestó (intento ".$n." de ".self::MAX_INTENTOS.")"
                       .($n >= self::MAX_INTENTOS ? ". Falta llamar al contacto de respaldo." : "."));
        return $n;
    }

    /* El solicitante contestó la llamada y se le informó el resultado. Una vez por resultado: devuelve false si ya estaba. */
    public function llamada_contestada($smer_id, $usu_id, $resultado){
        return $this->ejecutar("INSERT INTO td_solicitud_mercadeo_seguimiento (smer_id, usu_id, smseg_tipo, smseg_estado, smseg_texto)
            SELECT s.smer_id, ?, 'llamada', ?, ? FROM tm_solicitud_mercadeo s
            WHERE s.smer_id = ? AND s.est = 1 AND s.smer_tipo = 'actividad'
              AND NOT EXISTS (SELECT 1 FROM td_solicitud_mercadeo_seguimiento g WHERE g.smer_id = s.smer_id AND g.smseg_tipo = 'llamada' AND g.smseg_estado = ?)",
            array((int)$usu_id, $resultado, "El solicitante contestó la llamada: se le informó que su solicitud ".($resultado === "aceptada" ? "fue aceptada." : "no fue aceptada."),
                  (int)$smer_id, $resultado)) > 0;
    }

    /* Vistos buenos que necesita según lo que piden ("prestacion,donacion" -> mercadeo y gerencia) */
    public static function requeridos($apoyos){
        $lista = array_filter(explode(",", (string)$apoyos));
        return array_keys(array_filter(self::APROBACION, function ($suyos) use ($lista){ return (bool)array_intersect($suyos, $lista); }));
    }

    /* ¿Tiene todos los vistos buenos que le tocan? */
    public static function con_vistos(array $s){
        $req = self::requeridos($s["smer_apoyos"]);
        if (!$req){ return false; }
        foreach ($req as $q){ if (empty($s["vb_".$q."_usu"])){ return false; } }
        return true;
    }

    /* Al entregar: cada reserva queda "entregado" con su préstamo. $pares: [evr_id => pres_id] */
    public function anotar_prestamos(array $pares){
        $s = $this->Conexion()->prepare("UPDATE td_evento_recurso SET pres_id = ?, evr_estado = 'entregado' WHERE evr_id = ?");
        foreach ($pares as $evr_id => $pres_id){ $s->execute(array((int)$pres_id, (int)$evr_id)); }
    }

    /* Préstamos de la solicitud que aún no vuelven */
    public function prestamos_abiertos($smer_id){
        return $this->todos("
            SELECT p.* FROM tm_solicitud_mercadeo s
            INNER JOIN td_evento_recurso r ON r.eve_id = s.eve_id
            INNER JOIN td_prestamo p ON p.pres_id = r.pres_id
            WHERE s.smer_id = ? AND p.fech_devuelto IS NULL", array((int)$smer_id));
    }

    /* Las reservas cuyo préstamo ya volvió quedan "devuelto" */
    public function marcar_devueltos($smer_id){
        $this->ejecutar("
            UPDATE td_evento_recurso r
            INNER JOIN tm_solicitud_mercadeo s ON s.eve_id = r.eve_id
            INNER JOIN td_prestamo p ON p.pres_id = r.pres_id
            SET r.evr_estado = 'devuelto'
            WHERE s.smer_id = ? AND r.evr_estado = 'entregado' AND p.fech_devuelto IS NOT NULL", array((int)$smer_id));
    }

    /* Solicitud entregada a la que pertenece un préstamo (o null) */
    public function solicitud_de_prestamo($pres_id){
        $f = $this->fila("SELECT s.smer_id FROM td_evento_recurso r
                          INNER JOIN tm_solicitud_mercadeo s ON s.eve_id = r.eve_id
                          WHERE r.pres_id = ? AND s.est = 1 AND s.smer_estado = 'entregada' LIMIT 1", array((int)$pres_id));
        return $f ? (int)$f["smer_id"] : null;
    }

    /* Solicitud a la que pertenece un archivo (o null) */
    public function solicitud_de_archivo($arch_id){
        $f = $this->fila("SELECT smer_id FROM tm_solicitud_mercadeo WHERE arch_id = ? AND est = 1 LIMIT 1", array((int)$arch_id));
        return $f ? (int)$f["smer_id"] : null;
    }
}
