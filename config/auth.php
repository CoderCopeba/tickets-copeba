<?php
/*
 * Autenticación y autorización centralizadas.
 * Se carga desde config/conexion.php, así que está disponible en todo el proyecto.
 *
 * Tipo de cuenta (tm_rol):
 *   1 = Colaborador               -> crea tickets y ve/responde los suyos
 *   3 = Administrador del sistema -> todo, incluido mantenimiento de usuarios y áreas
 *
 * El trabajo de cada persona lo define su ÁREA (td_area_usuario), como en Canvas:
 * quien pertenece a un área que atiende tickets (Informática) gestiona tickets.
 *
 * Modo 'ajax'  -> responde 401/403/404 en JSON y termina.
 * Modo 'vista' -> sin sesión redirige al login; sin permiso muestra 403.
 */

const ROL_COLABORADOR = 1;
const ROL_ADMIN       = 3;
const ROLES_VALIDOS   = array(ROL_COLABORADOR, ROL_ADMIN);

function usuario_actual_id(){
    return isset($_SESSION["usu_id"]) ? (int)$_SESSION["usu_id"] : null;
}

function rol_actual(){
    return isset($_SESSION["rol_id"]) ? (int)$_SESSION["rol_id"] : null;
}

function es_admin(){
    return rol_actual() === ROL_ADMIN;
}

/* Gestiona tickets: administrador del sistema o miembro de un área que atiende tickets.
   Se consulta en cada petición (una vez), así un cambio de área aplica de inmediato. */
function es_soporte(){
    return tiene_permiso("tickets_atender");
}

/* Reportes de actividad: administradores del sistema y la Responsable de
   Gerencia y Administración (gerente general). Solo lectura. */
const AREA_GERENCIA = "Gerencia y Administración";
function puede_ver_reportes(){
    return tiene_permiso("reportes_ver");
}

/* Bodega: quien maneja alguna (su área en su sede o designado) o el administrador */
function maneja_bodega(){
    if (usuario_actual_id() === null){ return false; }
    $c = cuenta_sesion();
    return es_admin() || ($c !== null && $c["maneja_bodega"]) || tiene_permiso("bodega_todas");
}

/* Cuenta de la sesión leída de la base UNA vez por petición (tipo, si está activa,
   contraseña temporal, si atiende tickets y si ve reportes): una sola consulta.
   Se relee en cada petición, así un cambio de área o de tipo aplica de inmediato. */
function cuenta_sesion(){
    static $cargada = false, $cuenta = null;
    if (!$cargada){
        $cargada = true;
        if (usuario_actual_id() !== null){
            require_once(__DIR__."/../models/Usuario.php");
            $cuenta = (new Usuario())->cuenta_activa(usuario_actual_id(), AREA_GERENCIA);
        }
    }
    return $cuenta;
}

/* Cómo saludar a la persona: su nombre preferido o, si no tiene, su primer nombre */
function nombre_saludo(){
    $c = cuenta_sesion();
    if ($c !== null && trim((string)$c["usu_nom_pref"]) !== "") { return trim($c["usu_nom_pref"]); }
    return trim(strtok((string)($_SESSION["usu_nom"] ?? ""), " "));
}

/* Tema elegido en "Mi perfil": "claro", "oscuro", "azul", "morado", "oceano" o "blanco" */
function tema_actual(){
    $c = cuenta_sesion();
    return ($c !== null && in_array($c["usu_tema"], array("oscuro", "azul", "morado", "oceano", "blanco"), true)) ? $c["usu_tema"] : "claro";
}

/* URL de la foto de la persona en sesión (o null): lleva la versión para la caché */
/* ¿El tema es oscuro? (activa las reglas comunes html[data-oscuro]) */
function tema_es_oscuro($tema){
    return in_array($tema, array("oscuro", "azul", "morado", "oceano"), true);
}

function foto_actual(){
    $c = cuenta_sesion();
    return ($c !== null && $c["usu_foto"]) ? "../../controller/perfil.php?op=foto&id=".usuario_actual_id()."&v=".$c["usu_foto"] : null;
}

function rol_nombre($rol_id){
    switch ((int)$rol_id){
        case ROL_COLABORADOR: return "Colaborador";
        case ROL_ADMIN:       return "Administrador del sistema";
        default:              return "Desconocido";
    }
}

