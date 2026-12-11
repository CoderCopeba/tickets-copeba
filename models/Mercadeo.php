<?php
/* Área de Mercadeo: equipo para eventos (bocinas, carrileras, toldos) y solicitudes.
   El equipo vive en Bodega: una bodega de Mercadeo en la sede central y una categoría
   prestable por tipo. El inventario, los préstamos y las devoluciones son los de Bodega
   (models/Bodega.php); aquí solo se filtra por tipo y se manejan las solicitudes.
   Solicitudes:
     - actividad: la pide una institución, persona o grupo de fuera; la registra la agencia
       con la carta en PDF. Necesita tres vistos buenos: Jefe de Agencia, Gerencia y Mercadeo.
     - trabajo: pedido interno a Mercadeo (diseño, publicidad).
   Migración: instalar/migraciones/2026-12-11_mercadeo.sql */
require_once(__DIR__."/Bodega.php");

class Mercadeo extends Conectar {

    /* Tipo de equipo (carpeta de la pantalla en minúsculas) => categoría de artículos */
    const TIPOS = array("bocinas" => "Bocinas", "carrileras" => "Carrileras", "toldos" => "Toldos");

    const TIPOS_SOLICITUD = array("actividad", "trabajo");
    /* Apoyos que puede pedir una actividad */
    const APOYOS = array("prestacion" => "Prestación de equipo", "patrocinio" => "Patrocinio", "donacion" => "Donación",
                         "promotor" => "Promotor", "presencia" => "Presencia");
    /* Vistos buenos que necesita una actividad => columna */
    const VISTOS = array("agencia" => "Jefe de Agencia", "gerencia" => "Gerencia", "mercadeo" => "Mercadeo");
    /* Estados en los que una solicitud sigue abierta */
    const ABIERTAS = array("pendiente", "revision", "confirmada", "reprogramada", "entregada", "proceso");
    /* Antes de entregar: se puede dar visto bueno, reprogramar, rechazar o cancelar */
    const ANTES_DE_ENTREGAR = array("pendiente", "revision", "confirmada", "reprogramada");
    const AREA_JEFATURA = "Jefatura de Agencia";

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

