<?php
/* Catálogo de permisos (pantalla "Permisos", solo Administrador del sistema).
   Cada persona tiene una BASE que viene de su área y función (columna "base"), y en
   td_permiso_usuario solo se guardan las diferencias: 1 = dar, 0 = quitar.
   El Administrador del sistema tiene todo siempre.
   Uso en el código: tiene_permiso("compras_aprobar"). */

const PERMISOS = array(
    /* clave => array(grupo, texto, explicación, de dónde viene la base) */
    "tickets_atender"     => array("Tickets", "Atender tickets", "Ve y gestiona todos los tickets, como Informática.", "Áreas que atienden tickets (Informática)"),
    "reportes_ver"        => array("Tickets", "Ver reportes", "Reportes de actividad y tiempos de atención.", "Responsable de Gerencia y Administración"),
    "compras_ver_todas"   => array("Compras", "Ver todas las solicitudes de compra", "De todas las sedes y áreas. Sin esto, ve las de su sede.", ""),
    "compras_revisar"     => array("Compras", "Dar la revisión técnica", "De las categorías que revisa su área (cómputo: Informática; promocionales: Mercadeo).", "Responsable o Suplente del área que revisa"),
    "compras_aprobar_sede"=> array("Compras", "Aprobar compras pequeñas de su sede", "Como Jefe de Agencia, dentro de los montos. Útil para quien cubre al jefe.", "Responsable o Suplente de Jefatura de Agencia"),
    "compras_aprobar"     => array("Compras", "Aprobar compras (Administración)", "Las que no aprueba el Jefe de Agencia.", ""),
    "compras_gerencia"    => array("Compras", "Aprobar compras grandes (Gerencia)", "Desde el monto configurado.", "Responsable de Gerencia y Administración"),
    "compras_comprar"     => array("Compras", "Realizar las compras", "Registra proveedor, factura y total.", ""),
    "compras_liquidar"    => array("Compras", "Liquidar compras (Contabilidad)", "Último paso de la solicitud.", "Responsable o Suplente de Contabilidad"),
    "viaticos_liquidar"   => array("Compras", "Liquidar viáticos (Contabilidad)", "Para el módulo de viáticos.", ""),
    "documentos_usar"     => array("Documentos", "Usar Documentos de su área", "Ve y sube los documentos de su propia área. Solo los ve su área, salvo que compartan.", ""),
    "bodega_todas"        => array("Bodega", "Manejar todas las bodegas", "Sin esto, maneja solo las de su área en su sede.", ""),
    "mercadeo_gestionar"  => array("Mercadeo", "Gestionar Mercadeo", "Maneja bocinas, carrileras y toldos y atiende las solicitudes a Mercadeo.", "Mercadeo y sus subáreas (Diseño), menos Pasantes"),
    "mercadeo_solicitar"  => array("Mercadeo", "Registrar solicitudes a Mercadeo", "Registra solicitudes y edita las de su agencia mientras no estén confirmadas.", "Atención al Asociado y Mercadeo, menos Pasantes"),
    "mercadeo_aprobar"    => array("Mercadeo", "Aprobar solicitudes a Mercadeo", "Visto bueno del encargado de Mercadeo a todas las solicitudes. En patrocinio, donación y presencia elige con permiso de qué usuario de Gerencia.", "Responsable o Suplente de Mercadeo"),
    "mercadeo_gerencia"   => array("Mercadeo", "Aprobar patrocinio, donación y presencia", "Visto bueno de Administración a las solicitudes que piden patrocinio, donación o presencia. Ve las de todas las agencias.", "Responsable de Gerencia y Administración"),
    "mercadeo_promotor"   => array("Mercadeo", "Agenda de promotor", "Ve las actividades donde lo asignaron como promotor y anota cómo le fue.", "Área Promotores o Puesto con \"Promotor\""),
    "mercadeo_agencia"    => array("Mercadeo", "Ver solicitudes de su agencia", "El Jefe de Agencia ve las solicitudes a Mercadeo de su sede (no las aprueba).", "Responsable o Suplente de Jefatura de Agencia"),
    "bitacora_ver"        => array("Informática", "Ver la bitácora", "Accesos, contraseñas, permisos, bodega y compras.", "Áreas que atienden tickets (Informática)"),
);