/* Imagen de avatar por rol (solo existen public/1.jpg y public/2.jpg) */
function rol_imagen($rol_id){
    return ((int)$rol_id === ROL_COLABORADOR) ? "1.jpg" : "2.jpg";
}

/* Escapar texto para HTML */
function e($texto){
    return htmlspecialchars((string)$texto, ENT_QUOTES, "UTF-8");
}

function auth_denegar($codigo, $modo, $mensaje = null){
    if ($modo === "vista"){
        if ($codigo === 401){
            header("Location:".Conectar::ruta()."index.php");
            exit();
        }
        http_response_code($codigo);
        error_pagina($codigo, $mensaje);
        exit();
    }
    http_response_code($codigo);
    header("Content-Type: application/json; charset=utf-8");
    if ($mensaje === null){
        $mensaje = ($codigo === 401) ? "Sesión no iniciada o expirada." : (($codigo === 404) ? "No encontrado." : "No tiene permiso para esta operación.");
    }
    echo json_encode(array("status" => "error", "code" => $codigo, "message" => $mensaje));
    exit();
}

/* Página de error (403/404) con la identidad del sistema: número grande, explicación y salidas claras */
function error_pagina($codigo, $mensaje = null){
    $es404 = ($codigo === 404);
    $titulo = $es404 ? "No encontramos lo que buscas" : "Esta página no es para tu cuenta";
    $texto = $mensaje ?? ($es404 ? "La página o el registro no existe, cambió de lugar o ya fue quitado." : "Tu cuenta no tiene permiso para ver esta página.");
    $ayuda = $es404 ? "Revisa el enlace o vuelve a buscarlo desde el menú."
                    : "Si crees que deberías tener acceso, pide a Informática que revise tus permisos (Administración → Permisos).";
    $oscuro = false;
    try { $oscuro = usuario_actual_id() !== null && tema_es_oscuro(tema_actual()); } catch (Throwable $e){}
    $raiz = Conectar::ruta();
    $logo = $raiz."public/img/copeba/".($oscuro ? "logo-copeba-oscuro.png" : "logo-copeba.png");
    /* Ilustración: candado (403) o carpeta vacía (404) */
    $dibujo = $es404
        ? '<path d="M14 34a6 6 0 0 1 6-6h22l8 8h44a6 6 0 0 1 6 6v46a6 6 0 0 1-6 6H20a6 6 0 0 1-6-6z" fill="var(--suave)" stroke="var(--verde)" stroke-width="3"/><path d="M44 62l20 20M64 62L44 82" stroke="var(--verde)" stroke-width="5" stroke-linecap="round"/>'
        : '<rect x="24" y="50" width="72" height="52" rx="10" fill="var(--suave)" stroke="var(--verde)" stroke-width="3"/><path d="M38 50V38a22 22 0 0 1 44 0v12" fill="none" stroke="var(--verde)" stroke-width="5" stroke-linecap="round"/><circle cx="60" cy="72" r="6" fill="var(--verde)"/><path d="M60 78v10" stroke="var(--verde)" stroke-width="5" stroke-linecap="round"/>';
    echo '<!DOCTYPE html><html lang="es"'.($oscuro ? ' data-oscuro' : '').'><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>'.e($codigo).' · Copeba</title><style>'
       . ':root{--fondo:#f4f6f2;--tarjeta:#fff;--texto:#14231a;--suave-t:#5b6b60;--verde:#0b5d33;--suave:#e3f1e8;--borde:#d9e2db}'
       . 'html[data-oscuro]{--fondo:#0f1513;--tarjeta:#17201c;--texto:#e8efe9;--suave-t:#9db0a3;--verde:#4cc27a;--suave:#1c3326;--borde:#2a3830}'
       . '*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--fondo);color:var(--texto);font:16px/1.55 system-ui,"Segoe UI",sans-serif;padding:24px}'
       . '.caja{width:min(640px,100%);text-align:center}.logo{height:44px;margin-bottom:28px}'
       . '.chip{display:inline-block;font-size:12.5px;font-weight:600;color:var(--verde);background:var(--suave);border-radius:20px;padding:4px 12px;margin-bottom:14px}'
       . '.num{font:800 clamp(88px,18vw,148px)/1 system-ui,sans-serif;color:var(--verde);letter-spacing:-4px;display:flex;align-items:center;justify-content:center;gap:8px}'
       . '.num svg{width:clamp(84px,16vw,128px);height:auto}'
       . 'h1{font-size:clamp(24px,4vw,32px);line-height:1.15;margin:14px 0 10px}p{margin:0 auto;max-width:52ch;color:var(--suave-t)}'
       . '.ayuda{margin-top:22px;padding:14px 16px;border:1px solid var(--borde);border-radius:12px;background:var(--tarjeta);font-size:14px;text-align:left}'
       . '.acc{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:26px}'
       . '.btn{min-height:46px;display:inline-flex;align-items:center;gap:8px;padding:0 20px;border-radius:10px;font:600 15px system-ui,sans-serif;text-decoration:none;cursor:pointer;border:1px solid var(--borde);background:var(--tarjeta);color:var(--texto)}'
       . '.btn.pri{background:var(--verde);border-color:var(--verde);color:#fff}html[data-oscuro] .btn.pri{color:#0f1513}.btn:focus-visible{outline:3px solid var(--verde);outline-offset:2px}'
       . '</style></head><body><main class="caja">'
       . '<img class="logo" src="'.e($logo).'" alt="Copeba, R.L.">'
       . '<div><span class="chip">'.($es404 ? "Error 404 · no encontrado" : "Error 403 · acceso restringido").'</span></div>'
       . '<div class="num" aria-hidden="true">'.($es404 ? '4<svg viewBox="0 0 120 120">'.$dibujo.'</svg>4' : '4<svg viewBox="0 0 120 120">'.$dibujo.'</svg>3').'</div>'
       . '<h1>'.e($titulo).'</h1><p>'.e($texto).'</p>'
       . '<div class="ayuda">'.e($ayuda).'</div>'
       . '<div class="acc"><a class="btn pri" href="'.e($raiz).'view/Home/">← Volver al inicio</a>'
       . '<button type="button" class="btn" onclick="history.length > 1 ? history.back() : location.href=\''.e($raiz).'view/Home/\'">Regresar</button></div>'
       . '</main></body></html>';
}

