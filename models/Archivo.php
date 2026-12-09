<?php
    /* Archivos compartidos (facturas, comprobantes, documentos de área) guardados en la base
       en partes de 512 KB (destino "bd"), para que todos los vean mientras estemos en TiDB.
       Quien llama decide si la persona puede ver el archivo; aquí solo se guarda y se entrega. */
    class Archivo extends Conectar{
        const MAX_BYTES = 5242880;          /* 5 MB: facturas y comprobantes */
        const MAX_DOC = 10485760;           /* 10 MB: documentos de área */
        const PARTE = 524288;               /* 512 KB por fila */
        /* PDF e imágenes: se reconocen por su contenido */
        const TIPOS = array("application/pdf" => "pdf", "image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp");
        /* Documentos de Office/OpenDocument: por extensión, comprobando que el contenido sea de Office (ZIP u OLE) */
        const OFFICE = array(
            "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
            "xlsx" => "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            "pptx" => "application/vnd.openxmlformats-officedocument.presentationml.presentation",
            "odt"  => "application/vnd.oasis.opendocument.text",
            "ods"  => "application/vnd.oasis.opendocument.spreadsheet",
            "odp"  => "application/vnd.oasis.opendocument.presentation",
            "doc"  => "application/msword", "xls" => "application/vnd.ms-excel", "ppt" => "application/vnd.ms-powerpoint",
            "csv"  => "text/csv", "txt" => "text/plain",
        );

        /* Tipo real del archivo: array(mime, extensión) o null si no se acepta */
        public static function tipo($ruta, $nombre, $documentos){
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
            if (isset(self::TIPOS[$mime])){ return array($mime, self::TIPOS[$mime]); }
            if (!$documentos){ return null; }
            $ext = strtolower(pathinfo((string)$nombre, PATHINFO_EXTENSION));
            if (!isset(self::OFFICE[$ext])){ return null; }
            $contenedor = in_array($mime, array("application/zip", "application/octet-stream", "application/x-ole-storage", "application/CDFV2",
                                                "text/plain", "text/csv", "application/csv"), true) || in_array($mime, self::OFFICE, true);
            return $contenedor ? array(self::OFFICE[$ext], $ext) : null;
        }

        /* Valida un elemento de $_FILES. Devuelve null si está bien, o el mensaje de error */
        public static function validar($f, $documentos = false){
            $max = $documentos ? self::MAX_DOC : self::MAX_BYTES;
            if (!is_array($f) || ($f["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE){ return "Adjunta el archivo."; }
            if (in_array($f["error"], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE), true) || (int)$f["size"] > $max){ return "El archivo supera el máximo de ".($max / 1048576)." MB."; }
            if ($f["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($f["tmp_name"])){ return "No se pudo subir el archivo."; }
            if (self::tipo($f["tmp_name"], $f["name"], $documentos) === null){
                return $documentos ? "Tipo no permitido. Se aceptan PDF, imágenes, Word, Excel, PowerPoint y OpenDocument."
                                   : "Solo se aceptan PDF o imágenes (JPG, PNG, WEBP).";
            }
            return null;
        }

        /* Guarda un archivo de $_FILES ya validado; devuelve arch_id */
        public function guardar($f, $usu_id, $documentos = false){
            $t = self::tipo($f["tmp_name"], $f["name"], $documentos);
            return $this->guardar_datos(file_get_contents($f["tmp_name"]), (string)$f["name"], $t[0], $t[1], $usu_id);
        }

        /* Guarda bytes (p. ej. lo que devuelve el editor en línea); devuelve arch_id */
        public function guardar_datos($datos, $nombre_original, $mime, $ext, $usu_id){
            $base = pathinfo(basename(str_replace("\\", "/", (string)$nombre_original)), PATHINFO_FILENAME);
            $base = trim(preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $base)) ?: "archivo";
            $nombre = mb_substr($base, 0, 150).".".$ext;
            $pdo = $this->Conexion();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO tm_archivo (arch_nombre, arch_mime, arch_tamano, arch_sha256, arch_destino, usu_crea) VALUES (?, ?, ?, ?, 'bd', ?)")
                    ->execute(array($nombre, $mime, strlen($datos), hash("sha256", $datos), (int)$usu_id));
                $id = (int)$pdo->lastInsertId();
                $ins = $pdo->prepare("INSERT INTO td_archivo_parte (arch_id, parte_n, parte_datos) VALUES (?, ?, ?)");
                foreach (str_split($datos, self::PARTE) as $n => $parte){
                    $ins->bindValue(1, $id, PDO::PARAM_INT);
                    $ins->bindValue(2, $n, PDO::PARAM_INT);
                    $ins->bindValue(3, $parte, PDO::PARAM_LOB);
                    $ins->execute();
                }
                $pdo->commit();
                return $id;
            } catch (Throwable $e){
                $pdo->rollBack();
                throw $e;
            }
        }

        public function info($arch_id){
            $s = $this->Conexion()->prepare("SELECT arch_id, arch_nombre, arch_mime, arch_tamano FROM tm_archivo WHERE arch_id = ? AND est = 1");
            $s->execute(array((int)$arch_id));
            return $s->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        /* Envía el archivo y termina. PDF, imágenes y texto se abren en el navegador; Office se descarga. */
        public function enviar(array $a, $descargar = null){
            $en_linea = $descargar === null ? (isset(self::TIPOS[$a["arch_mime"]]) || $a["arch_mime"] === "text/plain") : !$descargar;
            header("Content-Type: ".$a["arch_mime"]);
            header("X-Content-Type-Options: nosniff");
            header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
            header("Content-Length: ".(int)$a["arch_tamano"]);
            header("Cache-Control: private, max-age=3600");
            $ascii = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', $a["arch_nombre"]);
            header('Content-Disposition: '.($en_linea ? "inline" : "attachment").'; filename="'.$ascii.'"; filename*=UTF-8\'\''.rawurlencode($a["arch_nombre"]));
            $s = $this->Conexion()->prepare("SELECT parte_datos FROM td_archivo_parte WHERE arch_id = ? ORDER BY parte_n");
            $s->execute(array((int)$a["arch_id"]));
            while (($p = $s->fetchColumn()) !== false){ echo is_resource($p) ? stream_get_contents($p) : $p; }
            exit();
        }
    }
