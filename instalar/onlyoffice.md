# Activar el editor en línea (ONLYOFFICE Docs)

Mientras `ONLYOFFICE_URL` esté vacío en el `.env`, la pantalla **Documentos** funciona igual
(subir, versiones, abrir, descargar) y solo se oculta el botón **Editar en línea**.
No hay que comentar ni descomentar código.

## Probar en una computadora (Docker Desktop)

1. Instalar Docker Desktop (necesita unos 4 GB de RAM libres para ONLYOFFICE).
2. Elegir un secreto largo (por ejemplo, 40 letras y números al azar). **No** subirlo a Git.
3. Arrancar el Document Server (cambiar `SECRETO` por el elegido):
   ```
   docker run -d --name onlyoffice -p 8080:80 --restart unless-stopped -e JWT_SECRET=SECRETO onlyoffice/documentserver
   ```
   La primera vez tarda unos minutos. Está listo cuando http://localhost:8080 muestra la página de bienvenida.
4. En el `.env` del proyecto:
   ```ini
   ONLYOFFICE_URL=http://localhost:8080
   ONLYOFFICE_JWT=SECRETO
   ONLYOFFICE_APP_URL=http://host.docker.internal/tickets-copeba/
   ```
   `ONLYOFFICE_APP_URL` es cómo el contenedor ve a Laragon (no `localhost`, que para él es él mismo).
5. Recargar **Documentos** (Ctrl+F5): aparece **Editar en línea** en Word, Excel y PowerPoint.

## En el servidor (VPS)

- El Document Server va en el mismo VPS o en otro, detrás de HTTPS (por ejemplo `https://docs.copeba.com.gt`).
- `ONLYOFFICE_URL` = esa dirección; `ONLYOFFICE_APP_URL` = la dirección del sistema que el Document Server
  pueda alcanzar (si están en el mismo VPS, puede ser la interna).
- El hosting compartido no sirve para esto: ONLYOFFICE necesita Docker y ~4 GB de RAM.

## Cómo funciona (para revisar seguridad)

- La configuración del editor va firmada con JWT (HS256) usando `ONLYOFFICE_JWT`.
- El Document Server descarga el archivo de `controller/documento_area.php?op=oo_archivo` con una firma que vence en 6 h.
- Al guardar, llama a `op=oo_guardar` (firma + JWT del cuerpo) y el sistema crea una **versión nueva**;
  nunca reemplaza la anterior. Queda en la bitácora como "Documento editado".