/* "La persona u pertenece a Mercadeo o a una de sus subáreas (Diseño)", sin Pasantes.
   Lo usan los permisos de la cuenta y la lista de a quién avisar (models/Mercadeo.php). */
const AREA_MERCADEO = "Mercadeo";
/* Área propia, NO subárea de Mercadeo: una subárea hereda la gestión del equipo y las solicitudes */
const AREA_PROMOTORES = "Promotores";
const SQL_ES_MERCADEO = "EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              LEFT JOIN tm_area ap ON ap.area_id = a.area_padre_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND a.est = 1 AND au.fun_id IN (1, 2, 3)
                AND (a.area_nom = '".AREA_MERCADEO."' OR ap.area_nom = '".AREA_MERCADEO."'))";

/* "La persona u es Responsable o Suplente de Mercadeo" (el encargado; no Diseño): aprueba equipo y promotores */
const SQL_ES_ENCARGADO_MERCADEO = "EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND a.est = 1 AND au.fun_id IN (1, 2) AND a.area_nom = '".AREA_MERCADEO."')";

/* "La persona u es promotor": del área Promotores o con "Promotor" en su Puesto (como Mercadeo::promotores) */
const SQL_ES_PROMOTOR = "EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND a.est = 1 AND (a.area_nom = '".AREA_PROMOTORES."' OR au.au_puesto LIKE '%promotor%'))";

/* "La persona u es de Atención al Asociado", sin Pasantes: registra las solicitudes a Mercadeo */
const AREA_ATENCION = "Atención al Asociado";
const SQL_ES_ATENCION = "EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND a.est = 1 AND au.fun_id IN (1, 2, 3) AND a.area_nom = '".AREA_ATENCION."')";

/* Columnas para calcular la base y los ajustes de la persona "u" (un solo SELECT, sin consultas extra).
   El "?" es el nombre del área de Gerencia (AREA_GERENCIA). */
const SQL_PERMISOS_CUENTA = "
       EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND a.est = 1 AND a.area_atiende = 1) AS atiende,
       EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND au.fun_id = 1 AND a.area_nom = ?) AS responsable_reportes,
       EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND au.fun_id IN (1, 2) AND a.area_nom = 'Jefatura de Agencia') AS jefe_sede,
       EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_categoria_articulo c ON c.area_revisa_id = au.area_id AND c.est = 1
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND au.fun_id IN (1, 2)) AS revisor,
       EXISTS(SELECT 1 FROM td_area_usuario au INNER JOIN tm_area a ON a.area_id = au.area_id
              WHERE au.usu_id = u.usu_id AND au.est = 1 AND au.fun_id IN (1, 2) AND a.area_nom = 'Contabilidad') AS contabilidad,
       EXISTS(SELECT 1 FROM td_documento_acceso da WHERE da.usu_id = u.usu_id AND da.est = 1) AS docs_compartidos,
       ".SQL_ES_MERCADEO." AS mercadeo,
       ".SQL_ES_ATENCION." AS atencion,
       ".SQL_ES_ENCARGADO_MERCADEO." AS encargado_mercadeo,
       ".SQL_ES_PROMOTOR." AS promotor,
       (SELECT GROUP_CONCAT(CONCAT(pu.perm_clave, ':', pu.perm_valor)) FROM td_permiso_usuario pu WHERE pu.usu_id = u.usu_id) AS ajustes";

/* Pasos de compra (Compra::PASOS) => permiso que los hace */
const PERMISO_DE_PASO = array(
    "compra_aprobar" => "compras_aprobar", "compra_gerencia" => "compras_gerencia",
    "compra_comprar" => "compras_comprar", "compra_liquidar" => "compras_liquidar",
    "viatico_liquidar" => "viaticos_liquidar",
);

