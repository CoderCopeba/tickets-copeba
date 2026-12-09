<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Documentos</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid">
            <header class="cp-encabezado">
                <div>
                    <small>Documentos de tu área · con historial de versiones</small>
                    <h1>Documentos</h1>
                </div>
                <div class="cp-encabezado-acciones">
                    <button type="button" class="cp-btn cp-btn-primario" id="btn_subir" disabled><?php echo icono("mas", 16, 2); ?> Subir documento</button>
                </div>
            </header>

            <div class="cp-dos-paneles ancho-izq">
                <section class="cp-tarjeta cp-permiso-izq">
                    <div class="cp-panel" style="padding-bottom:10px"><h2 class="cp-panel-titulo" style="margin:0">Áreas</h2></div>
                    <ul class="cp-sol-lista" id="espacios"><li class="cp-vacio">Cargando…</li></ul>
                </section>
                <section class="cp-tarjeta cp-panel">
                    <div class="cp-fila-sb" style="display:flex;justify-content:space-between;gap:10px;align-items:center;margin-bottom:10px">
                        <h2 class="cp-panel-titulo" style="margin:0" id="titulo_espacio">Elige un área</h2>
                        <input type="search" class="cp-control" id="buscar" placeholder="Buscar documento o carpeta…" style="max-width:280px" aria-label="Buscar documento">
                    </div>
                    <p class="cp-ayuda-caja" id="aviso_editor" hidden>El editor en línea (Word, Excel, PowerPoint) aún no está activado: por ahora descarga el archivo, edítalo y súbelo como versión nueva.</p>
                    <div id="documentos"><p class="cp-vacio">Elige un área para ver sus documentos.</p></div>
                </section>
            </div>
        </div>
    </div>

    <!-- Subir documento nuevo o versión nueva -->
    <dialog class="cp-dialogo" id="dlg_subir" aria-labelledby="dlg_subir_t">
        <form id="form_subir" method="dialog" novalidate>
            <header><h2 id="dlg_subir_t">Subir documento</h2><p id="dlg_subir_p">PDF, imágenes, Word, Excel, PowerPoint u OpenDocument. Máximo 10 MB.</p></header>
            <div class="cp-dialogo-cuerpo">
                <input type="hidden" name="doca_id" id="sub_doca">
                <div class="cp-campo"><label for="sub_archivo">Archivo</label><input type="file" class="cp-control" id="sub_archivo" name="archivo" required
                    accept=".pdf,.jpg,.jpeg,.png,.webp,.docx,.xlsx,.pptx,.odt,.ods,.odp,.doc,.xls,.ppt,.csv,.txt"></div>
                <div data-solo="nuevo">
                    <div class="cp-campo"><label for="sub_titulo">Título</label><input type="text" class="cp-control" id="sub_titulo" name="titulo" maxlength="200" placeholder="Si lo dejas vacío, se usa el nombre del archivo"></div>
                    <div class="cp-campos-2">
                        <div class="cp-campo"><label for="sub_carpeta">Carpeta (opcional)</label><input type="text" class="cp-control" id="sub_carpeta" name="carpeta" maxlength="80" list="carpetas" placeholder="Ej. Informes, Formatos"></div>
                        <div class="cp-campo"><label for="sub_descrip">Descripción (opcional)</label><input type="text" class="cp-control" id="sub_descrip" name="descrip" maxlength="500"></div>
                    </div>
                </div>
                <div class="cp-campo" data-solo="version" hidden><label for="sub_nota">Qué cambió</label><input type="text" class="cp-control" id="sub_nota" name="nota" maxlength="300" placeholder="Ej. Se actualizaron los montos de diciembre"></div>
            </div>
            <footer>
                <button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cancelar</button>
                <button type="submit" class="cp-btn cp-btn-primario" id="sub_enviar">Subir</button>
            </footer>
        </form>
    </dialog>

    <!-- Historial de versiones -->
    <dialog class="cp-dialogo cp-dialogo-ancho" id="dlg_versiones" aria-labelledby="dlg_ver_t">
        <header><h2 id="dlg_ver_t">Versiones</h2><p>Cada cambio queda guardado; puedes abrir cualquier versión anterior.</p></header>
        <div class="cp-dialogo-cuerpo" id="versiones"></div>
        <footer><button type="button" class="cp-btn cp-btn-borde" data-cerrar>Cerrar</button></footer>
    </dialog>
    <datalist id="carpetas"></datalist>

    <?php require_once("../MainJs/js.php");?>
    <script src="documentos.js?v=<?php echo filemtime(__DIR__."/documentos.js"); ?>"></script>
</body>
</html>
