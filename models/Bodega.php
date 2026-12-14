<?php
/* Bodegas, artículos, existencias, movimientos, préstamos y activos.
   Cada bodega pertenece a un ÁREA en una SEDE (Jefatura de Agencia en cada agencia,
   Informática para lo electrónico, Administración para uniformes...).
   La manejan: los integrantes de esa área en esa sede (Responsable, Suplente y
   Colaborador; no Pasante), las personas designadas y el Administrador del sistema. */
require_once(__DIR__."/Bitacora.php");

class Bodega extends Conectar {

    const TIPOS_MOV = array("entrada", "salida", "traslado_sale", "traslado_entra", "ajuste", "prestamo", "devolucion");
    const ESTADOS_ACTIVO = array("en_uso", "bodega", "reparacion", "baja", "donado");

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

    /* ---------- Bodegas y permisos ---------- */

    /* Condición SQL: "la persona ? maneja la bodega b" (2 parámetros: usu_id, usu_id) */
    const SQL_MANEJA = "(EXISTS(SELECT 1 FROM td_area_usuario au WHERE au.usu_id = ? AND au.est = 1
                                  AND au.area_id = b.area_id AND au.sede_id = b.sede_id AND au.fun_id IN (1, 2, 3))
                         OR EXISTS(SELECT 1 FROM td_bodega_encargado e WHERE e.bod_id = b.bod_id AND e.usu_id = ? AND e.est = 1))";

    /* Bodegas que la persona maneja (todas si es administrador) */
    public function mis_bodegas($usu_id, $es_admin){
        $sql = "SELECT b.bod_id, b.bod_nom, b.area_id, b.sede_id, a.area_nom, s.sede_nom, s.sede_tipo
                FROM tm_bodega b
                INNER JOIN tm_area a ON a.area_id = b.area_id
                INNER JOIN tm_sede s ON s.sede_id = b.sede_id
                WHERE b.est = 1";
        $p = array();
        if (!$es_admin){ $sql .= " AND ".self::SQL_MANEJA; $p = array((int)$usu_id, (int)$usu_id); }
        $sql .= " ORDER BY s.sede_codigo IS NULL, s.sede_codigo, b.bod_nom";
        return $this->todos($sql, $p);
    }

    /* Todas las bodegas activas (destino de traslados y compras) */
    public function todas(){
        return $this->todos("SELECT b.bod_id, b.bod_nom, b.area_id, b.sede_id, s.sede_nom
                             FROM tm_bodega b INNER JOIN tm_sede s ON s.sede_id = b.sede_id
                             WHERE b.est = 1 ORDER BY s.sede_codigo IS NULL, s.sede_codigo, b.bod_nom");
    }

    public function bodega($bod_id){
        return $this->fila("SELECT b.bod_id, b.bod_nom, b.area_id, b.sede_id, a.area_nom, s.sede_nom
                            FROM tm_bodega b INNER JOIN tm_area a ON a.area_id = b.area_id
                            INNER JOIN tm_sede s ON s.sede_id = b.sede_id
                            WHERE b.bod_id = ? AND b.est = 1", array((int)$bod_id));
    }

    public function maneja($usu_id, $es_admin, $bod_id){
        if ($es_admin){ return $this->bodega($bod_id) !== null; }
        return $this->fila("SELECT b.bod_id FROM tm_bodega b WHERE b.bod_id = ? AND b.est = 1 AND ".self::SQL_MANEJA,
                           array((int)$bod_id, (int)$usu_id, (int)$usu_id)) !== null;
    }

    /* Personas que manejan una bodega (para avisarles) */
    public function encargados($bod_id){
        return array_map("intval", array_column($this->todos("
            SELECT au.usu_id FROM tm_bodega b
            INNER JOIN td_area_usuario au ON au.area_id = b.area_id AND au.sede_id = b.sede_id AND au.est = 1 AND au.fun_id IN (1, 2, 3)
            INNER JOIN tm_usuario u ON u.usu_id = au.usu_id AND u.est = 1
            WHERE b.bod_id = ?
            UNION
            SELECT e.usu_id FROM td_bodega_encargado e INNER JOIN tm_usuario u ON u.usu_id = e.usu_id AND u.est = 1
            WHERE e.bod_id = ? AND e.est = 1", array((int)$bod_id, (int)$bod_id)), "usu_id"));
    }

    /* ---------- Catálogo ---------- */

    /* Para qué sirve cada categoría. Artículos: se gastan o entregan por cantidad.
       Activos: duran y se controlan uno por uno. La que no esté aquí sirve para ambos. */
    const SOLO_ARTICULOS = array("Papelería y útiles", "Suministros de impresión", "Accesorios de cómputo", "Limpieza e higiene", "Uniformes", "Promocionales");
    const SOLO_ACTIVOS   = array("Equipo de cómputo", "Mobiliario", "Vehículos");

    /* Datos propios de cada categoría de activo: clave => [etiqueta, opciones o ejemplo].
       Se guardan en tm_activo.act_datos (JSON). Para agregar un campo basta ponerlo aquí. */
    const DATOS_ACTIVO = array(
        "Vehículos" => array(
            "placa" => array("Número de placa", "Ej. P-123ABC"), "color" => array("Color", ""), "anio" => array("Año del modelo", "Ej. 2022"),
            "chasis" => array("Número de chasis (VIN)", ""), "motor" => array("Número de motor", ""),
            "combustible" => array("Combustible", array("Gasolina", "Diésel", "Híbrido", "Eléctrico")),
            "kilometraje" => array("Kilometraje", "Ej. 45,000"), "propietario" => array("Papeles a nombre de", "Ej. Cooperativa Copeba, R.L."),
            "papeles" => array("¿Papeles en regla?", array("Sí, todo en regla", "En trámite", "No, falta algo")),
            "papeles_nota" => array("Qué papeles falta o están en trámite", "Ej. Traspaso, tarjeta de circulación"),
            "circulacion" => array("Impuesto de circulación pagado (año)", "Ej. 2026"), "seguro" => array("Seguro y póliza", "")),
        "Equipo de cómputo" => array(
            "procesador" => array("Procesador", "Ej. Intel Core i5"), "ram" => array("Memoria RAM", "Ej. 16 GB"), "disco" => array("Disco", "Ej. SSD 512 GB"),
            "sistema" => array("Sistema operativo", "Ej. Windows 11 Pro"), "color" => array("Color", ""), "accesorios" => array("Se entregó con", "Ej. Cargador, mochila")),
        "Mobiliario" => array("material" => array("Material", "Ej. Melamina, metal"), "color" => array("Color", ""), "medidas" => array("Medidas", "Ej. 1.20 × 0.60 m")),
        "Utilería" => array("color" => array("Color", ""), "medidas" => array("Medidas o capacidad", "Ej. 3 × 3 m"), "piezas" => array("Piezas que lo forman", "Ej. Lona, 4 tubos, estuche")),
        "Mantenimiento y ferretería" => array("potencia" => array("Potencia o voltaje", "Ej. 1500 W, 110 V"), "color" => array("Color", ""), "piezas" => array("Accesorios incluidos", "")),
        "Material publicitario" => array("medidas" => array("Medidas", "Ej. 0.80 × 2 m"), "material" => array("Material", ""), "diseno" => array("Diseño o campaña", "")),
        "Otros" => array("color" => array("Color", ""), "medidas" => array("Medidas o capacidad", ""), "potencia" => array("Potencia o voltaje", "Ej. 110 V")),
    );
    const CONDICIONES = array("nuevo", "bueno", "regular", "malo", "danado");
    const CAUSAS_BAJA = array("danado", "perdido", "robado", "obsoleto", "vendido", "otro");

    public function categorias(){
        $filas = $this->todos("SELECT c.catart_id, c.catart_nom, c.area_revisa_id, c.catart_presta, c.catart_depreciacion, c.cta_articulo, c.cta_activo, a.area_nom AS area_revisa
                             FROM tm_categoria_articulo c LEFT JOIN tm_area a ON a.area_id = c.area_revisa_id
                             WHERE c.est = 1 ORDER BY c.catart_id");
        foreach ($filas as &$f){
            $f["para_articulo"] = !in_array($f["catart_nom"], self::SOLO_ACTIVOS, true);
            $f["campos"]        = self::DATOS_ACTIVO[$f["catart_nom"]] ?? new stdClass();
            $f["para_activo"]   = !in_array($f["catart_nom"], self::SOLO_ARTICULOS, true);
        }
        unset($f);
        return $filas;
    }

    /* Cuentas contables: anticipado (se gasta al entregarse), gasto (uso inmediato) y activo_fijo (se deprecia) */
    public function cuentas(){
        return $this->todos("SELECT cta_id, cta_codigo, cta_nom, cta_tipo, cta_gasto FROM tm_cuenta_contable WHERE est = 1 ORDER BY cta_tipo, cta_id");
    }
    public function cuenta_valida($cta_id, array $tipos){
        $f = $this->fila("SELECT cta_tipo FROM tm_cuenta_contable WHERE cta_id = ? AND est = 1", array((int)$cta_id));
        return $f !== null && in_array($f["cta_tipo"], $tipos, true);
    }

    public function articulos(){
        return $this->todos("SELECT a.art_id, a.art_nom, a.art_unidad, a.art_es_activo, a.art_precio_ref, a.catart_id, c.catart_nom
                             FROM tm_articulo a INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
                             WHERE a.est = 1 ORDER BY a.art_nom");
    }

    /* Crea el artículo o devuelve el que ya existe con ese nombre */
    public function asegurar_articulo($catart_id, $nombre, $unidad = "unidad", $precio = null){
        $existe = $this->fila("SELECT art_id FROM tm_articulo WHERE art_nom = ?", array($nombre));
        if ($existe !== null){ return (int)$existe["art_id"]; }
        $activo = $precio !== null && (float)$precio >= (float)config_valor("activo_desde_valor", 500) ? 1 : 0;
        $this->ejecutar("INSERT INTO tm_articulo (catart_id, art_nom, art_unidad, art_es_activo, art_precio_ref) VALUES (?, ?, ?, ?, ?)",
                        array((int)$catart_id, $nombre, $unidad ?: "unidad", $activo, $precio));
        return (int)$this->Conexion()->lastInsertId();
    }

    public function articulo($art_id){
        return $this->fila("SELECT a.*, c.catart_nom, c.catart_presta FROM tm_articulo a
                            INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
                            WHERE a.art_id = ? AND a.est = 1", array((int)$art_id));
    }

    public function categoria_existe($catart_id){
        return $this->fila("SELECT catart_id FROM tm_categoria_articulo WHERE catart_id = ? AND est = 1", array((int)$catart_id)) !== null;
    }

    /* ---------- Existencias ---------- */

    public function existencias($bod_id){
        return $this->todos("
            SELECT x.art_id, a.art_nom, a.art_unidad, a.art_es_activo, a.art_precio_ref, c.catart_id, c.catart_nom, c.catart_presta,
                   x.exi_cantidad, x.exi_minimo, (x.exi_cantidad <= x.exi_minimo AND x.exi_minimo > 0) AS bajo,
                   (SELECT COALESCE(SUM(p.pres_cantidad), 0) FROM td_prestamo p
                     WHERE p.bod_id = x.bod_id AND p.art_id = x.art_id AND p.fech_devuelto IS NULL) AS prestados
            FROM td_existencia x
            INNER JOIN tm_articulo a ON a.art_id = x.art_id
            INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id
            WHERE x.bod_id = ?
            ORDER BY c.catart_id, a.art_nom", array((int)$bod_id));
    }

    /* Existencia de un artículo en todas las bodegas (para sugerir traslado antes de comprar) */
    public function donde_hay($art_id){
        return $this->todos("
            SELECT b.bod_id, b.bod_nom, s.sede_nom, x.exi_cantidad
            FROM td_existencia x INNER JOIN tm_bodega b ON b.bod_id = x.bod_id AND b.est = 1
            INNER JOIN tm_sede s ON s.sede_id = b.sede_id
            WHERE x.art_id = ? AND x.exi_cantidad > 0 ORDER BY x.exi_cantidad DESC", array((int)$art_id));
    }

    public function indicadores($bod_id, $sede_id){
        return $this->fila("
            SELECT
              (SELECT COUNT(*) FROM td_existencia WHERE bod_id = ? AND exi_cantidad > 0) AS con_existencia,
              (SELECT COUNT(*) FROM td_existencia WHERE bod_id = ? AND exi_minimo > 0 AND exi_cantidad <= exi_minimo) AS bajos,
              (SELECT COUNT(*) FROM td_prestamo WHERE bod_id = ? AND fech_devuelto IS NULL) AS prestamos,
              (SELECT COUNT(*) FROM tm_activo WHERE est = 1 AND sede_id = ? AND act_estado IN ('en_uso', 'reparacion')) AS asignados,
              (SELECT COUNT(*) FROM tm_activo WHERE est = 1 AND sede_id = ? AND act_estado IN ('baja', 'donado')) AS bajas",
            array((int)$bod_id, (int)$bod_id, (int)$bod_id, (int)$sede_id, (int)$sede_id));
    }

    public function fijar_minimo($bod_id, $art_id, $minimo){
        $this->ejecutar("INSERT INTO td_existencia (bod_id, art_id, exi_cantidad, exi_minimo) VALUES (?, ?, 0, ?)
                         ON DUPLICATE KEY UPDATE exi_minimo = VALUES(exi_minimo)",
                        array((int)$bod_id, (int)$art_id, max(0, (int)$minimo)));
    }

    /* ---------- Movimientos ---------- */

    /* Suma (o resta) a la existencia y deja el movimiento, todo o nada.
       Devuelve el mov_id, o false si no alcanza la existencia. $extra: columnas opcionales. */
    private function mover($bod_id, $art_id, $tipo, $cantidad, array $extra){
        $pdo = $this->Conexion();
        $pdo->prepare("INSERT INTO td_existencia (bod_id, art_id, exi_cantidad, exi_minimo) VALUES (?, ?, 0, 0)
                       ON DUPLICATE KEY UPDATE exi_cantidad = exi_cantidad")->execute(array((int)$bod_id, (int)$art_id));
        /* El WHERE impide quedar en negativo aunque dos personas descuenten a la vez */
        $s = $pdo->prepare("UPDATE td_existencia SET exi_cantidad = exi_cantidad + ?
                            WHERE bod_id = ? AND art_id = ? AND exi_cantidad + ? >= 0");
        $s->execute(array((int)$cantidad, (int)$bod_id, (int)$art_id, (int)$cantidad));
        if ($s->rowCount() === 0){ return false; }
        $pdo->prepare("INSERT INTO td_movimiento (bod_id, art_id, mov_tipo, mov_cantidad, mov_para_usu, mov_para_area, mov_bod_otra,
                                                  tick_id, sol_id, mov_campania, mov_motivo, usu_crea,
                                                  mov_costo, mov_proveedor, mov_factura, mov_fech_compra, cta_id)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                               COALESCE(?, (SELECT c.cta_articulo FROM tm_articulo a INNER JOIN tm_categoria_articulo c ON c.catart_id = a.catart_id WHERE a.art_id = ?)))")
            ->execute(array((int)$bod_id, (int)$art_id, $tipo, (int)$cantidad,
                            $extra["para_usu"] ?? null, $extra["para_area"] ?? null, $extra["bod_otra"] ?? null,
                            $extra["tick_id"] ?? null, $extra["sol_id"] ?? null, $extra["campania"] ?? null,
                            $extra["motivo"] ?? null, usuario_actual_id(),
                            $extra["costo"] ?? null, $extra["proveedor"] ?? null, $extra["factura"] ?? null, $extra["fech_compra"] ?? null,
                            $extra["cta_id"] ?? null, (int)$art_id));
        return (int)$pdo->lastInsertId();
    }

    /* Movimiento simple en una transacción: entrada (+), salida (-) */
    public function movimiento($bod_id, $art_id, $tipo, $cantidad, array $extra = array()){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $id = $this->mover($bod_id, $art_id, $tipo, $cantidad, $extra);
            if ($id === false){ $pdo->rollBack(); return false; }
            $pdo->commit();
            return $id;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    /* Artículo nuevo con su primer ingreso, todo o nada. $destino:
         array("bodega" => id)  queda en esa bodega (si no es la de quien registra, entra y se traslada)
         array("area" => id)    se usa de una vez: entra y sale hacia esa área, sin quedar existencia */
    public function ingresar($bod_id, $art_id, $cantidad, array $extra, array $destino){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $this->mover($bod_id, $art_id, "entrada", $cantidad, $extra);
            $salida = array("cta_id" => $extra["cta_id"] ?? null, "costo" => $extra["costo"] ?? null);
            if (isset($destino["area"])){
                $this->mover($bod_id, $art_id, "salida", -$cantidad, $salida + array("para_area" => (int)$destino["area"], "motivo" => "Uso inmediato"));
            } elseif ((int)$destino["bodega"] !== (int)$bod_id){
                $this->mover($bod_id, $art_id, "traslado_sale", -$cantidad, $salida + array("bod_otra" => (int)$destino["bodega"], "motivo" => "Artículo nuevo"));
                $this->mover($destino["bodega"], $art_id, "traslado_entra", $cantidad, $salida + array("bod_otra" => (int)$bod_id, "motivo" => "Artículo nuevo"));
            }
            $pdo->commit();
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    /* Conteo físico: deja la existencia en $real y anota la diferencia */
    public function ajustar($bod_id, $art_id, $real, $motivo){
        $f = $this->fila("SELECT exi_cantidad FROM td_existencia WHERE bod_id = ? AND art_id = ?", array((int)$bod_id, (int)$art_id));
        $dif = (int)$real - ($f ? (int)$f["exi_cantidad"] : 0);
        if ($dif === 0){ return 0; }
        return $this->movimiento($bod_id, $art_id, "ajuste", $dif, array("motivo" => $motivo));
    }

    /* Traslado entre bodegas: sale de una y entra a la otra, todo o nada */
    public function trasladar($origen, $destino, $art_id, $cantidad, $motivo){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            if ($this->mover($origen, $art_id, "traslado_sale", -abs($cantidad), array("bod_otra" => (int)$destino, "motivo" => $motivo)) === false){
                $pdo->rollBack(); return false;
            }
            $this->mover($destino, $art_id, "traslado_entra", abs($cantidad), array("bod_otra" => (int)$origen, "motivo" => $motivo));
            $pdo->commit();
            return true;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    public function movimientos($bod_id){
        return $this->todos("
            SELECT m.mov_id, m.fech_crea, m.mov_tipo, m.mov_cantidad, m.mov_campania, m.mov_motivo, m.tick_id, m.sol_id,
                   m.mov_costo, m.mov_proveedor, m.mov_factura, m.mov_fech_compra, cc.cta_nom,
                   a.art_nom, a.art_unidad,
                   TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS registro,
                   TRIM(CONCAT(COALESCE(d.usu_nom, ''), ' ', COALESCE(d.usu_ape, ''))) AS para,
                   ar.area_nom AS para_area, o.bod_nom AS bodega_otra
            FROM td_movimiento m
            INNER JOIN tm_articulo a ON a.art_id = m.art_id
            INNER JOIN tm_usuario u ON u.usu_id = m.usu_crea
            LEFT JOIN tm_usuario d ON d.usu_id = m.mov_para_usu
            LEFT JOIN tm_area ar ON ar.area_id = m.mov_para_area
            LEFT JOIN tm_bodega o ON o.bod_id = m.mov_bod_otra
            LEFT JOIN tm_cuenta_contable cc ON cc.cta_id = m.cta_id
            WHERE m.bod_id = ?
            ORDER BY m.mov_id DESC LIMIT 1000", array((int)$bod_id));
    }

    /* Lo que se descontó de bodega en un ticket */
    public function movimientos_ticket($tick_id){
        return $this->todos("
            SELECT m.mov_id, m.fech_crea, m.mov_cantidad, a.art_nom, a.art_unidad, b.bod_nom
            FROM td_movimiento m INNER JOIN tm_articulo a ON a.art_id = m.art_id
            INNER JOIN tm_bodega b ON b.bod_id = m.bod_id
            WHERE m.tick_id = ? ORDER BY m.mov_id", array((int)$tick_id));
    }

    /* ---------- Préstamos ---------- */

    public function prestar($bod_id, $art_id, $cantidad, $usu_resp, $evento, $devolver){
        $ids = $this->prestar_lote($bod_id, array(array("art_id" => $art_id, "cantidad" => $cantidad)), $usu_resp, $evento, $devolver);
        return $ids === false ? false : $ids[0];
    }

    /* Varios artículos a la misma persona y evento, todo o nada (p. ej. una solicitud a Mercadeo).
       $renglones: [["art_id" => .., "cantidad" => ..], ...]. Devuelve los pres_id en el mismo orden,
       o false si alguno no alcanza (entonces no se presta nada). */
    public function prestar_lote($bod_id, array $renglones, $usu_resp, $evento, $devolver){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $ids = array();
            $alta = $pdo->prepare("INSERT INTO td_prestamo (bod_id, art_id, pres_cantidad, usu_resp, pres_evento, fech_devolver, usu_crea)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($renglones as $r){
                $cantidad = abs((int)$r["cantidad"]);
                if ($this->mover($bod_id, $r["art_id"], "prestamo", -$cantidad, array("para_usu" => (int)$usu_resp, "motivo" => $evento)) === false){
                    $pdo->rollBack(); return false;
                }
                $alta->execute(array((int)$bod_id, (int)$r["art_id"], $cantidad, (int)$usu_resp, $evento, $devolver, usuario_actual_id()));
                $ids[] = (int)$pdo->lastInsertId();
            }
            $pdo->commit();
            return $ids;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    public function prestamo($pres_id){
        return $this->fila("SELECT * FROM td_prestamo WHERE pres_id = ?", array((int)$pres_id));
    }

    public function devolver($pres, $estado_vuelta){
        $pdo = $this->Conexion();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("UPDATE td_prestamo SET fech_devuelto = NOW(), pres_estado_vuelta = ? WHERE pres_id = ? AND fech_devuelto IS NULL");
            $s->execute(array($estado_vuelta, (int)$pres["pres_id"]));
            if ($s->rowCount() === 0){ $pdo->rollBack(); return false; }
            $this->mover($pres["bod_id"], $pres["art_id"], "devolucion", (int)$pres["pres_cantidad"], array("motivo" => $estado_vuelta));
            $pdo->commit();
            return true;
        } catch (Exception $e){ $pdo->rollBack(); throw $e; }
    }

    public function prestamos($bod_id){
        return $this->todos("
            SELECT p.pres_id, p.art_id, p.pres_cantidad, p.pres_evento, p.fech_salida, p.fech_devolver, p.fech_devuelto, p.pres_estado_vuelta,
                   a.art_nom, TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS responsable,
                   (p.fech_devuelto IS NULL AND p.fech_devolver IS NOT NULL AND p.fech_devolver < CURDATE()) AS atrasado
            FROM td_prestamo p INNER JOIN tm_articulo a ON a.art_id = p.art_id
            INNER JOIN tm_usuario u ON u.usu_id = p.usu_resp
            WHERE p.bod_id = ? ORDER BY p.fech_devuelto IS NOT NULL, p.pres_id DESC LIMIT 500", array((int)$bod_id));
    }

    /* ---------- Activos ---------- */

    /* Activos de las sedes de las bodegas que maneja (todos si es administrador o Informática) */
    public function activos($usu_id, $ver_todos){
        $sql = "SELECT t.act_id, t.act_codigo, t.act_descrip, t.act_serie, t.act_valor, t.act_estado, t.act_equipo, t.act_rustdesk_id,
                       t.catart_id, t.act_tipo, t.act_marca, t.act_modelo, t.act_depreciacion, t.act_amortizable, c.catart_nom, c.catart_depreciacion,
                       t.usu_resp, t.area_id, t.sede_id, t.fech_compra, t.act_baja_destino, t.act_baja_motivo, t.act_baja_acta, t.arch_acta, t.fech_baja,
                       t.bod_id, t.cta_id, t.act_condicion, t.act_datos, t.act_proveedor, t.act_factura, t.act_baja_causa, t.act_baja_valor, b.bod_nom,
                       TRIM(CONCAT(COALESCE(u.usu_nom, ''), ' ', COALESCE(u.usu_ape, ''))) AS responsable,
                       a.area_nom, s.sede_nom
                FROM tm_activo t
                LEFT JOIN tm_usuario u ON u.usu_id = t.usu_resp
                LEFT JOIN tm_area a ON a.area_id = t.area_id
                LEFT JOIN tm_sede s ON s.sede_id = t.sede_id
                LEFT JOIN tm_categoria_articulo c ON c.catart_id = t.catart_id
                LEFT JOIN tm_bodega b ON b.bod_id = t.bod_id
                WHERE t.est = 1";
        $p = array();
        if (!$ver_todos){
            $sql .= " AND t.sede_id IN (SELECT b.sede_id FROM tm_bodega b WHERE b.est = 1 AND ".self::SQL_MANEJA.")";
            $p = array((int)$usu_id, (int)$usu_id);
        }
        return array_map(array(self::class, "depreciar"), $this->todos($sql." ORDER BY t.act_id DESC LIMIT 3000", $p));
    }

    /* Depreciación en línea recta: % anual (el del activo o el de su categoría) desde la fecha de compra.
       Agrega: dep_anual, dep_pct (acumulado, máx. 100), valor_actual y dep_total (ya no tiene valor contable). */
    public static function depreciar(array $a){
        $anual = $a["act_depreciacion"] !== null ? (float)$a["act_depreciacion"] : ($a["catart_depreciacion"] !== null ? (float)$a["catart_depreciacion"] : null);
        $a["dep_anual"] = ((int)$a["act_amortizable"] === 1) ? $anual : null;
        $a["dep_pct"] = null; $a["valor_actual"] = null; $a["dep_total"] = false;
        if ($a["dep_anual"] && $a["act_valor"] !== null && $a["fech_compra"]){
            $anios = max(0, (time() - strtotime($a["fech_compra"])) / (365.25 * 86400));
            $pct = min(100, round($anios * $a["dep_anual"], 1));
            $a["dep_pct"] = $pct;
            $a["valor_actual"] = round((float)$a["act_valor"] * (1 - $pct / 100), 2);
            $a["dep_total"] = $pct >= 100;
        }
        return $a;
    }

    /* ---------- Mantenimientos del activo (no cambian los datos de compra) ---------- */
    public function mantenimientos($act_id){
        return $this->todos("SELECT m.mant_id, m.mant_fecha, m.mant_tipo, m.mant_descrip, m.mant_costo, m.mant_proveedor, m.fech_crea,
                                    TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS registro
                             FROM td_activo_mantenimiento m INNER JOIN tm_usuario u ON u.usu_id = m.usu_crea
                             WHERE m.act_id = ? AND m.est = 1 ORDER BY m.mant_fecha DESC, m.mant_id DESC", array((int)$act_id));
    }
    public function agregar_mantenimiento($act_id, array $d){
        $this->ejecutar("INSERT INTO td_activo_mantenimiento (act_id, mant_fecha, mant_tipo, mant_descrip, mant_costo, mant_proveedor, usu_crea) VALUES (?, ?, ?, ?, ?, ?, ?)",
            array((int)$act_id, $d["fecha"], $d["tipo"], $d["descrip"], $d["costo"], $d["proveedor"], usuario_actual_id()));
    }

    /* Porcentaje anual de depreciación de una categoría (administrador) */
    public function guardar_depreciacion($catart_id, $pct){
        return $this->ejecutar("UPDATE tm_categoria_articulo SET catart_depreciacion = ? WHERE catart_id = ?", array($pct, (int)$catart_id));
    }

    public function activo_por_acta($arch_id){
        return $arch_id > 0 ? $this->fila("SELECT act_id, arch_acta FROM tm_activo WHERE arch_acta = ? AND est = 1 LIMIT 1", array((int)$arch_id)) : null;
    }

    public function activo($act_id){
        return $this->fila("SELECT t.*, c.catart_depreciacion FROM tm_activo t LEFT JOIN tm_categoria_articulo c ON c.catart_id = t.catart_id
                            WHERE t.act_id = ? AND t.est = 1", array((int)$act_id));
    }

    /* Equipos a cargo de una persona (ficha del ticket, "Mis equipos") */
    public function activos_de($usu_id){
        return $this->todos("SELECT t.act_id, t.act_codigo, t.act_descrip, t.act_equipo, t.act_rustdesk_id, t.act_estado, s.sede_nom
                             FROM tm_activo t LEFT JOIN tm_sede s ON s.sede_id = t.sede_id
                             WHERE t.est = 1 AND t.usu_resp = ? AND t.act_estado IN ('en_uso', 'reparacion')
                             ORDER BY t.act_codigo", array((int)$usu_id));
    }

    /* Crea un activo; si no trae código se numera solo: INV-0001 */
    public function crear_activo(array $d){
        $pdo = $this->Conexion();
        $codigo = $d["act_codigo"] !== "" ? $d["act_codigo"] : "TMP-".bin2hex(random_bytes(6));
        $pdo->prepare("INSERT INTO tm_activo (act_codigo, art_id, catart_id, act_descrip, act_tipo, act_marca, act_modelo, act_serie, act_valor,
                                              act_depreciacion, act_amortizable, usu_resp, area_id, sede_id, act_estado, act_equipo, act_rustdesk_id, sol_id, fech_compra,
                                              bod_id, act_condicion, act_datos, act_proveedor, act_factura, cta_id)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                               COALESCE(?, (SELECT c.cta_activo FROM tm_categoria_articulo c WHERE c.catart_id = ?)))")
            ->execute(array($codigo, $d["art_id"] ?? null, $d["catart_id"] ?? null, $d["act_descrip"], $d["act_tipo"] ?? null, $d["act_marca"] ?? null,
                            $d["act_modelo"] ?? null, $d["act_serie"] ?? null, $d["act_valor"] ?? null, $d["act_depreciacion"] ?? null,
                            isset($d["act_amortizable"]) ? (int)$d["act_amortizable"] : 1,
                            $d["usu_resp"] ?? null, $d["area_id"] ?? null, $d["sede_id"] ?? null, $d["act_estado"] ?? "en_uso",
                            $d["act_equipo"] ?? null, $d["act_rustdesk_id"] ?? null, $d["sol_id"] ?? null, $d["fech_compra"] ?? null,
                            $d["bod_id"] ?? null, $d["act_condicion"] ?? "bueno", $d["act_datos"] ?? null, $d["act_proveedor"] ?? null, $d["act_factura"] ?? null,
                            $d["cta_id"] ?? null, $d["catart_id"] ?? null));
        $id = (int)$pdo->lastInsertId();
        if ($d["act_codigo"] === ""){
            $pdo->prepare("UPDATE tm_activo SET act_codigo = ? WHERE act_id = ?")->execute(array("INV-".str_pad((string)$id, 4, "0", STR_PAD_LEFT), $id));
        }
        return $id;
    }

    public function editar_activo($act_id, array $d){
        return $this->ejecutar("UPDATE tm_activo SET catart_id = ?, act_descrip = ?, act_tipo = ?, act_marca = ?, act_modelo = ?, act_serie = ?, act_valor = ?,
                                       act_depreciacion = ?, act_amortizable = ?, usu_resp = ?, area_id = ?, sede_id = ?,
                                       act_estado = ?, act_equipo = ?, act_rustdesk_id = ?, fech_compra = ?,
                                       bod_id = ?, act_condicion = ?, act_datos = ?, act_proveedor = ?, act_factura = ?, cta_id = ?
                                WHERE act_id = ? AND est = 1 AND act_estado NOT IN ('baja', 'donado')",
            array($d["catart_id"], $d["act_descrip"], $d["act_tipo"], $d["act_marca"], $d["act_modelo"], $d["act_serie"], $d["act_valor"],
                  $d["act_depreciacion"], $d["act_amortizable"], $d["usu_resp"], $d["area_id"], $d["sede_id"],
                  $d["act_estado"], $d["act_equipo"], $d["act_rustdesk_id"], $d["fech_compra"],
                  $d["bod_id"], $d["act_condicion"], $d["act_datos"], $d["act_proveedor"], $d["act_factura"], $d["cta_id"], (int)$act_id));
    }

    /* Baja o donación con acta: el activo sale del inventario (se conserva el registro) */
    public function dar_baja($act_id, $tipo, $destino, $motivo, $acta, $arch_acta = null, $causa = null, $valor = null){
        return $this->ejecutar("UPDATE tm_activo SET act_estado = ?, act_baja_destino = ?, act_baja_motivo = ?, act_baja_acta = ?, arch_acta = ?,
                                       usu_baja = ?, fech_baja = NOW(), usu_resp = NULL, bod_id = NULL,
                                       act_baja_causa = ?, act_baja_valor = ?
                                WHERE act_id = ? AND est = 1 AND act_estado NOT IN ('baja', 'donado')",
            array($tipo === "donado" ? "donado" : "baja", $destino, $motivo, $acta, $arch_acta, usuario_actual_id(), $causa, $valor, (int)$act_id)) > 0;
    }
}

/* Valor de tm_config (los montos se leen una vez por petición) */
function config_valor($clave, $defecto = null){
    static $cfg = null;
    if ($cfg === null){
        $cfg = array();
        $c = new class extends Conectar { public function leer(){ return $this->Conexion()->query("SELECT cfg_clave, cfg_valor FROM tm_config")->fetchAll(PDO::FETCH_KEY_PAIR); } };
        $cfg = $c->leer();
    }
    return array_key_exists($clave, $cfg) ? $cfg[$clave] : $defecto;
}