/* Base de cada permiso según los datos de la cuenta (cuenta_activa / Permiso::personas) */
function permisos_base(array $c){
    return array(
        "tickets_atender"      => !empty($c["atiende"]),
        "reportes_ver"         => !empty($c["responsable_reportes"]),
        "compras_revisar"      => !empty($c["revisor"]),
        "compras_aprobar_sede" => !empty($c["jefe_sede"]),
        "compras_gerencia"     => !empty($c["responsable_reportes"]),
        "compras_liquidar"     => !empty($c["contabilidad"]),
        "bitacora_ver"         => !empty($c["atiende"]),
        "mercadeo_gestionar"   => !empty($c["mercadeo"]),
        "mercadeo_solicitar"   => !empty($c["atencion"]) || !empty($c["mercadeo"]),
        "mercadeo_aprobar"     => !empty($c["encargado_mercadeo"]),
        "mercadeo_promotor"    => !empty($c["promotor"]),
        "mercadeo_agencia"     => !empty($c["jefe_sede"]),
        "mercadeo_gerencia"    => !empty($c["responsable_reportes"]),
    );
}

/* "clave:1,clave:0" -> array(clave => bool) */
function permisos_ajustes($texto){
    $r = array();
    foreach (array_filter(explode(",", (string)$texto)) as $par){
        $p = explode(":", $par);
        if (count($p) === 2 && isset(PERMISOS[$p[0]])){ $r[$p[0]] = $p[1] === "1"; }
    }
    return $r;
}

/* Permisos efectivos (clave => bool) de una cuenta */
function permisos_efectivos(array $c){
    $base = permisos_base($c);
    $aj = permisos_ajustes($c["ajustes"] ?? "");
    $r = array();
    foreach (array_keys(PERMISOS) as $k){ $r[$k] = array_key_exists($k, $aj) ? $aj[$k] : !empty($base[$k]); }
    return $r;
}

/* ¿Interviene en compras (aprobar, revisar, comprar...)? Si no, el menú dice "Mis solicitudes" */
function gestiona_compras(){
    foreach (array("compras_ver_todas", "compras_revisar", "compras_aprobar_sede", "compras_aprobar", "compras_gerencia", "compras_comprar", "compras_liquidar") as $p){
        if (tiene_permiso($p)){ return true; }
    }
    return false;
}

/* Para el menú (call_user_func necesita una función sin argumentos) */
function puede_ver_bitacora(){ return tiene_permiso("bitacora_ver"); }
function gestiona_mercadeo(){ return tiene_permiso("mercadeo_gestionar"); }
/* ¿Entra a Solicitudes a Mercadeo? Quien registra (Atención al Asociado), Mercadeo, quienes aprueban y el Jefe de Agencia */
function entra_mercadeo(){
    foreach (array("mercadeo_solicitar", "mercadeo_gestionar", "mercadeo_aprobar", "mercadeo_agencia", "mercadeo_gerencia") as $p){
        if (tiene_permiso($p)){ return true; }
    }
    return false;
}
/* Agenda de promotores: el promotor ve la suya; Mercadeo (y su encargado), la de todos */
function ve_agenda_promotores(){ return tiene_permiso("mercadeo_promotor") || ve_agenda_de_todos(); }
function ve_agenda_de_todos(){ return gestiona_mercadeo() || tiene_permiso("mercadeo_aprobar") || es_admin(); }
/* Documentos: admin, quien tiene el permiso para su área o alguien a quien otra área le compartió */
function puede_usar_documentos(){
    if (tiene_permiso("documentos_usar")){ return true; }
    $c = cuenta_sesion();
    return $c !== null && (int)($c["docs_compartidos"] ?? 0) === 1;
}

/* ¿La persona en sesión tiene el permiso? */
function tiene_permiso($clave){
    if (usuario_actual_id() === null){ return false; }
    if (es_admin()){ return true; }
    static $ef = null;
    if ($ef === null){
        $c = cuenta_sesion();
        $ef = $c ? permisos_efectivos($c) : array();
    }
    return !empty($ef[$clave]);
}