/* Relee de la base (una vez por petición) el tipo de cuenta y si sigue activa.
   Así un cambio hecho por el administrador aplica sin cerrar sesión, y una
   cuenta desactivada pierde el acceso de inmediato. */
function sesion_actualizar($modo){
    static $hecho = false;
    if ($hecho) { return; }
    $hecho = true;
    $cuenta = cuenta_sesion();
    if ($cuenta === null){
        $_SESSION = array();
        auth_denegar(401, $modo);
    }
    $_SESSION["rol_id"]  = in_array($cuenta["rol_id"], ROLES_VALIDOS, true) ? $cuenta["rol_id"] : ROL_COLABORADOR;
    $_SESSION["usu_nom"] = $cuenta["usu_nom"];
    $_SESSION["usu_ape"] = $cuenta["usu_ape"];

    /* Con contraseña temporal solo se permite la pantalla "Crea tu contraseña"
       (que define PERMITE_PASS_TEMPORAL antes de pedir la sesión).
       En "Ver como" no aplica: quien mira es el administrador. */
    if ((int)$cuenta["usu_pass_temporal"] === 1 && !defined("PERMITE_PASS_TEMPORAL") && !viendo_como()){
        if ($modo === "vista"){
            header("Location:".Conectar::ruta()."view/CambiarPass/");
            exit();
        }
        auth_denegar(403, $modo, "Primero debes crear tu contraseña.");
    }
}

/* ¿La cuenta en sesión tiene todavía una contraseña temporal? */
function pass_temporal_pendiente(){
    $c = cuenta_sesion();
    return $c !== null && (int)$c["usu_pass_temporal"] === 1;
}

