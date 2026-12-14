<?php
/* Solicitudes de compra.
   Flujo: revision (si alguna categoría tiene área técnica) -> por_aprobar -> gerencia
          (si el total llega al monto) -> aprobada -> comprada -> recibida -> liquidada.
   También: devuelta (vuelve a quien la pidió), rechazada, cancelada.
   "Regularizar" (ya se compró): va directo a aprobación y, aprobada, queda comprada.
   Quién aprueba:
     - Jefe(a) de Agencia de la sede: si la pide un área que existe por sede (agencias y el
       primer piso de la central) y ningún renglón pasa del tope por unidad ni el total del tope.
     - Lo demás: las personas del paso "compra_aprobar" (Gerente Administrativa y Financiera).
   Quién hace cada paso sale de los permisos (config/permisos.php); si no hay nadie asignado, el Administrador. */
require_once(__DIR__."/Bodega.php");

class Compra extends Conectar {

    const PASOS = array(
        "compra_aprobar"   => "Aprobar compras (Administración)",
        "compra_gerencia"  => "Aprobar compras grandes (Gerencia)",
        "compra_comprar"   => "Realizar la compra",
        "compra_liquidar"  => "Liquidar compras (Contabilidad)",
        "viatico_liquidar" => "Liquidar viáticos (Contabilidad)",
    );
    const AREA_JEFATURA = "Jefatura de Agencia";

    /* Encargados ya consultados en esta petición (la lista los pide para cada solicitud) */
    private static $memo = array();
    private function memo($clave, callable $leer){
        if (!array_key_exists($clave, self::$memo)){ self::$memo[$clave] = $leer(); }
        return self::$memo[$clave];
    }

