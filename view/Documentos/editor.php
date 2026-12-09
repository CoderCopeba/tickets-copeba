<?php
    /* Editor en línea ONLYOFFICE de un documento de área. Abre la versión actual;
       al guardar, el Document Server llama a oo_guardar y se crea una versión nueva. */
    require_once("../../config/conexion.php");
    require_once("../../config/onlyoffice.php");
    require_once("../../models/DocumentoArea.php");
    requiere_sesion("vista");
    if (!oo_activo()){ auth_denegar(404, "vista", "El editor en línea todavía no está activado. Descarga el archivo, edítalo y súbelo como versión nueva."); }

    $docs = new DocumentoArea();
    $d = $docs->documento((int)($_GET["id"] ?? 0));
    if ($d === null){ auth_denegar(404, "vista", "El documento no existe."); }
    $fun = $docs->funcion(usuario_actual_id(), $d["area_id"], $d["sede_id"]);
    if (!es_admin() && $fun === null && !tiene_permiso("reportes_ver")){ auth_denegar(403, "vista", "No tienes acceso a los documentos de esta área."); }
    $ext = strtolower(pathinfo((string)$d["arch_nombre"], PATHINFO_EXTENSION));
    if (!isset(OO_TIPOS[$ext])){ auth_denegar(404, "vista", "Este tipo de archivo no se abre en el editor."); }
    $puede_editar = (es_admin() || ($fun !== null && $fun <= 3)) && in_array($ext, OO_EDITABLES, true) && !viendo_como();

    $yo = usuario_actual_id();
    $exp = time() + 6 * 3600;
    $app = oo_app_url();
    $c = cuenta_sesion();
    $config = array(
        "document" => array(
            "fileType" => $ext,
            "key"      => "copeba-d".(int)$d["doca_id"]."-v".(int)$d["ver_actual"],   /* cambia con cada versión */
            "title"    => $d["doca_titulo"].".".$ext,
            "url"      => $app."controller/documento_area.php?op=oo_archivo&ver=".(int)$d["ver_actual"]."&exp=".$exp."&f=".oo_firma("archivo|".(int)$d["ver_actual"]."|".$exp),
            "permissions" => array("edit" => $puede_editar, "download" => true, "print" => true),
        ),
        "documentType" => OO_TIPOS[$ext],
        "editorConfig" => array(
            "mode"        => $puede_editar ? "edit" : "view",
            "lang"        => "es",
            "callbackUrl" => $app."controller/documento_area.php?op=oo_guardar&doca=".(int)$d["doca_id"]."&usu=".$yo."&f=".oo_firma("guardar|".(int)$d["doca_id"]."|".$yo),
            "user"        => array("id" => (string)$yo, "name" => trim(($c["usu_nom"] ?? "")." ".($c["usu_ape"] ?? ""))),
            "customization" => array("forcesave" => true, "compactHeader" => true, "goback" => array("url" => "../Documentos/", "text" => "Volver a Documentos")),
        ),
        "width" => "100%", "height" => "100%",
    );
    $config["token"] = oo_jwt($config);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($d["doca_titulo"]); ?> · Copeba</title>
    <style>html, body { margin: 0; height: 100%; } #editor { height: 100vh; } .aviso { font: 14px system-ui, sans-serif; padding: 24px; }</style>
</head>
<body>
    <div id="editor"><p class="aviso">Cargando el editor…</p></div>
    <script src="<?php echo e(oo_url()); ?>web-apps/apps/api/documents/api.js"></script>
    <script>
        (function () {
            if (typeof DocsAPI === 'undefined') {
                document.getElementById('editor').innerHTML = '<p class="aviso">No se pudo conectar con el servidor del editor. Avisa a Informática.</p>';
                return;
            }
            new DocsAPI.DocEditor('editor', <?php echo json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>);
        })();
    </script>
</body>
</html>
