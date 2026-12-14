/* Bitácora de acciones importantes (solo Informática). Texto siempre con .text(). */
var URL_BIT = '../../controller/bitacora.php?op=';
var lista;

/* Nombre legible de cada acción; las que no estén aquí se muestran tal cual */
var ACCIONES = {
    login_fallido: 'Inicio de sesión fallido', login_bloqueado: 'Acceso bloqueado (muchos intentos)',
    contrasena_creada: 'Contraseña creada', contrasena_cambiada: 'Contraseña cambiada', contrasena_temporal: 'Contraseña temporal generada',
    usuario_creado: 'Usuario creado', usuario_editado: 'Usuario editado', usuario_eliminado: 'Usuario desactivado',
    area_miembro: 'Membresía de área', permisos_cambiados: 'Permisos cambiados', documento_subido: 'Archivo subido', documento_quitado: 'Documento quitado', documento_compartido: 'Documentos compartidos', documento_editado: 'Documento editado', remota_solicitada: 'Conexión remota solicitada', remota_autorizada: 'Conexión remota autorizada', remota_rechazada: 'Conexión remota rechazada', ver_como: 'Ver como', config_compras: 'Configuración de compras',
    bodega_entrada: 'Bodega: ingreso', bodega_salida: 'Bodega: entrega', bodega_traslado: 'Bodega: traslado', bodega_ajuste: 'Bodega: conteo',
    bodega_prestamo: 'Bodega: préstamo', bodega_devolucion: 'Bodega: devolución', activo_creado: 'Activo creado', activo_editado: 'Activo editado',
    activo_baja: 'Activo dado de baja', activo_donado: 'Activo donado',
    compra_solicitada: 'Compra solicitada', compra_reenviada: 'Compra reenviada', compra_regularizada: 'Compra regularizada',
    compra_aprobado: 'Compra aprobada', compra_devuelto: 'Compra devuelta', compra_rechazado: 'Compra rechazada', compra_realizada: 'Compra realizada',
    compra_recibida: 'Compra recibida', compra_liquidada: 'Compra liquidada', compra_cancelada: 'Compra cancelada', compra_opcion: 'Compra: opción o cotización', compra_comentario: 'Compra: comentario',
    mercadeo_solicitada: 'Mercadeo: solicitud', mercadeo_visto: 'Mercadeo: visto bueno', mercadeo_editada: 'Mercadeo: solicitud editada', mercadeo_llamada: 'Mercadeo: solicitante informado', mercadeo_confirmada: 'Mercadeo: confirmada',
    mercadeo_reprogramada: 'Mercadeo: reprogramada', mercadeo_entregada: 'Mercadeo: apoyo entregado', mercadeo_completada: 'Mercadeo: completada',
    mercadeo_en_proceso: 'Mercadeo: trabajo en proceso', mercadeo_rechazada: 'Mercadeo: rechazada', mercadeo_cancelada: 'Mercadeo: cancelada'
};
var GRUPOS = [
    { texto: 'Todo', filtro: null },
    { texto: 'Accesos', filtro: function (b) { return /^(login|contrasena|ver_como)/.test(b.bit_accion); } },
    { texto: 'Usuarios y permisos', filtro: function (b) { return /^(usuario|area|permiso|config)/.test(b.bit_accion); } },
    { texto: 'Bodega', filtro: function (b) { return /^(bodega|activo)/.test(b.bit_accion); } },
    { texto: 'Compras', filtro: function (b) { return /^compra/.test(b.bit_accion); } },
    { texto: 'Mercadeo', filtro: function (b) { return /^mercadeo/.test(b.bit_accion); } },
    { texto: 'Documentos y remota', filtro: function (b) { return /^(documento|remota)/.test(b.bit_accion); } }
];

$(function () {
    lista = Copeba.listado('#lista', {
        id: 'bitacora', titulo: 'Acciones', descripcion: 'Las más recientes primero (máximo 2000 por periodo).',
        pestanas: GRUPOS,
        placeholder: 'Buscar persona, acción o detalle…',
        buscar: function (b) { return [b.persona, b.usu_usuario, ACCIONES[b.bit_accion], b.bit_accion, b.bit_detalle, b.bit_ip, b.actor_real].join(' '); },
        columnas: [
            { titulo: 'Fecha', clase: 'cp-mono', orden: function (b) { return b.fech_crea; }, render: function (b) { return Copeba.fecha(b.fech_crea) + ' ' + Copeba.hora(b.fech_crea); } },
            { titulo: 'Persona', render: function (b) {
                return $('<div>').append($('<span>').text(b.persona || '(sin cuenta)'),
                    $('<small class="cp-suave cp-bloque">').text([b.usu_usuario, b.actor_real ? 'vía "Ver como" de ' + b.actor_real : ''].filter(Boolean).join(' · ')));
            } },
            { titulo: 'Acción', render: function (b) {
                var mal = /fallido|bloqueado|eliminado|baja|rechazado/.test(b.bit_accion);
                return $('<span class="cp-estado">').addClass(mal ? 'cerrado' : 'neutro').text(ACCIONES[b.bit_accion] || b.bit_accion);
            } },
            { titulo: 'Detalle', render: function (b) { return $('<span class="cp-suave">').text(b.bit_detalle || ''); } },
            { titulo: 'IP', clase: 'cp-mono', render: function (b) { return b.bit_ip || ''; } }
        ],
        vacio: 'No hay acciones en este periodo.', total: 'Acciones',
        exportar: { archivo: 'bitacora', campos: [
            { titulo: 'Fecha', valor: function (b) { return b.fech_crea; } },
            { titulo: 'Persona', valor: function (b) { return b.persona; } },
            { titulo: 'Usuario', valor: function (b) { return b.usu_usuario || ''; } },
            { titulo: 'Acción', valor: function (b) { return ACCIONES[b.bit_accion] || b.bit_accion; } },
            { titulo: 'Detalle', valor: function (b) { return b.bit_detalle || ''; } },
            { titulo: 'IP', valor: function (b) { return b.bit_ip || ''; } },
            { titulo: 'Ver como de', valor: function (b) { return b.actor_real || ''; } }
        ] }
    });
    var hoy = new Date(), antes = new Date(Date.now() - 30 * 864e5);
    function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    $('#desde').val(iso(antes)).trigger('cp-fecha');
    $('#hasta').val(iso(hoy)).trigger('cp-fecha');
    $('#desde, #hasta').on('change', cargar);
    cargar();
});

function cargar() {
    lista.cargando();
    $.post(URL_BIT + 'lista', { desde: $('#desde').val(), hasta: $('#hasta').val() }).done(function (r) {
        r = Copeba.leer(r);
        if (!Array.isArray(r)) { Copeba.error((r && r.message) || 'No se pudo cargar la bitácora.'); lista.datos([]); return; }
        lista.datos(r);
    });
}
