<?php
/* Integración con ONLYOFFICE Docs (editor de Word, Excel y PowerPoint en el navegador).
   APAGADO mientras ONLYOFFICE_URL esté vacío en el .env: la pantalla Documentos funciona
   igual (subir, versiones, descargar) y solo se oculta el botón "Editar en línea".

   Variables del .env:
     ONLYOFFICE_URL        Dirección del Document Server vista desde el NAVEGADOR (ej. http://localhost:8080)
     ONLYOFFICE_JWT        Secreto compartido (el mismo JWT_SECRET del contenedor de ONLYOFFICE)
     ONLYOFFICE_APP_URL    Dirección de ESTE sistema vista desde el Document Server
                           (en Docker Desktop: http://host.docker.internal/tickets-copeba/). Vacío = la normal.

   Flujo: el navegador carga el editor desde ONLYOFFICE_URL con una configuración firmada (JWT);
   el Document Server descarga el archivo de oo_archivo y, al guardar, llama a oo_guardar, que
   crea una VERSIÓN nueva. Esas dos direcciones no usan sesión: van firmadas con el secreto. */

function oo_activo(){ return trim((string)env_get("ONLYOFFICE_URL", false)) !== "" && trim((string)env_get("ONLYOFFICE_JWT", false)) !== ""; }
function oo_url(){ return rtrim(trim((string)env_get("ONLYOFFICE_URL", false)), "/")."/"; }
function oo_secreto(){ return (string)env_get("ONLYOFFICE_JWT", false); }
function oo_app_url(){
    $u = trim((string)env_get("ONLYOFFICE_APP_URL", false));
    return $u !== "" ? rtrim($u, "/")."/" : Conectar::ruta();
}

/* Formatos que abre el editor: extensión => tipo de editor */
const OO_TIPOS = array(
    "docx" => "word", "doc" => "word", "odt" => "word", "txt" => "word",
    "xlsx" => "cell", "xls" => "cell", "ods" => "cell", "csv" => "cell",
    "pptx" => "slide", "ppt" => "slide", "odp" => "slide",
    "pdf"  => "pdf",
);
/* Los que se pueden EDITAR (los demás solo se ven); los antiguos se ven y se guardan como nuevo formato */
const OO_EDITABLES = array("docx", "xlsx", "pptx", "odt", "ods", "odp", "csv", "txt");

/* ---------- JWT HS256 (lo que pide ONLYOFFICE; sin librerías) ---------- */
function oo_b64($t){ return rtrim(strtr(base64_encode($t), "+/", "-_"), "="); }
function oo_b64d($t){ return base64_decode(strtr($t, "-_", "+/").str_repeat("=", (4 - strlen($t) % 4) % 4)); }
function oo_jwt(array $datos){
    $cab = oo_b64(json_encode(array("alg" => "HS256", "typ" => "JWT")));
    $cuerpo = oo_b64(json_encode($datos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $cab.".".$cuerpo.".".oo_b64(hash_hmac("sha256", $cab.".".$cuerpo, oo_secreto(), true));
}
/* Devuelve el contenido si la firma es válida; si no, null */
function oo_jwt_leer($token){
    $p = explode(".", (string)$token);
    if (count($p) !== 3 || oo_secreto() === ""){ return null; }
    $firma = oo_b64(hash_hmac("sha256", $p[0].".".$p[1], oo_secreto(), true));
    if (!hash_equals($firma, $p[2])){ return null; }
    $d = json_decode(oo_b64d($p[1]), true);
    if (!is_array($d) || (isset($d["exp"]) && $d["exp"] < time())){ return null; }
    return $d;
}

/* Firma corta para las direcciones que llama el Document Server (sin sesión) */
function oo_firma($texto){ return oo_b64(hash_hmac("sha256", $texto, oo_secreto(), true)); }
function oo_firma_ok($texto, $firma){ return oo_secreto() !== "" && hash_equals(oo_firma($texto), (string)$firma); }
