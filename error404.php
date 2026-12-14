<?php
/* Dirección que no existe (la envía aquí el .htaccess): página 404 con el diseño del sistema */
require_once(__DIR__."/config/conexion.php");
http_response_code(404);
error_pagina(404, "La dirección que escribiste no existe en el sistema. Puede que esté mal escrita o que la pantalla haya cambiado de lugar.");
