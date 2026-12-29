<?php
    /* Programación semanal del promotor: se descarga directo en PDF (hoja horizontal), con el formato de
       "Mercadeo: Promoción y Publicidad": de lunes a domingo, una hoja por promotor.
       El promotor descarga la suya; Mercadeo, la de uno o la de todos. */
    require_once("../../config/conexion.php");
    require_once(__DIR__."/../../vendor/autoload.php");
    require_once("../../models/Mercadeo.php");
    requiere_sesion("vista");
    if (!ve_agenda_promotores()){ auth_denegar(403, "vista", "La agenda es de los promotores y de Mercadeo."); }

    /* Semana: de lunes a domingo del día que llega (o de hoy) */
    $dia = DateTime::createFromFormat("!Y-m-d", (string)($_GET["semana"] ?? "")) ?: new DateTime("today");
    $lunes = (clone $dia)->modify("-".((int)$dia->format("N") - 1)." days");
    $domingo = (clone $lunes)->modify("+6 days");

    /* El promotor solo la suya; Mercadeo, la de quien elija (0 = todos) */
    $yo = usuario_actual_id();
    $usu = ve_agenda_de_todos() ? (int)($_GET["usu"] ?? 0) : $yo;

    $m = new Mercadeo();
    $filas = $m->agenda($lunes->format("Y-m-d"), $domingo->format("Y-m-d"), $usu ?: null);
    /* Una hoja por promotor; si pidió a alguien sin actividades, igual sale su hoja vacía */
    $hojas = array();
    foreach ($filas as $f){
        $id = (int)$f["usu_id"];
        if (!isset($hojas[$id])){ $hojas[$id] = array("nombre" => $f["promotor"], "telefono" => $f["usu_telefono"], "dias" => array()); }
        $hojas[$id]["dias"][$f["fech_evento"]][] = $f;
    }
    if (!$hojas && $usu){
        $p = $m->persona_agenda($usu);
        $hojas[$usu] = array("nombre" => $p ? $p["nombre"] : "", "telefono" => $p ? $p["usu_telefono"] : "", "dias" => array());
    }

    $meses = array(1 => "enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre");
    $nombres_dia = array("Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo");
    $mes_l = $meses[(int)$lunes->format("n")]; $mes_d = $meses[(int)$domingo->format("n")];
    if ($lunes->format("Y") !== $domingo->format("Y")){
        $titulo = "Del ".(int)$lunes->format("j")." de ".$mes_l." ".$lunes->format("Y")." al ".(int)$domingo->format("j")." de ".$mes_d." ".$domingo->format("Y").".";
    } elseif ($mes_l !== $mes_d){
        $titulo = "Del ".(int)$lunes->format("j")." de ".$mes_l." al ".(int)$domingo->format("j")." de ".$mes_d." ".$domingo->format("Y").".";
    } else {
        $titulo = "Del ".(int)$lunes->format("j")." al ".(int)$domingo->format("j")." de ".$mes_d." ".$domingo->format("Y").".";
    }
    /* Nombre del archivo sin tildes ni espacios */
    $quien = count($hojas) === 1 ? reset($hojas)["nombre"] : "";
    $quien = trim(preg_replace('/[^A-Za-z0-9]+/', "_", iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", (string)$quien)), "_");
    $archivo = "Programacion_mercadeo_".$lunes->format("Y-m-d").($quien !== "" ? "_".$quien : "").".pdf";
    /* Plantilla de Mercadeo (Plantilla_mercadeo.pdf): mismas medidas, imágenes y letras.
       Medidas en puntos, tomadas de la plantilla (hoja de 892.92 x 609.12). */
    $img = realpath(__DIR__."/../../public/img/mercadeo");
    $fuentes = rtrim((string)(getenv("WINDIR") ?: "C:\\Windows"), "\\/").DIRECTORY_SEPARATOR."Fonts";
    /* Century Gothic y Calibri vienen con Windows; si faltan, se usa Helvetica */
    $letras = array(
        array("Century Gothic", "normal", "GOTHIC.TTF"),
        array("Calibri", "normal", "calibri.ttf"),
        array("Calibri", "bold", "calibrib.ttf"),
    );
    $font_face = "";
    foreach ($letras as $l){
        $ruta = $fuentes.DIRECTORY_SEPARATOR.$l[2];
        if (is_file($ruta)){ $font_face .= "@font-face { font-family: '".$l[0]."'; font-weight: ".$l[1]."; src: url('".str_replace("\\", "/", $ruta)."') format('truetype'); }\n"; }
    }
    ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Programación de mercadeo</title>
    <style>
        <?php echo $font_face; ?>
        @page { margin: 0; }
        body { margin: 0; font-family: Calibri, Helvetica, Arial, sans-serif; color: #000; }
        .hoja { position: relative; width: 892pt; height: 600pt; page-break-after: always; }
        .hoja.ultima { page-break-after: auto; }
        .logo { position: absolute; left: 8.5pt; top: 9pt; width: 140pt; height: 49.4pt; }
        .esquina { position: absolute; left: 820pt; top: -61.3pt; width: 120.6pt; height: 118.5pt; }
        .titulo { position: absolute; left: 160pt; width: 572pt; top: 26pt; text-align: center; font-family: 'Century Gothic', Helvetica, sans-serif; font-size: 14pt; line-height: 1.15; }
        .titulo .fechas { font-size: 12pt; }
        .marca { position: absolute; left: 271.9pt; top: 129.7pt; width: 349.1pt; height: 349.1pt; }
        .tabla { position: absolute; left: 12pt; top: 79.2pt; width: 868.9pt; border-collapse: collapse; table-layout: fixed; }
        .tabla th, .tabla td { border: 0.5pt solid #000; }
        .tabla th { height: 13.4pt; padding: 0; font-size: 11pt; font-weight: bold; text-align: center; vertical-align: middle; }
        .tabla th.azul { background: #0070c0; color: #fff; }
        .tabla th.claro { background: #d9e2f3; color: #000; }
        .tabla th.mie { font-size: 10pt; }
        .tabla td.promotor { height: 14.8pt; padding: 0; text-align: center; vertical-align: middle; font-weight: bold; font-size: 11pt; color: #0070c0; }
        .tabla td.dia { height: 358pt; padding: 4pt 4pt; text-align: center; vertical-align: middle; font-size: 9.5pt; line-height: 1.2; }
        .act { margin: 0 0 12pt; }
        .agencia { display: block; margin-bottom: 8pt; color: #0070c0; font-weight: bold; font-size: 11pt; }
        .rojo { color: #ff0000; font-weight: bold; }
        .nota { display: block; margin-top: 6pt; }
        .pend { display: block; margin-top: 3pt; color: #595959; font-size: 8pt; }
        .libre { color: #0070c0; font-weight: bold; font-size: 11pt; }
        .amarilla { position: absolute; left: 0; top: 575pt; width: 893pt; height: 9pt; background: #ffff00; }
        .verde { position: absolute; left: 0; top: 589.5pt; width: 893pt; height: 20pt; background: #00b050; }
    </style>
</head>
<body>
    <?php
    /* Sin promotor que mostrar, sale la plantilla con la semana y la tabla vacía */
    if (!$hojas){ $hojas[0] = array("nombre" => "", "telefono" => "", "dias" => array()); }
    $n = 0;
    foreach ($hojas as $h) { $n++; ?>
    <div class="hoja<?php echo $n === count($hojas) ? " ultima" : ""; ?>">
        <img class="marca" src="<?php echo e($img.DIRECTORY_SEPARATOR."plantilla-marca-agua.png"); ?>" alt="">
        <img class="logo" src="<?php echo e($img.DIRECTORY_SEPARATOR."plantilla-logo.png"); ?>" alt="Cooperativa Copeba, R.L.">
        <img class="esquina" src="<?php echo e($img.DIRECTORY_SEPARATOR."plantilla-esquina.png"); ?>" alt="">
        <div class="titulo">Mercadeo: Promoción y Publicidad<br><span class="fechas"><?php echo e($titulo); ?></span></div>
        <table class="tabla">
            <tr>
                <?php foreach ($nombres_dia as $i => $nd) { ?><th class="<?php echo ($i % 2 ? "claro" : "azul").($i === 2 ? " mie" : ""); ?>"><?php echo e($nd); ?></th><?php } ?>
            </tr>
            <tr><td class="promotor" colspan="7"><?php echo e($h["nombre"]); ?><?php echo $h["telefono"] ? ", celular: ".e($h["telefono"]) : ""; ?></td></tr>
            <tr>
            <?php for ($i = 0; $i < 7; $i++) {
                $f = (clone $lunes)->modify("+$i days")->format("Y-m-d");
                $acts = $h["dias"][$f] ?? array(); ?>
                <td class="dia">
                <?php if (!$acts && $h["nombre"] !== "") { ?><span class="libre">Sin actividades.</span><?php } ?>
                <?php foreach ($acts as $a) { ?>
                    <div class="act">
                        <?php if ($a["sede_nom"]) { ?><span class="agencia">Agencia <?php echo e(preg_replace('/^Agencia\s+/i', "", $a["sede_nom"])); ?></span><?php } ?>
                        <?php if ($a["hora_evento"]) { ?>Horario: <?php echo e(substr($a["hora_evento"], 0, 5)); ?> h.<br><?php } ?>
                        Actividad: <span class="rojo"><?php echo e($a["smer_titulo"]); ?><?php echo $a["smer_solicitante"] ? ", ".e($a["smer_solicitante"]) : ""; ?>.</span>
                        <?php if ($a["smer_lugar"]) { ?><br>Lugar: <?php echo e($a["smer_lugar"]); ?><?php } ?>
                        <?php if ($a["smer_observacion"]) { ?><span class="nota">“<?php echo e($a["smer_observacion"]); ?>”</span><?php } ?>
                        <?php if (in_array($a["smer_estado"], array("pendiente", "revision"), true)) { ?><span class="pend">(Por confirmar)</span><?php } ?>
                    </div>
                <?php } ?>
                </td>
            <?php } ?>
            </tr>
        </table>
        <div class="amarilla"></div>
        <div class="verde"></div>
    </div>
    <?php } ?>
</body>
</html>
<?php
    /* Convierte la hoja en PDF (tamaño de la plantilla) y la entrega como descarga */
    $cache = sys_get_temp_dir().DIRECTORY_SEPARATOR."copeba_dompdf";
    if (!is_dir($cache)){ @mkdir($cache, 0700, true); }
    $pdf = new \Dompdf\Dompdf(array(
        "chroot" => array_values(array_filter(array($img, is_dir($fuentes) ? $fuentes : null))),
        "fontDir" => $cache, "fontCache" => $cache,
        "isRemoteEnabled" => false, "defaultFont" => "Helvetica",
    ));
    $pdf->loadHtml(ob_get_clean(), "UTF-8");
    $pdf->setPaper(array(0, 0, 892.92, 609.12));
    $pdf->render();
    $pdf->stream($archivo, array("Attachment" => true));
