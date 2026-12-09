<?php
    /* Documentos por área con versiones (pantalla Documentos).
       Espacio = área + sede (sede NULL si el área no existe por sede).
       Ven: integrantes del espacio, el Administrador del sistema y quien ve reportes (Gerencia).
       Suben y editan: integrantes no pasantes (función 1, 2 o 3). Quitan: Responsable o Suplente.
       Nada se borra: cada cambio es una versión nueva y "quitar" solo lo oculta (est = 0). */
    class DocumentoArea extends Conectar{

        private function todos($sql, array $p = array()){ $s = $this->Conexion()->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
        private function fila($sql, array $p = array()){ $r = $this->todos($sql, $p); return $r ? $r[0] : null; }

        /* Espacios de la persona (con su función) y, si $todos, todos los espacios con integrantes. Una consulta. */
        public function espacios($usu_id, $todos){
            $filas = $this->todos("
                SELECT a.area_id, a.area_nom, IF(a.area_por_sede = 1, au.sede_id, NULL) AS sede_id,
                       IF(a.area_por_sede = 1, se.sede_nom, NULL) AS sede_nom,
                       MIN(IF(au.usu_id = ?, au.fun_id, 99)) AS fun_id
                FROM td_area_usuario au
                INNER JOIN tm_area a ON a.area_id = au.area_id AND a.est = 1
                INNER JOIN tm_sede se ON se.sede_id = au.sede_id
                WHERE au.est = 1 ".($todos ? "" : "AND au.usu_id = ?")."
                GROUP BY a.area_id, a.area_nom, IF(a.area_por_sede = 1, au.sede_id, NULL), IF(a.area_por_sede = 1, se.sede_nom, NULL)
                ORDER BY a.area_nom, sede_nom", $todos ? array((int)$usu_id) : array((int)$usu_id, (int)$usu_id));
            $cuenta = array();
            foreach ($this->todos("SELECT area_id, sede_id, COUNT(*) AS n FROM tm_documento_area WHERE est = 1 GROUP BY area_id, sede_id") as $c){
                $cuenta[$c["area_id"]."-".$c["sede_id"]] = (int)$c["n"];
            }
            foreach ($filas as &$f){
                $f["fun_id"] = (int)$f["fun_id"] === 99 ? null : (int)$f["fun_id"];
                $f["documentos"] = $cuenta[$f["area_id"]."-".$f["sede_id"]] ?? 0;
            }
            return $filas;
        }

        /* Función de la persona en un espacio (1 Responsable … 4 Pasante) o null si no es integrante */
        public function funcion($usu_id, $area_id, $sede_id){
            $f = $this->fila("
                SELECT MIN(au.fun_id) AS fun_id FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
                WHERE au.usu_id = ? AND au.est = 1 AND au.area_id = ? AND (a.area_por_sede = 0 OR au.sede_id <=> ?)",
                array((int)$usu_id, (int)$area_id, $sede_id === null ? null : (int)$sede_id));
            return $f && $f["fun_id"] !== null ? (int)$f["fun_id"] : null;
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
