<?php
    /* Exportar a PDF lo que se ve en una lista (Copeba.listado): el navegador manda los títulos y
       las filas tal como están en pantalla (pestaña, búsqueda y orden) y aquí se arma el PDF.
       No consulta la base: solo da formato a lo que la persona ya está viendo. */
    require_once("../config/conexion.php");
    require_once(__DIR__."/../vendor/autoload.php");

    $op = $_GET["op"] ?? "";
    if ($op !== "pdf" || !es_post()){ auth_denegar(404, "vista"); }
    requiere_sesion("vista");
    if (!csrf_valido()){ auth_denegar(403, "vista", "La sesión caducó. Recarga la página e inténtalo de nuevo."); }
    session_write_close();

    /* Texto limpio y corto */
    function exp_texto($v, $max = 3000){
        $v = is_scalar($v) ? (string)$v : "";
        return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', "", $v)), 0, $max);
    }

    $datos = json_decode((string)($_POST["datos"] ?? ""), true);
    $titulos = is_array($datos["titulos"] ?? null) ? array_slice(array_values($datos["titulos"]), 0, 40) : array();
    $filas = is_array($datos["filas"] ?? null) ? array_slice(array_values($datos["filas"]), 0, 5000) : array();
    if (!$titulos){ auth_denegar(400, "vista", "No hay nada que exportar."); }
    $titulos = array_map("exp_texto", $titulos);
    $titulo = exp_texto($datos["titulo"] ?? "Listado", 150) ?: "Listado";
    $detalle = exp_texto($datos["detalle"] ?? "", 300);
    $archivo = trim(preg_replace('/[^A-Za-z0-9_-]+/', "_", exp_texto($datos["archivo"] ?? "listado", 80)), "_") ?: "listado";
    $ahora = new DateTime("now", new DateTimeZone("America/Guatemala"));
    $archivo .= "_".$ahora->format("Y-m-d").".pdf";
    $logo = realpath(__DIR__."/../public/img/copeba/logo-copeba.png");
    $quien = trim(($_SESSION["usu_nom"] ?? "")." ".($_SESSION["usu_ape"] ?? ""));

    ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 12mm 9mm 14mm; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 7.5pt; color: #1d2433; }
    .cab { width: 100%; border-collapse: collapse; }
    .cab td { border: 0; vertical-align: middle; }
    .cab img { height: 42px; }
    .cab h1 { margin: 0; font-size: 13pt; color: #0b4a2b; }
    .cab p { margin: 2px 0 0; color: #5b6473; font-size: 8pt; }
    .franja { height: 4px; margin: 6px 0 8px; background: #00b050; border-top: 2px solid #ffff00; }
    .lista { width: 100%; border-collapse: collapse; }
    .lista th { background: #0070c0; color: #fff; text-align: left; padding: 4px 3px; font-size: 7.5pt; border: 1px solid #0070c0; }
    .lista td { padding: 3px; border: 1px solid #c9cfd8; vertical-align: top; }
    .lista tr:nth-child(even) td { background: #f2f6fb; }
    .lista thead { display: table-header-group; }
    .lista tr { page-break-inside: avoid; }
    .vacio { padding: 12px; text-align: center; color: #5b6473; }
    .pie { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 7pt; color: #5b6473; }
</style>
</head>
<body>
    <div class="pie">Cooperativa Copeba, R.L. · Generado el <?php echo e($ahora->format("d/m/Y H:i")); ?><?php echo $quien !== "" ? " por ".e($quien) : ""; ?></div>
    <table class="cab"><tr>
        <td style="width:175px"><?php if ($logo) { ?><img src="<?php echo e($logo); ?>" alt="Copeba"><?php } ?></td>
        <td><h1><?php echo e($titulo); ?></h1><?php if ($detalle !== "") { ?><p><?php echo e($detalle); ?></p><?php } ?></td>
        <td style="width:175px;text-align:right"><p><?php echo count($filas); ?> registro<?php echo count($filas) === 1 ? "" : "s"; ?></p></td>
    </tr></table>
    <div class="franja"></div>
    <table class="lista">
        <thead><tr><?php foreach ($titulos as $t) { ?><th><?php echo e($t); ?></th><?php } ?></tr></thead>
        <tbody>
        <?php if (!$filas) { ?>
            <tr><td class="vacio" colspan="<?php echo count($titulos); ?>">No hay registros.</td></tr>
        <?php } foreach ($filas as $f) { $f = is_array($f) ? array_values($f) : array(); ?>
            <tr><?php foreach ($titulos as $i => $t) { ?><td><?php echo nl2br(e(exp_texto($f[$i] ?? ""))); ?></td><?php } ?></tr>
        <?php } ?>
        </tbody>
    </table>
</body>
</html>
<?php
    $pdf = new \Dompdf\Dompdf(array("chroot" => realpath(__DIR__."/../public"), "isRemoteEnabled" => false, "defaultFont" => "Helvetica"));
    $pdf->loadHtml(ob_get_clean(), "UTF-8");
    $pdf->setPaper("letter", count($titulos) > 5 ? "landscape" : "portrait");
    $pdf->render();
    $pdf->stream($archivo, array("Attachment" => true));