    /* Categorías de los tres tipos: catart_nom => catart_id */
    public function categorias(){
        $nombres = array_values(self::TIPOS);
        $r = array();
        foreach ($this->todos("SELECT catart_id, catart_nom FROM tm_categoria_articulo
                               WHERE est = 1 AND catart_nom IN (".self::marcas($nombres).")", $nombres) as $c){
            $r[$c["catart_nom"]] = (int)$c["catart_id"];
        }
        return $r;
    }

    /* Artículos de los tres tipos con lo disponible en la bodega de Mercadeo (para pedir y para elegir) */
    public function articulos($bod_id){
        $nombres = array_values(self::TIPOS);
        return $this->todos("
            SELECT a.art_id, a.art_nom, a.art_unidad, c.catart_id, c.catart_nom, COALESCE(x.exi_cantidad, 0) AS disponible
            FROM tm_articulo a
            INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
            LEFT JOIN td_existencia x ON x.art_id = a.art_id AND x.bod_id = ?
            WHERE a.est = 1 AND c.est = 1 AND c.catart_nom IN (".self::marcas($nombres).")
            ORDER BY c.catart_nom, a.art_nom", array_merge(array((int)$bod_id), $nombres));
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

    /* Jefe de Agencia de una sede: Responsable/Suplente de Jefatura de Agencia en esa sede (salvo que se les quite)
       y cualquiera de esa sede con el permiso "mercadeo_agencia" (p. ej. quien cubre al jefe) */
    public function jefes_sede($sede_id){
        return self::ids($this->todos("
            SELECT DISTINCT au.usu_id FROM td_area_usuario au
            INNER JOIN tm_area a ON a.area_id = au.area_id
            INNER JOIN tm_usuario u ON u.usu_id = au.usu_id AND u.est = 1
            LEFT JOIN td_permiso_usuario pu ON pu.usu_id = au.usu_id AND pu.perm_clave = 'mercadeo_agencia'
            WHERE au.sede_id = ? AND au.est = 1
              AND ((a.area_nom = ? AND au.fun_id IN (1, 2) AND (pu.perm_valor IS NULL OR pu.perm_valor = 1)) OR pu.perm_valor = 1)",
            array((int)$sede_id, self::AREA_JEFATURA)));
    }

    /* Sedes de una persona: la de su cuenta y las de sus áreas */
    public function sedes_de($usu_id){
        return array_values(array_unique(array_map("intval", array_column($this->todos("
            SELECT sede_id FROM tm_usuario WHERE usu_id = ? AND sede_id IS NOT NULL
            UNION SELECT sede_id FROM td_area_usuario WHERE usu_id = ? AND est = 1 AND sede_id IS NOT NULL",
            array((int)$usu_id, (int)$usu_id)), "sede_id"))));
    }

    /* Agencias para elegir */
    public function sedes(){
        return $this->todos("SELECT sede_id, sede_nom, sede_codigo FROM tm_sede WHERE est = 1
                             ORDER BY sede_codigo IS NULL, sede_codigo, sede_id");
    }

    /* ---------- Solicitudes ---------- */

    const SQL_SOLICITUD = "
        SELECT s.smer_id, s.smer_tipo, s.usu_id, s.sede_id, s.smer_solicitante, s.smer_contacto, s.smer_telefono,
               s.smer_titulo, s.smer_apoyos, s.smer_descrip, s.smer_lugar,
               s.fech_requerida, TIME_FORMAT(s.hora_entrega, '%H:%i') AS hora_entrega,
               s.fech_evento, TIME_FORMAT(s.hora_evento, '%H:%i') AS hora_evento, s.fech_devolver,
               s.smer_observacion, s.arch_id, s.smer_estado, s.smer_estado_obs,
               s.vb_agencia_usu, s.vb_agencia_fech, s.vb_gerencia_usu, s.vb_gerencia_fech, s.vb_mercadeo_usu, s.vb_mercadeo_fech,
               s.usu_atiende, s.fech_crea, s.fech_modi,
               TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS registro, se.sede_nom,
               TRIM(CONCAT(COALESCE(t.usu_nom, ''), ' ', COALESCE(t.usu_ape, ''))) AS atiende,
               TRIM(CONCAT(COALESCE(va.usu_nom, ''), ' ', COALESCE(va.usu_ape, ''))) AS vb_agencia,
               TRIM(CONCAT(COALESCE(vg.usu_nom, ''), ' ', COALESCE(vg.usu_ape, ''))) AS vb_gerencia,
               TRIM(CONCAT(COALESCE(vm.usu_nom, ''), ' ', COALESCE(vm.usu_ape, ''))) AS vb_mercadeo,
               ar.arch_nombre,
               (s.smer_estado = 'entregada' AND s.fech_devolver IS NOT NULL AND s.fech_devolver < CURDATE()) AS atrasada,
               (SELECT GROUP_CONCAT(CONCAT(e.smeq_cantidad, ' × ', a.art_nom) ORDER BY e.smeq_id SEPARATOR ', ')
                  FROM td_solicitud_mercadeo_equipo e INNER JOIN tm_articulo a ON a.art_id = e.art_id
                 WHERE e.smer_id = s.smer_id) AS equipo,
               (SELECT GROUP_CONCAT(p.usu_usuario ORDER BY p.usu_usuario SEPARATOR ', ')
                  FROM td_solicitud_mercadeo_persona sp INNER JOIN tm_usuario p ON p.usu_id = sp.usu_id
                 WHERE sp.smer_id = s.smer_id) AS personas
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
        return $this->todos($sql." ORDER BY s.smer_id DESC LIMIT 1000", $p);
    }

    public function solicitud($smer_id){
        return $this->fila(self::SQL_SOLICITUD." WHERE s.smer_id = ? AND s.est = 1", array((int)$smer_id));
    }

    /* Equipo pedido, con su préstamo si ya se entregó */
    public function equipo_de($smer_id){
        return $this->todos("
            SELECT e.smeq_id, e.art_id, e.smeq_cantidad, e.pres_id, a.art_nom, a.art_unidad, c.catart_nom,
                   p.fech_salida, p.fech_devuelto, p.pres_estado_vuelta
            FROM td_solicitud_mercadeo_equipo e
            INNER JOIN tm_articulo a ON a.art_id = e.art_id
            INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
            LEFT JOIN td_prestamo p ON p.pres_id = e.pres_id
            WHERE e.smer_id = ? ORDER BY e.smeq_id", array((int)$smer_id));
    }

    /* Personal que va (presencia), con su código de usuario */
    public function personas_de($smer_id){
        return $this->todos("
            SELECT u.usu_id, u.usu_usuario, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS nombre
            FROM td_solicitud_mercadeo_persona sp INNER JOIN tm_usuario u ON u.usu_id = sp.usu_id
            WHERE sp.smer_id = ? ORDER BY u.usu_usuario", array((int)$smer_id));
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

    /* Alta con su equipo, su personal y la primera línea del historial, todo o nada.
       $renglones: [art_id => cantidad]; $personas: [usu_id] */
    public function crear(array $d, array $renglones, array $personas){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO tm_solicitud_mercadeo
                    (smer_tipo, usu_id, sede_id, smer_solicitante, smer_contacto, smer_telefono, smer_titulo, smer_apoyos,
                     smer_descrip, smer_lugar, fech_requerida, hora_entrega, fech_evento, hora_evento, fech_devolver,
                     smer_observacion, arch_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute(array($d["tipo"], (int)$d["usu_id"], $d["sede_id"], $d["solicitante"], $d["contacto"], $d["telefono"],
                                $d["titulo"], $d["apoyos"], $d["descrip"], $d["lugar"], $d["requerida"], $d["hora_entrega"],
                                $d["evento"], $d["hora_evento"], $d["devolver"], $d["observacion"], $d["arch_id"]));
            $id = (int)$pdo->lastInsertId();
            $alta = $pdo->prepare("INSERT INTO td_solicitud_mercadeo_equipo (smer_id, art_id, smeq_cantidad) VALUES (?, ?, ?)");
            foreach ($renglones as $art_id => $cantidad){ $alta->execute(array($id, (int)$art_id, (int)$cantidad)); }
            $per = $pdo->prepare("INSERT INTO td_solicitud_mercadeo_persona (smer_id, usu_id) VALUES (?, ?)");
            foreach ($personas as $usu){ $per->execute(array($id, (int)$usu)); }
            $pdo->prepare("INSERT INTO td_solicitud_mercadeo_seguimiento (smer_id, usu_id, smseg_tipo, smseg_estado, smseg_texto)
                           VALUES (?, ?, 'estado', 'pendiente', 'Solicitud registrada')")->execute(array($id, (int)$d["usu_id"]));
            $pdo->commit();
            return $id;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    private function anotar($smer_id, $usu_id, $tipo, $estado, $texto){
        $this->ejecutar("INSERT INTO td_solicitud_mercadeo_seguimiento (smer_id, usu_id, smseg_tipo, smseg_estado, smseg_texto)
                         VALUES (?, ?, ?, ?, ?)", array((int)$smer_id, (int)$usu_id, $tipo, $estado,
                         $texto === null ? null : mb_substr((string)$texto, 0, 1000)));
    }

    /* Cambia el estado solo si sigue en uno de $desde (dos clics o dos personas a la vez no lo repiten)
       y lo anota en el historial. $campos: columnas extra permitidas (fechas al reprogramar, quién atiende).
       Devuelve true si cambió. */
    public function cambiar_estado($smer_id, array $desde, $hacia, $usu_id, $obs = null, array $campos = array()){
        $permitidas = array("usu_atiende", "fech_requerida", "hora_entrega", "fech_evento", "hora_evento", "fech_devolver");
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
        if ($n > 0){ $this->anotar($smer_id, $usu_id, "estado", $hacia, $obs); }
        return $n > 0;
    }

    /* Visto bueno de "agencia", "gerencia" o "mercadeo". Con los tres, la actividad queda confirmada
       (o sigue reprogramada); con el primero pasa de pendiente a revisión.
       Devuelve el estado nuevo, o null si ya lo había dado o ya no se puede. */
    public function visto($smer_id, $quien, $usu_id, $nota = null){
        if (!isset(self::VISTOS[$quien])){ return null; }
        $otros = array_values(array_diff(array_keys(self::VISTOS), array($quien)));
        /* smer_estado va primero: se calcula con los valores de antes del cambio */
        $n = $this->ejecutar("
            UPDATE tm_solicitud_mercadeo SET
                smer_estado = CASE WHEN vb_".$otros[0]."_usu IS NOT NULL AND vb_".$otros[1]."_usu IS NOT NULL
                                   THEN IF(smer_estado = 'reprogramada', 'reprogramada', 'confirmada')
                                   WHEN smer_estado = 'pendiente' THEN 'revision' ELSE smer_estado END,
                vb_".$quien."_usu = ?, vb_".$quien."_fech = NOW(), fech_modi = NOW()
            WHERE smer_id = ? AND est = 1 AND smer_tipo = 'actividad' AND vb_".$quien."_usu IS NULL
              AND smer_estado IN ('pendiente', 'revision', 'reprogramada')", array((int)$usu_id, (int)$smer_id));
        if ($n === 0){ return null; }
        $s = $this->fila("SELECT smer_estado FROM tm_solicitud_mercadeo WHERE smer_id = ?", array((int)$smer_id));
        $texto = "Visto bueno de ".self::VISTOS[$quien].($nota ? ": ".$nota : "");
        $this->anotar($smer_id, $usu_id, "visto", $s["smer_estado"], $texto);
        return $s["smer_estado"];
    }

    /* Nota de seguimiento (de la agencia, Mercadeo o quien confirma) */
    public function nota($smer_id, $usu_id, $texto){
        $this->anotar($smer_id, $usu_id, "nota", null, $texto);
        $this->ejecutar("UPDATE tm_solicitud_mercadeo SET fech_modi = NOW() WHERE smer_id = ?", array((int)$smer_id));
    }

    /* ¿Tiene los tres vistos buenos? */
    public static function con_vistos(array $s){
        foreach (array_keys(self::VISTOS) as $q){ if (empty($s["vb_".$q."_usu"])){ return false; } }
        return true;
    }

    /* Anota el préstamo de cada renglón al entregar. $pares: [smeq_id => pres_id] */
    public function anotar_prestamos(array $pares){
        $s = $this->Conexion()->prepare("UPDATE td_solicitud_mercadeo_equipo SET pres_id = ? WHERE smeq_id = ?");
        foreach ($pares as $smeq_id => $pres_id){ $s->execute(array((int)$pres_id, (int)$smeq_id)); }
    }

    /* Préstamos de la solicitud que aún no vuelven */
    public function prestamos_abiertos($smer_id){
        return $this->todos("
            SELECT p.* FROM td_solicitud_mercadeo_equipo e INNER JOIN td_prestamo p ON p.pres_id = e.pres_id
            WHERE e.smer_id = ? AND p.fech_devuelto IS NULL", array((int)$smer_id));
    }

    /* Solicitud entregada a la que pertenece un préstamo (o null) */
    public function solicitud_de_prestamo($pres_id){
        $f = $this->fila("SELECT e.smer_id FROM td_solicitud_mercadeo_equipo e
                          INNER JOIN tm_solicitud_mercadeo s ON s.smer_id = e.smer_id
                          WHERE e.pres_id = ? AND s.est = 1 AND s.smer_estado = 'entregada' LIMIT 1", array((int)$pres_id));
        return $f ? (int)$f["smer_id"] : null;
    }

    /* Solicitud a la que pertenece un archivo (o null) */
    public function solicitud_de_archivo($arch_id){
        $f = $this->fila("SELECT smer_id FROM tm_solicitud_mercadeo WHERE arch_id = ? AND est = 1 LIMIT 1", array((int)$arch_id));
        return $f ? (int)$f["smer_id"] : null;
    }
}
