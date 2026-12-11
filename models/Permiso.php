<?php
    /* Permisos personalizados (solo Administrador del sistema). Catálogo y reglas en config/permisos.php. */
    class Permiso extends Conectar{

        /* Todas las personas activas con su base y sus ajustes: UNA consulta para toda la pantalla */
        public function personas(){
            $s = $this->Conexion()->prepare("
                SELECT u.usu_id, u.usu_nom, u.usu_ape, u.usu_usuario, u.rol_id,
                       (SELECT GROUP_CONCAT(DISTINCT CONCAT(a.area_nom, ' · ', se.sede_nom) ORDER BY a.area_nom SEPARATOR ' / ')
                          FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
                          INNER JOIN tm_sede se ON se.sede_id = au.sede_id
                         WHERE au.usu_id = u.usu_id AND au.est = 1) AS areas,
                       ".SQL_PERMISOS_CUENTA."
                FROM tm_usuario u WHERE u.est = 1 ORDER BY u.usu_nom, u.usu_ape");
            $s->execute(array(AREA_GERENCIA));
            return $s->fetchAll(PDO::FETCH_ASSOC);
        }

        /* Catálogo completo para los filtros (una consulta): todas las sedes y áreas activas */
        public function sedes_y_areas(){
            return $this->Conexion()->query("
                SELECT 'sede' AS t, sede_nom AS nom FROM tm_sede WHERE est = 1
                UNION ALL
                SELECT 'area', area_nom FROM tm_area WHERE est = 1
                ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
        }

        public function persona($usu_id){
            $s = $this->Conexion()->prepare("SELECT u.usu_id, u.usu_nom, u.usu_ape, u.usu_usuario, u.rol_id, ".SQL_PERMISOS_CUENTA."
                                             FROM tm_usuario u WHERE u.usu_id = ? AND u.est = 1");
            $s->execute(array(AREA_GERENCIA, (int)$usu_id));
            $f = $s->fetch(PDO::FETCH_ASSOC);
            return $f ?: null;
        }

        /* Guarda los permisos marcados: solo las diferencias con la base; lo igual a la base queda en NULL */
        public function guardar(array $persona, array $marcados, $admin_id){
            $base = permisos_base($persona);
            $antes = permisos_efectivos($persona);
            $pdo = $this->Conexion();
            $s = $pdo->prepare("INSERT INTO td_permiso_usuario (usu_id, perm_clave, perm_valor, usu_crea) VALUES (?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE perm_valor = VALUES(perm_valor), usu_crea = VALUES(usu_crea), fech_crea = NOW()");
            $cambios = array();
            $pdo->beginTransaction();
            try {
                foreach (array_keys(PERMISOS) as $k){
                    $quiere = in_array($k, $marcados, true);
                    $valor = ($quiere === !empty($base[$k])) ? null : ($quiere ? 1 : 0);
                    $s->execute(array((int)$persona["usu_id"], $k, $valor, (int)$admin_id));
                    if ($quiere !== $antes[$k]){ $cambios[] = ($quiere ? "+" : "−").PERMISOS[$k][1]; }
                }
                $pdo->commit();
            } catch (Exception $e){ $pdo->rollBack(); throw $e; }
            return $cambios;
        }
    }