    private function todos($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC);
    }
    private function fila($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql); $s->execute($p); $f = $s->fetch(PDO::FETCH_ASSOC); return $f === false ? null : $f;
    }
    private function ejecutar($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql); $s->execute($p); return $s->rowCount();
    }

    /* ---------- Lectura ---------- */

    const SQL_SOLICITUD = "
        SELECT s.*, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS solicitante, a.area_nom, a.area_por_sede,
               se.sede_nom, se.sede_tipo, b.bod_nom, p.prio_nom,
               (SELECT GROUP_CONCAT(DISTINCT c.area_revisa_id) FROM td_solicitud_renglon r
                  INNER JOIN tm_categoria_articulo c ON c.catart_id = r.catart_id
                 WHERE r.sol_id = s.sol_id AND r.est = 1 AND c.area_revisa_id IS NOT NULL) AS areas_revisan,
               (SELECT MAX(r.ren_precio_est) FROM td_solicitud_renglon r WHERE r.sol_id = s.sol_id AND r.est = 1) AS max_unidad,
               (SELECT GROUP_CONCAT(CONCAT(r.ren_cantidad, 'x ', r.ren_descrip) ORDER BY r.ren_id SEPARATOR ' · ')
                  FROM td_solicitud_renglon r WHERE r.sol_id = s.sol_id AND r.est = 1) AS resumen
        FROM tm_solicitud_compra s
        INNER JOIN tm_usuario u ON u.usu_id = s.usu_id
        LEFT JOIN tm_area a ON a.area_id = s.area_id
        LEFT JOIN tm_sede se ON se.sede_id = s.sede_id
        LEFT JOIN tm_bodega b ON b.bod_id = s.bod_id
        INNER JOIN tm_prioridad p ON p.prio_id = s.prio_id";

    public function solicitudes(){
        return $this->todos(self::SQL_SOLICITUD." ORDER BY s.sol_id DESC LIMIT 1000");
    }

    public function solicitud($sol_id){
        return $this->fila(self::SQL_SOLICITUD." WHERE s.sol_id = ?", array((int)$sol_id));
    }

    public function renglones($sol_id){
        return $this->todos("SELECT r.*, c.catart_nom, c.area_revisa_id FROM td_solicitud_renglon r
                             INNER JOIN tm_categoria_articulo c ON c.catart_id = r.catart_id
                             WHERE r.sol_id = ? AND r.est = 1 ORDER BY r.ren_id", array((int)$sol_id));
    }

    public function cotizaciones($sol_id){
        return $this->todos("SELECT c.*, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS registro
                             FROM td_cotizacion c INNER JOIN tm_usuario u ON u.usu_id = c.usu_crea
                             WHERE c.sol_id = ? AND c.est = 1 ORDER BY c.cot_monto", array((int)$sol_id));
    }

    public function pasos($sol_id){
        return $this->todos("SELECT p.*, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS persona
                             FROM td_solicitud_paso p INNER JOIN tm_usuario u ON u.usu_id = p.usu_id
                             WHERE p.sol_id = ? ORDER BY p.paso_id", array((int)$sol_id));
    }

    /* Facturas y comprobantes de la solicitud */
    public function archivos($sol_id){
        return $this->todos("SELECT sa.sa_id, sa.sa_tipo, a.arch_id, a.arch_nombre, a.arch_mime, a.arch_tamano, a.fech_crea
                             FROM td_solicitud_archivo sa INNER JOIN tm_archivo a ON a.arch_id = sa.arch_id AND a.est = 1
                             WHERE sa.sol_id = ? AND sa.est = 1 ORDER BY sa.sa_id", array((int)$sol_id));
    }

    public function adjuntar($sol_id, $arch_id, $tipo = "factura"){
        $this->ejecutar("INSERT INTO td_solicitud_archivo (sol_id, arch_id, sa_tipo) VALUES (?, ?, ?)", array((int)$sol_id, (int)$arch_id, $tipo));
    }

    /* ¿Este archivo pertenece a esta solicitud? */
    public function archivo_de($arch_id){
        $f = $this->fila("SELECT sol_id FROM td_solicitud_archivo WHERE arch_id = ? AND est = 1 LIMIT 1", array((int)$arch_id));
        return $f ? (int)$f["sol_id"] : 0;
    }

    public function proveedores(){
        return $this->todos("SELECT prov_id, prov_nom, prov_nit, prov_telefono, prov_correo FROM tm_proveedor WHERE est = 1 ORDER BY prov_nom");
    }

    /* Proveedor por nombre (lo crea si es nuevo). Devuelve prov_id. */
    public function asegurar_proveedor($nombre){
        $f = $this->fila("SELECT prov_id FROM tm_proveedor WHERE prov_nom = ?", array($nombre));
        if ($f !== null){ return (int)$f["prov_id"]; }
        $this->ejecutar("INSERT INTO tm_proveedor (prov_nom) VALUES (?)", array($nombre));
        return (int)$this->Conexion()->lastInsertId();
    }

    /* ---------- Quién hace qué ---------- */

    /* Personas con el permiso de un paso (pantalla Permisos); si nadie lo tiene, los administradores del sistema */
    public function encargados_paso($paso){
        return $this->memo("paso:".$paso, function () use ($paso){ return $this->leer_encargados_paso($paso); });
    }
    private function leer_encargados_paso($paso){
        $clave = PERMISO_DE_PASO[$paso] ?? $paso;
        $ids = array();
        foreach ($this->cuentas_con_permisos() as $c){
            if ((int)$c["rol_id"] !== ROL_ADMIN && !empty(permisos_efectivos($c)[$clave])){ $ids[] = (int)$c["usu_id"]; }
        }
        return $ids ?: $this->administradores();
    }
    /* Todas las cuentas activas con lo necesario para calcular sus permisos (una consulta por petición) */
    private function cuentas_con_permisos(){
        return $this->memo("cuentas_permisos", function (){
            return $this->todos("SELECT u.usu_id, u.rol_id, ".SQL_PERMISOS_CUENTA." FROM tm_usuario u WHERE u.est = 1", array(AREA_GERENCIA));
        });
    }

    /* Integrantes activos de un área en una sede (Responsable, Suplente e integrantes; no pasantes) */
    public function miembros_area($area_id, $sede_id){
        if (!$area_id){ return array(); }
        return $this->memo("miembros:".(int)$area_id."-".(int)$sede_id, function () use ($area_id, $sede_id){
            return array_map("intval", array_column($this->todos("SELECT au.usu_id FROM td_area_usuario au INNER JOIN tm_usuario u ON u.usu_id = au.usu_id AND u.est = 1
                                                                  WHERE au.est = 1 AND au.area_id = ? AND au.sede_id <=> ? AND au.fun_id IN (1, 2, 3)",
                                                                 array((int)$area_id, $sede_id === null ? null : (int)$sede_id)), "usu_id"));
        });
    }

    public function area_por_sede($area_id){
        $f = $this->fila("SELECT area_por_sede FROM tm_area WHERE area_id = ?", array((int)$area_id));
        return $f ? (int)$f["area_por_sede"] : 0;
    }

    /* Nombres para mostrar "quién aprueba" */
    public function nombres(array $ids){
        $ids = array_values(array_unique(array_filter(array_map("intval", $ids))));
        if (!$ids){ return array(); }
        return array_column($this->todos("SELECT TRIM(CONCAT(usu_nom, ' ', usu_ape)) AS n FROM tm_usuario WHERE usu_id IN (".implode(",", array_fill(0, count($ids), "?")).") ORDER BY usu_nom", $ids), "n");
    }
    private function administradores(){
        return $this->memo("admins", function (){ return array_map("intval", array_column($this->todos("SELECT usu_id FROM tm_usuario WHERE est = 1 AND rol_id = ?", array(ROL_ADMIN)), "usu_id")); });
    }

    /* Aprueban lo pequeño de una sede: Responsable/Suplente de Jefatura de Agencia (salvo que se les quite)
       y cualquiera de esa sede con el permiso "compras_aprobar_sede" (p. ej. quien cubre al jefe) */
    public function jefes_sede($sede_id){
        return $this->memo("jefes:".(int)$sede_id, function () use ($sede_id){ return array_map("intval", array_column($this->todos("
            SELECT DISTINCT au.usu_id FROM td_area_usuario au
            INNER JOIN tm_area a ON a.area_id = au.area_id
            INNER JOIN tm_usuario u ON u.usu_id = au.usu_id AND u.est = 1
            LEFT JOIN td_permiso_usuario pu ON pu.usu_id = au.usu_id AND pu.perm_clave = 'compras_aprobar_sede'
            WHERE au.sede_id = ? AND au.est = 1
              AND ((a.area_nom = ? AND au.fun_id IN (1, 2) AND (pu.perm_valor IS NULL OR pu.perm_valor = 1)) OR pu.perm_valor = 1)",
            array((int)$sede_id, self::AREA_JEFATURA)), "usu_id")); });
    }

    /* Revisión técnica: Responsable/Suplente de las áreas que revisan (salvo que se les quite)
       y cualquier integrante de esas áreas con el permiso "compras_revisar" */
    public function revisores(array $area_ids){
        $area_ids = array_values(array_filter(array_map("intval", $area_ids)));
        if (!$area_ids){ return array(); }
        sort($area_ids);
        return $this->memo("rev:".implode(",", $area_ids), function () use ($area_ids){ return array_map("intval", array_column($this->todos("
            SELECT DISTINCT au.usu_id FROM td_area_usuario au INNER JOIN tm_usuario u ON u.usu_id = au.usu_id AND u.est = 1
            LEFT JOIN td_permiso_usuario pu ON pu.usu_id = au.usu_id AND pu.perm_clave = 'compras_revisar'
            WHERE au.est = 1 AND au.area_id IN (".implode(",", array_fill(0, count($area_ids), "?")).")
              AND ((au.fun_id IN (1, 2) AND (pu.perm_valor IS NULL OR pu.perm_valor = 1)) OR pu.perm_valor = 1)", $area_ids), "usu_id")); });
    }

    /* "jefe" o "admin": quién aprueba esta solicitud según los montos configurados */
    public static function nivel(array $s){
        if ((int)$s["sol_regularizar"] === 1 || (int)$s["area_por_sede"] !== 1){ return "admin"; }
        $max_unidad = (float)config_valor("compra_jefe_agencia_max_unidad", 500);
        $max_total  = (float)config_valor("compra_jefe_agencia_max_total", 1500);
        return ((float)$s["max_unidad"] <= $max_unidad && (float)$s["sol_total_est"] <= $max_total) ? "jefe" : "admin";
    }

    public static function areas_revisan(array $s){
        return $s["areas_revisan"] ? array_map("intval", explode(",", $s["areas_revisan"])) : array();
    }

    /* Quien pidió la compra no la revisa ni la aprueba: si solo quedaba esa persona, sube al siguiente nivel */
    private function sin_solicitante(array $ids, array $s, array $siguiente){
        $quedan = array_values(array_diff($ids, array((int)$s["usu_id"])));
        if ($quedan){ return $quedan; }
        foreach ($siguiente as $paso){
            $quedan = array_values(array_diff($paso === "admins" ? $this->administradores() : $this->encargados_paso($paso), array((int)$s["usu_id"])));
            if ($quedan){ return $quedan; }
        }
        return $this->administradores();
    }

    /* Personas que deben actuar ahora (para avisarles y para los permisos) */
    public function responsables_actuales(array $s){
        switch ($s["sol_estado"]){
            case "revision":    return $this->sin_solicitante($this->revisores(self::areas_revisan($s)), $s, array("compra_aprobar", "compra_gerencia", "admins"));
            case "por_aprobar": return self::nivel($s) === "jefe"
                                    ? $this->sin_solicitante($this->jefes_sede($s["sede_id"]), $s, array("compra_aprobar", "compra_gerencia", "admins"))
                                    : $this->sin_solicitante($this->encargados_paso("compra_aprobar"), $s, array("compra_gerencia", "admins"));
            case "gerencia":    return $this->sin_solicitante($this->encargados_paso("compra_gerencia"), $s, array("admins"));
            case "aprobada":    return array_merge(array((int)$s["usu_id"]), $this->encargados_paso("compra_comprar"));
            /* Recibe: quien pidió o cualquiera de su área (no hace falta el jefe) y quienes manejan la bodega de destino */
            case "comprada":    return array_values(array_unique(array_merge(array((int)$s["usu_id"]), $this->miembros_area($s["area_id"], $s["sede_id"]),
                                    $s["bod_id"] ? $this->memo("bod:".(int)$s["bod_id"], function () use ($s){ return (new Bodega())->encargados($s["bod_id"]); }) : array())));
            case "recibida":    return $this->encargados_paso("compra_liquidar");
            case "devuelta":    return array((int)$s["usu_id"]);
        }
        return array();
    }

    /* ¿Le toca actuar a esta persona? (el administrador puede en todo, menos aprobar lo que él mismo pidió) */
    public function le_toca(array $s, $usu_id, $es_admin){
        if (in_array($s["sol_estado"], array("liquidada", "rechazada", "cancelada"), true)){ return false; }
        $decision = in_array($s["sol_estado"], array("revision", "por_aprobar", "gerencia"), true);
        if ($decision && (int)$s["usu_id"] === (int)$usu_id){ return false; }
        return $es_admin || in_array((int)$usu_id, $this->responsables_actuales($s), true);
    }

    /* ¿Puede ver la solicitud?
       - Sede central: solo su propia área (Caja ve lo de Caja; Secretaría, lo suyo)
       - Agencias y supermercado: toda la sede (son pocos y no se dividen en áreas)
       - Quien tiene "ver todas" o algún paso de compras, quien revisa sus categorías y quien maneja la bodega de destino */
    public function puede_ver(array $s, $usu_id, $es_admin, array $cache){
        if ($es_admin || $cache["ver_todas"] || (int)$s["usu_id"] === (int)$usu_id){ return true; }
        if ((int)$s["sede_id"]){
            if ($s["sede_tipo"] === "central"){
                if ((int)$s["area_id"] && in_array((int)$s["area_id"].":".(int)$s["sede_id"], $cache["mis_areas_sede"], true)){ return true; }
            } elseif (in_array((int)$s["sede_id"], $cache["mis_sedes"], true)){ return true; }
        }
        if (array_intersect(self::areas_revisan($s), $cache["mis_areas_revisan"])){ return true; }
        if ($s["bod_id"] && in_array((int)$s["bod_id"], $cache["mis_bodegas"], true)){ return true; }
        return false;
    }

    /* Datos de la persona en sesión para filtrar la lista sin consultar por cada solicitud */
    public function cache_permisos($usu_id){
        $areas = $sedes = $pares = array();
        foreach ($this->todos("SELECT DISTINCT au.area_id, au.sede_id, EXISTS(SELECT 1 FROM tm_categoria_articulo c WHERE c.area_revisa_id = au.area_id AND c.est = 1) AS revisa
                               FROM td_area_usuario au WHERE au.usu_id = ? AND au.est = 1", array((int)$usu_id)) as $f){
            $sedes[] = (int)$f["sede_id"];
            $pares[] = (int)$f["area_id"].":".(int)$f["sede_id"];
            if ((int)$f["revisa"] === 1 && tiene_permiso("compras_revisar")){ $areas[] = (int)$f["area_id"]; }
        }
        $ver_todas = false;
        foreach (array("compras_ver_todas", "compras_aprobar", "compras_gerencia", "compras_comprar", "compras_liquidar") as $p){
            if (tiene_permiso($p)){ $ver_todas = true; break; }
        }
        $bodegas = array_map("intval", array_column((new Bodega())->mis_bodegas($usu_id, false), "bod_id"));
        return array("ver_todas" => $ver_todas, "mis_sedes" => array_values(array_unique($sedes)), "mis_areas_sede" => array_values(array_unique($pares)),
                     "mis_areas_revisan" => array_values(array_unique($areas)), "mis_bodegas" => $bodegas);
    }

    /* ---------- Escritura ---------- */

    /* Estado inicial según lo pedido */
    public static function estado_inicial(array $renglones_cats_revisan, $regularizar){
        if ($regularizar){ return "por_aprobar"; }
        return $renglones_cats_revisan ? "revision" : "por_aprobar";
    }

    /* Folio SC-AAMMDD-NN: número del día. El índice único evita repetidos si dos piden a la vez (se reintenta). */
    private function asignar_folio($pdo, $sol_id){
        $prefijo = "SC-".date("ymd")."-";
        for ($i = 0; $i < 5; $i++){
            $s = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(sol_folio, 11) AS UNSIGNED)), 0) FROM tm_solicitud_compra WHERE sol_folio LIKE ?");
            $s->execute(array($prefijo."%"));
            $folio = $prefijo.str_pad((string)((int)$s->fetchColumn() + 1 + $i), 2, "0", STR_PAD_LEFT);
            try {
                $pdo->prepare("UPDATE tm_solicitud_compra SET sol_folio = ? WHERE sol_id = ?")->execute(array($folio, (int)$sol_id));
                return $folio;
            } catch (PDOException $e){ if ($e->getCode() != 23000){ throw $e; } }
        }
        throw new RuntimeException("No se pudo asignar el folio.");
    }

    /* Folio por id (para avisos y bitácora), una consulta por solicitud y petición */
    public static function folio($sol_id){
        static $memo = array();
        $sol_id = (int)$sol_id;
        if (!isset($memo[$sol_id])){
            $s = (new Compra())->Conexion()->prepare("SELECT sol_folio FROM tm_solicitud_compra WHERE sol_id = ?");
            $s->execute(array($sol_id));
            $memo[$sol_id] = $s->fetchColumn() ?: "SC-".str_pad((string)$sol_id, 4, "0", STR_PAD_LEFT);
        }
        return $memo[$sol_id];
    }

    /* Crea (o reescribe, si vuelve de "devuelta") la solicitud con sus renglones, todo o nada */
    public function guardar(array $d, array $renglones, $sol_id = 0){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $total = 0;
            foreach ($renglones as $r){ $total += $r["cantidad"] * $r["precio"]; }
            if ($sol_id > 0){
                $pdo->prepare("UPDATE tm_solicitud_compra SET bod_id = ?, sol_motivo = ?, prio_id = ?, sol_estado = ?, sol_total_est = ?,
                                      fech_modi = NOW() WHERE sol_id = ? AND sol_estado = 'devuelta'")
                    ->execute(array($d["bod_id"], $d["motivo"], $d["prio_id"], $d["estado"], $total, (int)$sol_id));
                $pdo->prepare("UPDATE td_solicitud_renglon SET est = 0 WHERE sol_id = ?")->execute(array((int)$sol_id));
            } else {
                $pdo->prepare("INSERT INTO tm_solicitud_compra (usu_id, area_id, sede_id, bod_id, sol_motivo, prio_id, sol_estado, sol_regularizar,
                                      sol_total_est, sol_total_real, sol_factura_num, sol_proveedor, tick_id)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute(array(usuario_actual_id(), $d["area_id"], $d["sede_id"], $d["bod_id"], $d["motivo"], $d["prio_id"], $d["estado"],
                                    $d["regularizar"] ? 1 : 0, $total, $d["total_real"], $d["factura"], $d["proveedor"], $d["tick_id"]));
                $sol_id = (int)$pdo->lastInsertId();
                $this->asignar_folio($pdo, $sol_id);
            }
            $marcas = implode(", ", array_fill(0, count($renglones), "(?, ?, ?, ?, ?, ?)"));
            $v = array();
            foreach ($renglones as $r){ array_push($v, $sol_id, $r["catart_id"], $r["art_id"], $r["descrip"], $r["cantidad"], $r["precio"]); }
            $pdo->prepare("INSERT INTO td_solicitud_renglon (sol_id, catart_id, art_id, ren_descrip, ren_cantidad, ren_precio_est) VALUES ".$marcas)->execute($v);
            $this->paso_en($pdo, $sol_id, "enviada", "hecho", $d["comentario"] ?? null);
            $pdo->commit();
            return $sol_id;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    private function paso_en($pdo, $sol_id, $paso, $decision, $comentario){
        $pdo->prepare("INSERT INTO td_solicitud_paso (sol_id, paso, decision, comentario, usu_id) VALUES (?, ?, ?, ?, ?)")
            ->execute(array((int)$sol_id, $paso, $decision, $comentario, usuario_actual_id()));
    }

    /* Cambia de estado solo si sigue en el estado esperado (dos personas a la vez no chocan) */
    public function avanzar($sol_id, $de, $a, $paso, $decision, $comentario){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("UPDATE tm_solicitud_compra SET sol_estado = ?, fech_modi = NOW() WHERE sol_id = ? AND sol_estado = ?");
            $s->execute(array($a, (int)$sol_id, $de));
            if ($s->rowCount() === 0){ $pdo->rollBack(); return false; }
            $this->paso_en($pdo, $sol_id, $paso, $decision, $comentario);
            $pdo->commit();
            return true;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    /* Opción de compra / cotización: proveedor, precio, enlace a la tienda y archivo opcional */
    public function agregar_cotizacion($sol_id, array $d){
        $prov = $this->asegurar_proveedor($d["proveedor"]);
        $this->ejecutar("INSERT INTO td_cotizacion (sol_id, prov_id, cot_proveedor, cot_entrega, cot_garantia, cot_monto, cot_nota, cot_enlace, arch_id, usu_crea)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            array((int)$sol_id, $prov, $d["proveedor"], $d["entrega"], $d["garantia"], $d["monto"], $d["nota"], $d["enlace"] ?? null, $d["arch_id"] ?? null, usuario_actual_id()));
    }

    /* ===== Comentarios: conversación de la solicitud (aparte de las decisiones) ===== */
    public function comentarios($sol_id){
        return $this->todos("SELECT c.com_id, c.com_texto, c.fech_crea, c.usu_id, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS persona
                             FROM td_solicitud_comentario c INNER JOIN tm_usuario u ON u.usu_id = c.usu_id
                             WHERE c.sol_id = ? AND c.est = 1 ORDER BY c.com_id", array((int)$sol_id));
    }

    public function comentar($sol_id, $usu_id, $texto){
        $this->ejecutar("INSERT INTO td_solicitud_comentario (sol_id, usu_id, com_texto) VALUES (?, ?, ?)", array((int)$sol_id, (int)$usu_id, $texto));
    }

    /* Quienes ya participaron (pidió, decidió o comentó): a ellos se avisa de un comentario nuevo */
    public function participantes($sol_id){
        $f = $this->todos("SELECT usu_id FROM tm_solicitud_compra WHERE sol_id = ?
                           UNION SELECT usu_id FROM td_solicitud_paso WHERE sol_id = ?
                           UNION SELECT usu_id FROM td_solicitud_comentario WHERE sol_id = ? AND est = 1",
            array((int)$sol_id, (int)$sol_id, (int)$sol_id));
        return array_map(function ($x){ return (int)$x["usu_id"]; }, $f);
    }

    /* ¿El archivo es de una cotización? Devuelve sol_id o 0 */
    public function archivo_cotizacion_de($arch_id){
        $f = $this->fila("SELECT sol_id FROM td_cotizacion WHERE arch_id = ? AND est = 1 LIMIT 1", array((int)$arch_id));
        return $f ? (int)$f["sol_id"] : 0;
    }

    public function cotizacion($cot_id){
        return $this->fila("SELECT * FROM td_cotizacion WHERE cot_id = ? AND est = 1", array((int)$cot_id));
    }

    public function recomendar($cot){
        $this->ejecutar("UPDATE td_cotizacion SET cot_recomendada = (cot_id = ?) WHERE sol_id = ? AND est = 1", array((int)$cot["cot_id"], (int)$cot["sol_id"]));
    }

    public function quitar_cotizacion($cot_id){
        $this->ejecutar("UPDATE td_cotizacion SET est = 0 WHERE cot_id = ?", array((int)$cot_id));
    }

    /* Compra hecha: proveedor, factura, total y precio real de cada renglón */
    public function registrar_compra($sol_id, $proveedor, $factura, $total, array $precios, $comentario){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("UPDATE tm_solicitud_compra SET sol_estado = 'comprada', sol_proveedor = ?, sol_factura_num = ?, sol_total_real = ?, fech_modi = NOW()
                                WHERE sol_id = ? AND sol_estado = 'aprobada'");
            $s->execute(array($proveedor, $factura, $total, (int)$sol_id));
            if ($s->rowCount() === 0){ $pdo->rollBack(); return false; }
            $u = $pdo->prepare("UPDATE td_solicitud_renglon SET ren_precio_real = ? WHERE ren_id = ? AND sol_id = ?");
            foreach ($precios as $ren_id => $precio){ $u->execute(array($precio, (int)$ren_id, (int)$sol_id)); }
            $this->asegurar_proveedor($proveedor);
            $this->paso_en($pdo, $sol_id, "compra", "hecho", $comentario);
            $pdo->commit();
            return true;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    /* Recepción: lo de bodega entra a la bodega de la solicitud; lo que vale como activo
       (desde el monto configurado por unidad) se registra como activo a cargo de quien lo pidió. */
    public function recibir(array $s, $comentario){
        if (!$this->avanzar($s["sol_id"], "comprada", "recibida", "recepcion", "hecho", $comentario)){ return false; }
        $bodega = new Bodega();
        $desde = (float)config_valor("activo_desde_valor", 500);
        foreach ($this->renglones($s["sol_id"]) as $r){
            $precio = $r["ren_precio_real"] !== null ? (float)$r["ren_precio_real"] : (float)$r["ren_precio_est"];
            $art_id = $r["art_id"] ? (int)$r["art_id"] : $bodega->asegurar_articulo($r["catart_id"], $r["ren_descrip"], "unidad", $precio);
            if ($precio >= $desde){
                for ($i = 0; $i < (int)$r["ren_cantidad"]; $i++){
                    $bodega->crear_activo(array("act_codigo" => "", "art_id" => $art_id, "catart_id" => (int)$r["catart_id"] ?: null, "act_descrip" => $r["ren_descrip"],
                        "act_valor" => $precio, "usu_resp" => (int)$s["usu_id"], "area_id" => $s["area_id"], "sede_id" => $s["sede_id"],
                        "act_estado" => "en_uso", "sol_id" => (int)$s["sol_id"], "fech_compra" => date("Y-m-d")));
                }
            } elseif ($s["bod_id"]) {
                $bodega->movimiento($s["bod_id"], $art_id, "entrada", (int)$r["ren_cantidad"], array("sol_id" => (int)$s["sol_id"], "costo" => $precio, "motivo" => "Compra SC-".$s["sol_id"]));
            }
            $this->ejecutar("UPDATE td_solicitud_renglon SET ren_recibido = ren_cantidad, art_id = ? WHERE ren_id = ?", array($art_id, (int)$r["ren_id"]));
        }
        return true;
    }

    /* ---------- Configuración ---------- */

    public function config(){
        return $this->todos("SELECT cfg_clave, cfg_valor, cfg_descrip FROM tm_config ORDER BY cfg_clave");
    }

    public function guardar_config($clave, $valor){
        $this->ejecutar("UPDATE tm_config SET cfg_valor = ? WHERE cfg_clave = ?", array($valor, $clave));
    }
}
