<?php
    require_once("../../config/conexion.php");
    requiere_sesion("vista");
?>
<!DOCTYPE html>
<html lang="es">
    <?php require_once("../MainHead/head.php");?>
    <title>Copeba · Mi perfil</title>
</head>
<body class="with-side-menu">
    <?php require_once("../MainHeader/header.php");?>
    <?php require_once("../MainNav/nav.php");?>

    <div class="page-content">
        <div class="container-fluid cp-perfil">
            <header class="cp-encabezado">
                <div>
                    <small>Sistema Interno · Cooperativa Copeba, R.L.</small>
                    <h1>Mi perfil</h1>
                </div>
                <p class="cp-encabezado-nota">Tus datos, cómo te contactamos y cómo se ve el sistema</p>
            </header>

            <!-- 1. Identidad y foto -->
            <section class="cp-tarjeta cp-panel cp-perfil-seccion">
                <header class="cp-perfil-cab">
                    <span class="cp-perfil-ico"><?php echo icono("perfil", 18); ?></span>
                    <div>
                        <h2>Identidad y foto de perfil</h2>
                        <p>Tu nombre completo y usuario los asigna Informática; aquí cambias tu foto y cómo te saluda el sistema.</p>
                    </div>
                </header>

                <div class="cp-perfil-foto">
                    <span class="cp-avatar cp-avatar-grande" id="pf_avatar" aria-hidden="true"></span>
                    <div class="cp-perfil-foto-txt">
                        <strong>Foto de perfil</strong>
                        <small>Se ve en el menú, en los tickets y en el directorio. JPG o PNG, máx. 2 MB.</small>
                    </div>
                    <div class="cp-perfil-foto-acciones">
                        <button type="button" class="cp-btn cp-btn-borde cp-btn-chico" id="pf_quitar_foto" hidden>Quitar</button>
                        <label class="cp-btn cp-btn-borde cp-btn-chico" for="pf_foto">Cambiar foto</label>
                        <input type="file" id="pf_foto" accept="image/jpeg,image/png" hidden>
                    </div>
                </div>

                <form id="frm_identidad" novalidate>
                    <div class="cp-campos-2">
                        <div class="cp-campo">
                            <span class="cp-etiqueta">Nombre completo</span>
                            <p class="cp-control cp-solo-lectura" id="pf_nombre"></p>
                            <small class="cp-ayuda">Lo cambia Informática. Es el nombre que ven todos en el sistema.</small>
                        </div>
                        <div class="cp-campo">
                            <span class="cp-etiqueta">Usuario de acceso</span>
                            <p class="cp-control cp-solo-lectura cp-mono" id="pf_usuario"></p>
                            <small class="cp-ayuda">Con este usuario entras al sistema. No se puede cambiar aquí.</small>
                        </div>
                    </div>
                    <div class="cp-campo">
                        <label for="pf_nom_pref">¿Cómo prefieres que te salude el sistema?</label>
                        <input class="cp-control" id="pf_nom_pref" name="nom_pref" maxlength="60" placeholder="Ej. Ana">
                        <small class="cp-ayuda">Solo se usa en tu saludo de bienvenida; en tickets, menú y directorio todos ven tu nombre completo.</small>
                    </div>
                    <div class="cp-perfil-pie"><button type="submit" class="cp-btn cp-btn-primario">Guardar identidad</button></div>
                </form>
            </section>

            <!-- 2. Contacto -->
            <section class="cp-tarjeta cp-panel cp-perfil-seccion">
                <header class="cp-perfil-cab">
                    <span class="cp-perfil-ico"><?php echo icono("ticket", 18); ?></span>
                    <div>
                        <h2>Información de contacto</h2>
                        <p>Cómo te contactamos por tus tickets y en incidencias urgentes.</p>
                    </div>
                </header>
                <form id="frm_contacto" novalidate>
                    <div class="cp-campos-3">
                        <div class="cp-campo">
                            <span class="cp-etiqueta">Correo institucional</span>
                            <p class="cp-control cp-solo-lectura cp-mono" id="pf_correo"></p>
                            <small class="cp-ayuda">Lo asigna la cooperativa; ahí llegan los avisos.</small>
                        </div>
                        <div class="cp-campo">
                            <label for="pf_correo_personal">Correo personal</label>
                            <input type="email" class="cp-control" id="pf_correo_personal" name="correo_personal" maxlength="150" placeholder="nombre@correo.com">
                            <small class="cp-ayuda">Respaldo por si no puedes usar el institucional.</small>
                        </div>
                        <div class="cp-campo">
                            <label for="pf_telefono">Teléfono o extensión</label>
                            <input class="cp-control" id="pf_telefono" name="telefono" maxlength="30" placeholder="+502 5555-0000 ext. 12">
                            <small class="cp-ayuda">Para llamarte rápido en una incidencia.</small>
                        </div>
                    </div>
                    <div class="cp-perfil-pie"><button type="submit" class="cp-btn cp-btn-primario">Guardar contacto</button></div>
                </form>
            </section>

            <!-- 3. Apariencia -->
            <section class="cp-tarjeta cp-panel cp-perfil-seccion">
                <header class="cp-perfil-cab">
                    <span class="cp-perfil-ico"><?php echo icono("inicio", 18); ?></span>
                    <div>
                        <h2>Apariencia y pantalla inicial</h2>
                        <p>Modo claro, blanco, oscuro, noche azul, noche morado u océano para descansar la vista, y la pantalla que se abre al entrar.</p>
                    </div>
                </header>
                <form id="frm_apariencia" novalidate>
                    <div class="cp-temas" role="radiogroup" aria-label="Tema">
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="claro">
                            <span class="cp-tema-muestra cp-tema-claro"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo claro</span>
                        </label>
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="blanco">
                            <span class="cp-tema-muestra cp-tema-blanco"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo blanco</span>
                        </label>
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="oscuro">
                            <span class="cp-tema-muestra cp-tema-oscuro"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo oscuro</span>
                        </label>
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="azul">
                            <span class="cp-tema-muestra cp-tema-azul"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo noche azul</span>
                        </label>
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="morado">
                            <span class="cp-tema-muestra cp-tema-morado"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo noche morado</span>
                        </label>
                        <label class="cp-tema">
                            <input type="radio" name="tema" value="oceano">
                            <span class="cp-tema-muestra cp-tema-oceano"><i></i><b></b><b></b><b></b></span>
                            <span class="cp-tema-nombre">Modo océano</span>
                        </label>
                    </div>
                    <div class="cp-campo cp-campo-corto">
                        <label for="pf_inicio">Pantalla al entrar</label>
                        <select class="cp-control" id="pf_inicio" name="inicio"></select>
                    </div>
                    <div class="cp-perfil-pie"><button type="submit" class="cp-btn cp-btn-primario">Guardar apariencia</button></div>
                </form>
            </section>

            <!-- 4. Contraseña -->
            <section class="cp-tarjeta cp-panel cp-perfil-seccion">
                <header class="cp-perfil-cab">
                    <span class="cp-perfil-ico"><?php echo icono("candado", 18); ?></span>
                    <div>
                        <h2>Cambio de contraseña</h2>
                        <p>Usa al menos <?php echo (int)Usuario::PASS_MINIMO; ?> caracteres combinando letras y números.</p>
                    </div>
                </header>
                <form id="frm_pass" autocomplete="off" novalidate>
                    <div class="cp-campos-3">
                        <div class="cp-campo">
                            <label for="pf_pass_actual">Contraseña actual</label>
                            <input type="password" class="cp-control" id="pf_pass_actual" autocomplete="current-password">
                        </div>
                        <div class="cp-campo">
                            <label for="pf_pass_nueva">Nueva contraseña</label>
                            <input type="password" class="cp-control" id="pf_pass_nueva" autocomplete="new-password" placeholder="Mínimo <?php echo (int)Usuario::PASS_MINIMO; ?> caracteres">
                        </div>
                        <div class="cp-campo">
                            <label for="pf_pass_repetir">Confirmar contraseña</label>
                            <input type="password" class="cp-control" id="pf_pass_repetir" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="cp-perfil-pie"><button type="submit" class="cp-btn cp-btn-primario">Actualizar contraseña</button></div>
                </form>
            </section>

            <!-- 5. App en el dispositivo (PWA) -->
            <section class="cp-tarjeta cp-panel cp-perfil-seccion">
                <header class="cp-perfil-cab">
                    <span class="cp-perfil-ico"><?php echo icono("descargar", 18); ?></span>
                    <div>
                        <h2>App en tu computadora o teléfono</h2>
                        <p>Instala el sistema como una app, con su propio icono. Sigue necesitando internet (wifi o datos móviles).</p>
                    </div>
                </header>
                <div class="cp-perfil-pie cp-perfil-app">
                    <small class="cp-ayuda" id="cp_instalar_nota">Si no aparece el botón, abre el sistema en Chrome o Edge.</small>
                    <button type="button" class="cp-btn cp-btn-primario" id="cp_instalar" hidden><?php echo icono("descargar", 16); ?> Descargar app</button>
                </div>
            </section>
        </div>
    </div>

    <?php require_once("../MainJs/js.php");?>
    <script src="mntperfil.js?v=<?php echo filemtime(__DIR__."/mntperfil.js"); ?>" data-pass-minimo="<?php echo (int)Usuario::PASS_MINIMO; ?>"></script>
</body>
</html>
