<?php require_once(__DIR__."/../../config/iconos.php"); ?>
<head lang="es">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
<meta http-equiv="x-ua-compatible" content="ie=edge">
<link rel="icon" type="image/png" href="../../public/img/copeba/distintivo-copeba.png">
<link rel="manifest" href="../../manifest.webmanifest">
<meta name="theme-color" content="#0b4a2b">
<link rel="apple-touch-icon" href="../../public/img/copeba/app-192.png">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<?php if (tema_actual() !== "claro") { ?><script>document.documentElement.setAttribute('data-tema', '<?php echo e(tema_actual()); ?>'); <?php if (tema_es_oscuro(tema_actual())) { ?>document.documentElement.setAttribute('data-oscuro', '');<?php } ?></script><?php } ?>

<link rel="stylesheet" href="../../public/css/separate/vendor/fancybox.min.css">
<link rel="stylesheet" href="../../public/css/separate/pages/activity.min.css">

<link rel="stylesheet" href="../../public/css/lib/summernote/summernote-lite.min.css"/>
<link rel="stylesheet" href="../../public/css/separate/pages/editor.min.css">

<link rel="stylesheet" href="../../public/css/lib/font-awesome/font-awesome.min.css">
<link rel="stylesheet" href="../../public/css/lib/bootstrap/bootstrap.min.css">

<link rel="stylesheet" href="../../public/css/lib/bootstrap-sweetalert/sweetalert.css">
<link rel="stylesheet" href="../../public/css/separate/vendor/sweet-alert-animations.min.css">


<link rel="stylesheet" href="../../public/css/separate/vendor/select2.min.css">

<link rel="stylesheet" href="../../public/css/main.css">
<link rel="stylesheet" href="../../public/css/copeba-app.css?v=<?php echo filemtime(__DIR__."/../../public/css/copeba-app.css"); ?>">