function requiere_sesion($modo = "ajax"){
    if (usuario_actual_id() === null || rol_actual() === null){
        auth_denegar(401, $modo);
    }
    sesion_actualizar($modo);
    /* Toda petición AJAX por POST debe traer el token CSRF de la sesión */
    if ($modo === "ajax" && es_post() && !csrf_valido()){
        auth_denegar(403, $modo, "La sesión caducó o la petición no es válida. Recarga la página.");
    }
    /* "Ver como": solo lectura */
    if ($modo === "ajax" && es_post() && viendo_como() && !operacion_de_lectura()){
        auth_denegar(403, $modo, "Estás en modo \"Ver como\" (solo lectura). Vuelve a tu cuenta para hacer cambios.");
    }
    /* Las consultas de solo lectura liberan la sesión en cuanto se validan: PHP bloquea
       el archivo de sesión mientras dura la petición, y sin esto las peticiones de una
       misma pantalla esperan en fila una detrás de otra. $_SESSION se sigue pudiendo leer.
       cuenta.php queda fuera porque "volver" modifica la sesión. */
    if ($modo === "ajax" && operacion_de_lectura() && basename($_SERVER["SCRIPT_NAME"] ?? "") !== "cuenta.php"){
        session_write_close();
    }
}

/* ===== "Ver como" (solo Administrador del sistema, solo lectura) =====
   La sesión toma la identidad de la persona para mostrar exactamente lo que ve,
   y guarda quién es el administrador real para poder volver. */
function viendo_como(){
    return !empty($_SESSION["ver_como_admin"]);
}

function admin_real_id(){
    return viendo_como() ? (int)$_SESSION["ver_como_admin"] : usuario_actual_id();
}

/* Operaciones que solo leen datos: las únicas permitidas mientras se "ve como" */
function operacion_de_lectura(){
    $permitidas = array(
        "ticket.php"  => array("lista", "detalle"),
        "inicio.php"  => array("resumen"),
        "reporte.php" => array("resumen", "inventario"),
        "usuario.php" => array("listar", "mostrar", "combo", "control_listar", "historial"),
        "area.php"    => array("mis_areas", "catalogos", "miembros", "membresias"),
        "cuenta.php"  => array("volver"),
        "tarea.php"   => array("lista", "personas", "detalle"),
        "plan.php"    => array("rango", "equipo_rango", "ver_plan", "tickets", "notas"),
        "perfil.php"  => array("ver", "foto"),
        "bodega.php"  => array("inicio", "bodega", "movimientos", "prestamos", "activos", "donde_hay", "ticket_panel", "acta", "mantenimientos"),
        "compra.php"  => array("inicio", "lista", "detalle", "config", "archivo", "aprobadores"),
        "notificacion.php" => array("resumen"),
        "bitacora.php" => array("lista"),
        "permiso.php" => array("lista"),
        "remota.php" => array("estado"),
        "documento_area.php" => array("inicio", "lista", "versiones", "ver", "accesos"),
        "mercadeo.php" => array("equipo", "sol_inicio", "sol_detalle", "archivo", "agenda"),
    );
    $archivo = basename($_SERVER["SCRIPT_NAME"] ?? "");
    $op = (string)($_GET["op"] ?? "");
    return isset($permitidas[$archivo]) && in_array($op, $permitidas[$archivo], true);
}

function requiere_rol(array $roles, $modo = "ajax"){
    requiere_sesion($modo);
    if (!in_array(rol_actual(), $roles, true)){
        auth_denegar(403, $modo);
    }
}

/* Atender tickets: administrador o miembro de un área que atiende */
function requiere_soporte($modo = "ajax"){
    requiere_sesion($modo);
    if (!es_soporte()){
        auth_denegar(403, $modo);
    }
}

/*
 * Comprueba que el usuario actual puede acceder al ticket:
 * Quien atiende tickets -> cualquiera que exista; el resto -> solo los suyos.
 * $ticket es una instancia del modelo Ticket.
 */
function requiere_acceso_ticket($ticket, $tick_id, $modo = "ajax"){
    requiere_sesion($modo);
    $tick_id = (int)$tick_id;
    $propietario = ($tick_id > 0) ? $ticket->get_ticket_propietario($tick_id) : null;
    if ($propietario === null){
        auth_denegar(404, $modo, "El ticket no existe.");
    }
    if (!es_soporte() && $propietario !== usuario_actual_id()){
        auth_denegar(403, $modo, "No tiene permiso para ver este ticket.");
    }
    return $tick_id;
}
