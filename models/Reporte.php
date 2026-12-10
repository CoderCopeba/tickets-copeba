<?php
/* Reportes de actividad de soporte (tickets) para un período [desde, hasta].
   "Recibidos" = creados en el período; "Resueltos" = cerrados en el período. */
class Reporte extends Conectar {

    private $desde;
    private $hasta;   /* exclusivo: el día siguiente al último */

    public function __construct($desde, $hasta){
        $this->desde = $desde." 00:00:00";
        $this->hasta = date("Y-m-d", strtotime($hasta." +1 day"))." 00:00:00";
    }

    private function todos($sql, array $p = array()){
        $s = $this->Conexion()->prepare($sql);
        $s->execute($p);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    private function rango(){
        return array($this->desde, $this->hasta);
    }

    public function indicadores(){
        $r = $this->todos("
            SELECT
              (SELECT COUNT(*) FROM tm_ticket WHERE est = 1 AND fech_crea >= ? AND fech_crea < ?) AS recibidos,
              (SELECT COUNT(*) FROM tm_ticket WHERE est = 1 AND fech_cierre >= ? AND fech_cierre < ?) AS resueltos,
              (SELECT COUNT(*) FROM tm_ticket t INNER JOIN tm_prioridad p ON p.prio_id = t.prio_id
                WHERE t.est = 1 AND t.fech_cierre >= ? AND t.fech_cierre < ?
                  AND t.fech_cierre <= t.fech_crea + INTERVAL p.prio_sla_horas HOUR) AS en_sla,
              (SELECT ROUND(AVG(TIMESTAMPDIFF(MINUTE, fech_crea, fech_cierre)) / 60, 1) FROM tm_ticket
                WHERE est = 1 AND fech_cierre >= ? AND fech_cierre < ?) AS horas_promedio,
              (SELECT COUNT(*) FROM tm_ticket WHERE est = 1 AND tick_estado <> 'Cerrado') AS pendientes,
              (SELECT COUNT(*) FROM tm_ticket t INNER JOIN tm_prioridad p ON p.prio_id = t.prio_id
                WHERE t.est = 1 AND t.tick_estado <> 'Cerrado'
                  AND now() > t.fech_crea + INTERVAL p.prio_sla_horas HOUR) AS vencidos",
            array_merge($this->rango(), $this->rango(), $this->rango(), $this->rango()));
        return $r[0];
    }

    /* Recibidos y resueltos por mes dentro del período */
    public function tendencia(){
        $recibidos = $this->todos("
            SELECT DATE_FORMAT(fech_crea, '%Y-%m') AS mes, COUNT(*) AS n FROM tm_ticket
            WHERE est = 1 AND fech_crea >= ? AND fech_crea < ? GROUP BY mes", $this->rango());
        $resueltos = $this->todos("
            SELECT DATE_FORMAT(fech_cierre, '%Y-%m') AS mes, COUNT(*) AS n FROM tm_ticket
            WHERE est = 1 AND fech_cierre >= ? AND fech_cierre < ? GROUP BY mes", $this->rango());
        $meses = array();
        $m = strtotime(substr($this->desde, 0, 7)."-01");
        $fin = strtotime($this->hasta." -1 second");
        while ($m <= $fin){
            $meses[date("Y-m", $m)] = array("mes" => date("Y-m", $m), "recibidos" => 0, "resueltos" => 0);
            $m = strtotime("+1 month", $m);
        }
        foreach ($recibidos as $r){ if (isset($meses[$r["mes"]])) { $meses[$r["mes"]]["recibidos"] = (int)$r["n"]; } }
        foreach ($resueltos as $r){ if (isset($meses[$r["mes"]])) { $meses[$r["mes"]]["resueltos"] = (int)$r["n"]; } }
        return array_values($meses);
    }

    /* Recibidos en el período agrupados por una columna de tm_ticket unida a su catálogo */
    private function agrupar($join, $nombre){
        return $this->todos("
            SELECT COALESCE(".$nombre.", 'Sin dato') AS nombre, COUNT(*) AS recibidos,
                   SUM(t.tick_estado = 'Cerrado') AS resueltos,
                   SUM(t.tick_estado <> 'Cerrado') AS pendientes
            FROM tm_ticket t ".$join."
            WHERE t.est = 1 AND t.fech_crea >= ? AND t.fech_crea < ?
            GROUP BY nombre ORDER BY recibidos DESC, nombre", $this->rango());
    }

    public function por_area(){
        return $this->agrupar("LEFT JOIN tm_area a ON a.area_id = t.area_id", "a.area_nom");
    }

    public function por_sede(){
        return $this->agrupar("LEFT JOIN tm_sede s ON s.sede_id = t.sede_id", "s.sede_nom");
    }

    public function por_categoria(){
        return $this->agrupar("LEFT JOIN tm_categoria c ON c.cat_id = t.cat_id", "c.cat_nom");
    }

    public function por_urgencia(){
        return $this->todos("
            SELECT p.prio_nom AS nombre, p.prio_id, COUNT(t.tick_id) AS recibidos
            FROM tm_prioridad p
            LEFT JOIN tm_ticket t ON t.prio_id = p.prio_id AND t.est = 1 AND t.fech_crea >= ? AND t.fech_crea < ?
            GROUP BY p.prio_id, p.prio_nom ORDER BY p.prio_id DESC", $this->rango());
    }

    /* Técnicos: asignados en el período, resueltos en el período, pendientes hoy y tiempo promedio */
    public function por_tecnico(){
        $p = array_merge($this->rango(), $this->rango(), $this->rango());
        return $this->todos("
            SELECT TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS nombre,
                   SUM(t.fech_asig >= ? AND t.fech_asig < ?) AS asignados,
                   SUM(t.fech_cierre >= ? AND t.fech_cierre < ?) AS resueltos,
                   SUM(t.tick_estado <> 'Cerrado') AS pendientes,
                   ROUND(AVG(CASE WHEN t.fech_cierre >= ? AND t.fech_cierre < ?
                                  THEN TIMESTAMPDIFF(MINUTE, t.fech_crea, t.fech_cierre) END) / 60, 1) AS horas_promedio
            FROM tm_ticket t INNER JOIN tm_usuario u ON u.usu_id = t.usu_asig
            WHERE t.est = 1
            GROUP BY u.usu_id
            HAVING asignados > 0 OR resueltos > 0 OR pendientes > 0
            ORDER BY resueltos DESC, asignados DESC", $p);
    }

    /* ===================== Compras ===================== */
    const COMPRADA = "('comprada', 'recibida', 'liquidada')";

    public function compras_indicadores(){
        $r = $this->todos("
            SELECT
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ?) AS solicitudes,
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ? AND sol_estado IN ('aprobada', 'comprada', 'recibida', 'liquidada')) AS aprobadas,
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ? AND sol_estado = 'rechazada') AS rechazadas,
              (SELECT COALESCE(SUM(COALESCE(sol_total_real, sol_total_est)), 0) FROM tm_solicitud_compra
                WHERE fech_crea >= ? AND fech_crea < ? AND sol_estado IN ".self::COMPRADA.") AS monto_comprado,
              (SELECT COALESCE(SUM(sol_total_est), 0) FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ?) AS monto_pedido,
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ? AND sol_regularizar = 1) AS regularizadas,
              (SELECT ROUND(AVG(TIMESTAMPDIFF(MINUTE, s.fech_crea, p.fech_crea)) / 60, 1)
                 FROM tm_solicitud_compra s INNER JOIN td_solicitud_paso p ON p.sol_id = s.sol_id AND p.paso = 'compra'
                WHERE p.fech_crea >= ? AND p.fech_crea < ?) AS horas_a_compra,
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE sol_estado IN ('revision', 'por_aprobar', 'gerencia')) AS por_aprobar,
              (SELECT COUNT(*) FROM tm_solicitud_compra WHERE sol_estado IN ('aprobada', 'comprada')) AS por_comprar_recibir",
            array_merge($this->rango(), $this->rango(), $this->rango(), $this->rango(), $this->rango(), $this->rango(), $this->rango()));
        return $r[0];
    }

    public function compras_por_estado(){
        return $this->todos("SELECT sol_estado AS nombre, COUNT(*) AS valor, COALESCE(SUM(COALESCE(sol_total_real, sol_total_est)), 0) AS monto
                             FROM tm_solicitud_compra WHERE fech_crea >= ? AND fech_crea < ?
                             GROUP BY sol_estado ORDER BY valor DESC", $this->rango());
    }

    /* Monto comprado (o estimado si aún no se compra) por área de quien pidió */
    public function compras_por_area(){
        return $this->todos("SELECT COALESCE(a.area_nom, 'Sin dato') AS nombre, COUNT(*) AS cantidad,
                                    COALESCE(SUM(COALESCE(s.sol_total_real, s.sol_total_est)), 0) AS valor
                             FROM tm_solicitud_compra s LEFT JOIN tm_area a ON a.area_id = s.area_id
                             WHERE s.fech_crea >= ? AND s.fech_crea < ? AND s.sol_estado NOT IN ('rechazada', 'cancelada')
                             GROUP BY a.area_nom ORDER BY valor DESC", $this->rango());
    }

    public function compras_por_categoria(){
        return $this->todos("SELECT c.catart_nom AS nombre, SUM(r.ren_cantidad) AS cantidad,
                                    COALESCE(SUM(r.ren_cantidad * COALESCE(r.ren_precio_real, r.ren_precio_est)), 0) AS valor
                             FROM td_solicitud_renglon r
                             INNER JOIN tm_solicitud_compra s ON s.sol_id = r.sol_id
                             INNER JOIN tm_categoria_articulo c ON c.catart_id = r.catart_id
                             WHERE r.est = 1 AND s.fech_crea >= ? AND s.fech_crea < ? AND s.sol_estado NOT IN ('rechazada', 'cancelada')
                             GROUP BY c.catart_nom ORDER BY valor DESC", $this->rango());
    }

    public function compras_por_proveedor(){
        return $this->todos("SELECT sol_proveedor AS nombre, COUNT(*) AS cantidad, COALESCE(SUM(sol_total_real), 0) AS valor
                             FROM tm_solicitud_compra
                             WHERE fech_crea >= ? AND fech_crea < ? AND sol_estado IN ".self::COMPRADA." AND sol_proveedor IS NOT NULL
                             GROUP BY sol_proveedor ORDER BY valor DESC LIMIT 15", $this->rango());
    }

    /* ===================== Bodega ===================== */
    public function bodega_indicadores(){
        $r = $this->todos("
            SELECT
              (SELECT COALESCE(SUM(mov_cantidad), 0) FROM td_movimiento WHERE mov_tipo = 'entrada' AND fech_crea >= ? AND fech_crea < ?) AS entradas,
              (SELECT COALESCE(-SUM(mov_cantidad), 0) FROM td_movimiento WHERE mov_tipo = 'salida' AND fech_crea >= ? AND fech_crea < ?) AS salidas,
              (SELECT COUNT(*) FROM td_movimiento WHERE mov_tipo = 'traslado_sale' AND fech_crea >= ? AND fech_crea < ?) AS traslados,
              (SELECT COUNT(*) FROM td_prestamo WHERE fech_salida >= ? AND fech_salida < ?) AS prestamos,
              (SELECT COUNT(*) FROM tm_activo WHERE est = 1 AND fech_baja >= ? AND fech_baja < ?) AS bajas,
              (SELECT COUNT(*) FROM td_existencia WHERE exi_minimo > 0 AND exi_cantidad < exi_minimo) AS bajo_minimo,
              (SELECT COUNT(*) FROM td_prestamo WHERE fech_devuelto IS NULL AND fech_devolver < CURDATE()) AS prestamos_vencidos,
              (SELECT COUNT(*) FROM tm_activo WHERE est = 1 AND act_estado NOT IN ('baja', 'donado')) AS activos,
              (SELECT COALESCE(SUM(act_valor), 0) FROM tm_activo WHERE est = 1 AND act_estado NOT IN ('baja', 'donado')) AS valor_activos",
            array_merge($this->rango(), $this->rango(), $this->rango(), $this->rango(), $this->rango()));
        return $r[0];
    }

    /* Lo entregado (salidas) por área que lo recibió */
    public function bodega_salidas_area(){
        return $this->todos("SELECT COALESCE(a.area_nom, 'Sin dato') AS nombre, -SUM(m.mov_cantidad) AS valor
                             FROM td_movimiento m LEFT JOIN tm_area a ON a.area_id = m.mov_para_area
                             WHERE m.mov_tipo = 'salida' AND m.fech_crea >= ? AND m.fech_crea < ?
                             GROUP BY a.area_nom ORDER BY valor DESC", $this->rango());
    }

    public function bodega_mas_entregados(){
        return $this->todos("SELECT ar.art_nom AS nombre, ar.art_unidad AS unidad, -SUM(m.mov_cantidad) AS valor
                             FROM td_movimiento m INNER JOIN tm_articulo ar ON ar.art_id = m.art_id
                             WHERE m.mov_tipo = 'salida' AND m.fech_crea >= ? AND m.fech_crea < ?
                             GROUP BY ar.art_nom, ar.art_unidad ORDER BY valor DESC LIMIT 15", $this->rango());
    }

    public function bodega_por_bodega(){
        return $this->todos("SELECT b.bod_nom AS nombre,
                                    SUM(CASE WHEN m.mov_cantidad > 0 THEN m.mov_cantidad ELSE 0 END) AS entradas,
                                    -SUM(CASE WHEN m.mov_cantidad < 0 THEN m.mov_cantidad ELSE 0 END) AS salidas,
                                    COUNT(*) AS valor
                             FROM td_movimiento m INNER JOIN tm_bodega b ON b.bod_id = m.bod_id
                             WHERE m.fech_crea >= ? AND m.fech_crea < ?
                             GROUP BY b.bod_nom ORDER BY valor DESC", $this->rango());
    }

    /* Hoy: lo que está por debajo del mínimo (para pedir) */
    public function bodega_bajo_minimo(){
        return $this->todos("SELECT b.bod_nom, ar.art_nom, ar.art_unidad, e.exi_cantidad, e.exi_minimo
                             FROM td_existencia e
                             INNER JOIN tm_bodega b ON b.bod_id = e.bod_id
                             INNER JOIN tm_articulo ar ON ar.art_id = e.art_id
                             WHERE e.exi_minimo > 0 AND e.exi_cantidad < e.exi_minimo
                             ORDER BY (e.exi_cantidad / e.exi_minimo), b.bod_nom, ar.art_nom LIMIT 50");
    }
}
