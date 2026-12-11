<?php
    /* Documentos por área con versiones (pantalla Documentos).
       Espacio = área + sede (sede NULL si el área no existe por sede).
       Por defecto SOLO los ve su área, y solo quien tiene el permiso "Usar Documentos".
       El Responsable/Suplente (o el admin) puede compartir el espacio con otras personas
       (td_documento_acceso), para ver o también subir versiones.
       Niveles: "jefe" (Responsable/Suplente o admin: además quita y comparte), "editar", "ver".
       Nada se borra: cada cambio es una versión nueva y "quitar" solo lo oculta (est = 0). */
    class DocumentoArea extends Conectar{

        private function todos($sql, array $p = array()){ $s = $this->Conexion()->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
        private function fila($sql, array $p = array()){ $r = $this->todos($sql, $p); return $r ? $r[0] : null; }
        private static function sede($v){ return $v === null ? null : (int)$v; }

        const NIVELES = array("ver" => 1, "editar" => 2, "jefe" => 3);
        private static function nivel_de_funcion($fun){ return $fun === null ? null : ((int)$fun <= 2 ? "jefe" : ((int)$fun === 3 ? "editar" : "ver")); }
        private static function mayor($a, $b){ if ($a === null){ return $b; } if ($b === null){ return $a; } return self::NIVELES[$a] >= self::NIVELES[$b] ? $a : $b; }

        /* Espacios que la persona puede abrir, con su nivel y cuántos documentos tienen.
           $propia: tiene el permiso "Usar Documentos" (ve su propia área). */
        public function espacios($usu_id, $es_admin, $propia){
            $grupo = "GROUP BY a.area_id, a.area_nom, IF(a.area_por_sede = 1, au.sede_id, NULL), IF(a.area_por_sede = 1, se.sede_nom, NULL)";
            $sel = "SELECT a.area_id, a.area_nom, IF(a.area_por_sede = 1, au.sede_id, NULL) AS sede_id, IF(a.area_por_sede = 1, se.sede_nom, NULL) AS sede_nom";
            $de = "FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id AND a.est = 1 INNER JOIN tm_sede se ON se.sede_id = au.sede_id WHERE au.est = 1";
            $lista = array();
            if ($es_admin){
                foreach ($this->todos($sel." ".$de." ".$grupo) as $f){ $f["nivel"] = "jefe"; $lista[$f["area_id"]."-".$f["sede_id"]] = $f; }
            } else {
                if ($propia){
                    foreach ($this->todos($sel.", MIN(au.fun_id) AS fun_id ".$de." AND au.usu_id = ? ".$grupo, array((int)$usu_id)) as $f){
                        $f["nivel"] = self::nivel_de_funcion($f["fun_id"]); unset($f["fun_id"]);
                        $lista[$f["area_id"]."-".$f["sede_id"]] = $f;
                    }
                }
                foreach ($this->todos("
                    SELECT da.area_id, a.area_nom, da.sede_id, se.sede_nom, MAX(da.acc_editar) AS editar,
                           MIN(da.acc_carpeta IS NULL AND da.doca_id IS NULL) AS parcial_min, MAX(da.acc_carpeta IS NULL AND da.doca_id IS NULL) AS completo,
                           GROUP_CONCAT(DISTINCT TRIM(CONCAT(c.usu_nom, ' ', c.usu_ape)) SEPARATOR ', ') AS compartio
                    FROM td_documento_acceso da INNER JOIN tm_area a ON a.area_id = da.area_id AND a.est = 1
                    LEFT JOIN tm_sede se ON se.sede_id = da.sede_id
                    INNER JOIN tm_usuario c ON c.usu_id = da.usu_crea
                    WHERE da.usu_id = ? AND da.est = 1 GROUP BY da.area_id, a.area_nom, da.sede_id, se.sede_nom", array((int)$usu_id)) as $f){
                    $k = $f["area_id"]."-".$f["sede_id"];
                    $nivel = ((int)$f["editar"] === 1 && (int)$f["completo"] === 1) ? "editar" : "ver";
                    if (isset($lista[$k])){ $lista[$k]["nivel"] = self::mayor($lista[$k]["nivel"], $nivel); continue; }
                    $f["parcial"] = (int)$f["completo"] !== 1;
                    unset($f["editar"], $f["completo"], $f["parcial_min"]); $f["nivel"] = $nivel; $f["compartido"] = true;
                    $lista[$k] = $f;
                }
            }
            $cuenta = array();
            foreach ($this->todos("SELECT area_id, sede_id, COUNT(*) AS n FROM tm_documento_area WHERE est = 1 GROUP BY area_id, sede_id") as $c){
                $cuenta[$c["area_id"]."-".$c["sede_id"]] = (int)$c["n"];
            }
            foreach ($lista as $k => &$f){ $f["documentos"] = $cuenta[$k] ?? 0; }
            unset($f);
            $lista = array_values($lista);
            usort($lista, function ($x, $y){ return strcmp($x["area_nom"].$x["sede_nom"], $y["area_nom"].$y["sede_nom"]); });
            return $lista;
        }

        /* Acceso de la persona a un espacio: su nivel propio (por su área) y lo que le compartieron.
           Dos consultas. Con esto se calcula el nivel en el espacio o en un documento sin volver a consultar. */
        public function acceso_en($usu_id, $area_id, $sede_id, $es_admin, $propia){
            if ($es_admin){ return array("propio" => "jefe", "filas" => array()); }
            $f = $this->fila("SELECT MIN(au.fun_id) AS fun_id FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
                              WHERE au.usu_id = ? AND au.est = 1 AND au.area_id = ? AND (a.area_por_sede = 0 OR au.sede_id <=> ?)",
                             array((int)$usu_id, (int)$area_id, self::sede($sede_id)));
            $filas = $this->todos("SELECT da.acc_editar, da.acc_carpeta, da.doca_id, TRIM(CONCAT(c.usu_nom, ' ', c.usu_ape)) AS compartio
                                   FROM td_documento_acceso da INNER JOIN tm_usuario c ON c.usu_id = da.usu_crea
                                   WHERE da.usu_id = ? AND da.est = 1 AND da.area_id = ? AND da.sede_id <=> ?",
                                  array((int)$usu_id, (int)$area_id, self::sede($sede_id)));
            return array("propio" => $propia ? self::nivel_de_funcion($f["fun_id"] ?? null) : null, "filas" => $filas);
        }
        /* ¿Esta fila compartida cubre el documento? (sin documento: solo si es toda el área) */
        private static function cubre(array $fila, $doc){
            if ($fila["doca_id"] === null && $fila["acc_carpeta"] === null){ return true; }
            if ($doc === null){ return false; }
            if ($fila["doca_id"] !== null){ return (int)$fila["doca_id"] === (int)$doc["doca_id"]; }
            return (string)$doc["doca_carpeta"] === (string)$fila["acc_carpeta"];
        }
        /* Nivel en el espacio ($doc null) o en un documento. Si solo le compartieron parte, en el espacio tiene "ver" (lista filtrada). */
        public static function nivel_de(array $acc, $doc = null){
            $n = $acc["propio"];
            foreach ($acc["filas"] as $f){
                if (self::cubre($f, $doc)){ $n = self::mayor($n, (int)$f["acc_editar"] === 1 ? "editar" : "ver"); }
                elseif ($doc === null){ $n = self::mayor($n, "ver"); }
            }
            return $n;
        }
        /* Lista recortada a lo compartido (si no es de su área ni tiene el área completa), con quién se lo compartió */
        public static function filtrar(array $acc, array $docs){
            if ($acc["propio"] !== null){ return $docs; }
            $r = array();
            foreach ($docs as $d){
                foreach ($acc["filas"] as $f){
                    if (self::cubre($f, $d)){ $d["compartio"] = $f["compartio"]; $d["puede_editar"] = (int)$f["acc_editar"] === 1; $r[] = $d; break; }
                }
            }
            return $r;
        }
        public function nivel($usu_id, $area_id, $sede_id, $es_admin, $propia, $doc = null){
            return self::nivel_de($this->acceso_en($usu_id, $area_id, $sede_id, $es_admin, $propia), $doc);
        }
        public static function alcanza($nivel, $requerido){ return $nivel !== null && self::NIVELES[$nivel] >= self::NIVELES[$requerido]; }

        /* ---------- Compartir el espacio con personas de fuera ---------- */
        /* Personas activas con sus áreas y sedes ("Área~Sede|Área~Sede") para los filtros de Compartir */
    public function personas_para_compartir(){
        return $this->todos("SELECT u.usu_id, u.usu_nom, u.usu_ape, u.usu_usuario,
                                    (SELECT GROUP_CONCAT(DISTINCT CONCAT(a.area_nom, '~', se.sede_nom) SEPARATOR '|')
                                       FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
                                       INNER JOIN tm_sede se ON se.sede_id = au.sede_id
                                      WHERE au.usu_id = u.usu_id AND au.est = 1) AS lugares
                             FROM tm_usuario u WHERE u.est = 1 ORDER BY u.usu_nom, u.usu_ape");
    }

    public function accesos($area_id, $sede_id){
            return $this->todos("
                SELECT da.acc_id, da.usu_id, da.acc_editar, da.acc_carpeta, da.doca_id, d.doca_titulo, da.fech_crea,
                       TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS nombre, u.usu_usuario, TRIM(CONCAT(c.usu_nom, ' ', c.usu_ape)) AS compartio
                FROM td_documento_acceso da INNER JOIN tm_usuario u ON u.usu_id = da.usu_id AND u.est = 1
                INNER JOIN tm_usuario c ON c.usu_id = da.usu_crea
                LEFT JOIN tm_documento_area d ON d.doca_id = da.doca_id
                WHERE da.area_id = ? AND da.sede_id <=> ? AND da.est = 1 ORDER BY u.usu_nom", array((int)$area_id, self::sede($sede_id)));
        }
        public function acceso($acc_id){ return $this->fila("SELECT * FROM td_documento_acceso WHERE acc_id = ? AND est = 1", array((int)$acc_id)); }
        public function dar_acceso($area_id, $sede_id, $usu_id, $editar, $quien, $carpeta = null, $doca_id = null){
            $f = $this->fila("SELECT acc_id FROM td_documento_acceso WHERE area_id = ? AND sede_id <=> ? AND usu_id = ? AND acc_carpeta <=> ? AND doca_id <=> ? ORDER BY acc_id LIMIT 1",
                             array((int)$area_id, self::sede($sede_id), (int)$usu_id, $carpeta, $doca_id === null ? null : (int)$doca_id));
            if ($f){
                $this->Conexion()->prepare("UPDATE td_documento_acceso SET est = 1, acc_editar = ?, usu_crea = ?, fech_crea = NOW() WHERE acc_id = ?")
                    ->execute(array($editar ? 1 : 0, (int)$quien, (int)$f["acc_id"]));
            } else {
                $this->Conexion()->prepare("INSERT INTO td_documento_acceso (area_id, sede_id, usu_id, acc_carpeta, doca_id, acc_editar, usu_crea) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute(array((int)$area_id, self::sede($sede_id), (int)$usu_id, $carpeta, $doca_id === null ? null : (int)$doca_id, $editar ? 1 : 0, (int)$quien));
            }
        }
        public function quitar_acceso($acc_id){
            $this->Conexion()->prepare("UPDATE td_documento_acceso SET est = 0 WHERE acc_id = ?")->execute(array((int)$acc_id));
        }

        const SQL_DOC = "
            SELECT d.doca_id, d.area_id, d.sede_id, d.doca_titulo, d.doca_descrip, d.doca_carpeta, d.ver_actual, d.fech_crea, d.fech_modi,
                   v.ver_numero, v.fech_crea AS fech_version, v.ver_nota, ar.arch_id, ar.arch_nombre, ar.arch_mime, ar.arch_tamano,
                   TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS autor_version, a.area_nom
            FROM tm_documento_area d
            INNER JOIN tm_area a ON a.area_id = d.area_id
            LEFT JOIN td_documento_version v ON v.ver_id = d.ver_actual
            LEFT JOIN tm_archivo ar ON ar.arch_id = v.arch_id
            LEFT JOIN tm_usuario u ON u.usu_id = v.usu_crea";

        public function lista($area_id, $sede_id){
            return $this->todos(self::SQL_DOC." WHERE d.est = 1 AND d.area_id = ? AND d.sede_id <=> ? ORDER BY d.doca_carpeta, d.doca_titulo",
                                array((int)$area_id, $sede_id === null ? null : (int)$sede_id));
        }

        public function documento($doca_id){
            return $this->fila(self::SQL_DOC." WHERE d.doca_id = ? AND d.est = 1", array((int)$doca_id));
        }

        public function versiones($doca_id){
            return $this->todos("
                SELECT v.ver_id, v.ver_numero, v.ver_nota, v.fech_crea, ar.arch_id, ar.arch_nombre, ar.arch_tamano,
                       TRIM(CONCAT(u.usu_nom, ' ', u.usu_ape)) AS autor
                FROM td_documento_version v INNER JOIN tm_archivo ar ON ar.arch_id = v.arch_id
                INNER JOIN tm_usuario u ON u.usu_id = v.usu_crea
                WHERE v.doca_id = ? AND v.est = 1 ORDER BY v.ver_numero DESC", array((int)$doca_id));
        }

        public function version($ver_id){
            return $this->fila("SELECT v.ver_id, v.doca_id, v.ver_numero, v.arch_id FROM td_documento_version v WHERE v.ver_id = ? AND v.est = 1", array((int)$ver_id));
        }

        /* Documento nuevo con su versión 1; devuelve doca_id */
        public function crear($area_id, $sede_id, $titulo, $carpeta, $descrip, $arch_id, $usu_id){
            $pdo = $this->Conexion();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO tm_documento_area (area_id, sede_id, doca_titulo, doca_descrip, doca_carpeta, usu_crea) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute(array((int)$area_id, $sede_id === null ? null : (int)$sede_id, $titulo, $descrip, $carpeta, (int)$usu_id));
                $id = (int)$pdo->lastInsertId();
                $this->insertar_version($pdo, $id, $arch_id, "Versión inicial", $usu_id);
                $pdo->commit();
                return $id;
            } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
        }

        /* Versión nueva (subida o guardada desde el editor); devuelve su número */
        public function nueva_version($doca_id, $arch_id, $nota, $usu_id){
            $pdo = $this->Conexion();
            $pdo->beginTransaction();
            try {
                $n = $this->insertar_version($pdo, $doca_id, $arch_id, $nota, $usu_id);
                $pdo->commit();
                return $n;
            } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
        }

        private function insertar_version($pdo, $doca_id, $arch_id, $nota, $usu_id){
            /* El número sale de la misma consulta; el índice único (doca_id, ver_numero) impide duplicados */
            $pdo->prepare("INSERT INTO td_documento_version (doca_id, ver_numero, arch_id, ver_nota, usu_crea)
                           SELECT ?, COALESCE(MAX(ver_numero), 0) + 1, ?, ?, ? FROM td_documento_version WHERE doca_id = ?")
                ->execute(array((int)$doca_id, (int)$arch_id, $nota, (int)$usu_id, (int)$doca_id));
            $ver = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE tm_documento_area SET ver_actual = ?, fech_modi = NOW() WHERE doca_id = ?")->execute(array($ver, (int)$doca_id));
            $s = $pdo->prepare("SELECT ver_numero FROM td_documento_version WHERE ver_id = ?");
            $s->execute(array($ver));
            return (int)$s->fetchColumn();
        }

        public function quitar($doca_id){
            $this->Conexion()->prepare("UPDATE tm_documento_area SET est = 0, fech_modi = NOW() WHERE doca_id = ?")->execute(array((int)$doca_id));
        }
    }
