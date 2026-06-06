# 🌙 XX Larga Noche de Museos — La Paz 2026

Sistema web para **georreferenciar los museos** de la Larga Noche de Museos (sábado **13 de junio de 2026**), con **mapa interactivo**, **fichas por museo** e **imágenes 360°** capturadas con DJI Mini 5 Pro.

- **Visualización pública libre** (cualquiera ve el mapa).
- **Panel admin con login** para crear/editar museos y subir las fotos 360°.

## 🧱 Stack
- **PHP** plano + **MySQL/MariaDB** (pensado para hosting compartido / cPanel).
- **Leaflet + OpenStreetMap/CARTO** para el mapa (gratis, sin API key).
- **Pannellum** para el visor 360° (panorámicas equirectangulares).

---

## 📂 Estructura
```
noche-museos/
├── index.php              ← Mapa público (página principal)
├── install.php            ← Instalador (ejecutar 1 vez, luego BORRAR)
├── api/museos.php         ← API JSON/GeoJSON que alimenta el mapa
├── admin/                 ← Panel protegido (login, alta/edición, eliminar)
├── includes/             ← config, conexión BD, auth, helpers
├── assets/               ← CSS y JS del front
├── uploads/              ← Imágenes subidas (panoramas/ y fotos/)
└── sql/schema.sql        ← Esquema de la base de datos
```

---

## 🚀 Instalación en hosting (cPanel)

1. **Sube** toda la carpeta `noche-museos/` a `public_html/` (o a una subcarpeta).
2. En cPanel → **Bases de datos MySQL**: crea una BD y un usuario, y asígnalo a la BD.
3. Edita **`includes/config.php`** con esos datos:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'tuusuario_noche_museos');
   define('DB_USER', 'tuusuario_admin');
   define('DB_PASS', 'tu_contraseña');
   // Si lo subiste a una subcarpeta:
   define('BASE_URL', '/noche-museos');
   ```
4. Abre en el navegador: **`http://tudominio/install.php`**
   - Paso 1: crea las tablas.
   - Paso 2: crea tu usuario administrador (contraseña real, hash seguro).
5. **Borra `install.php`** del servidor. ⚠️
6. Entra a **`/admin/login.php`** y empieza a cargar museos.

### En local (XAMPP / Laragon)
- Copia la carpeta a `htdocs/`, crea la BD en phpMyAdmin, ajusta `config.php`
  (`DB_USER=root`, `DB_PASS=''`, `BASE_URL='/noche-museos'`) y abre
  `http://localhost/noche-museos/install.php`.

---

## 📸 Imágenes 360° (DJI Mini 5 Pro)
- En el dron, captura una **panorámica esférica (360°)**. El resultado debe ser una
  imagen **equirectangular** (relación 2:1, p. ej. 8000×4000 px).
- En el panel, al crear/editar un museo, súbela en el campo **“Imagen 360°”**.
- Pannellum la mostrará como recorrido inmersivo en la ficha del museo.
- Límite de subida: **25 MB** (ajustable en `config.php` → `MAX_UPLOAD_BYTES`,
  y en el `php.ini` del hosting: `upload_max_filesize` y `post_max_size`).

> Si tu hosting limita las subidas a 2 MB, sube `upload_max_filesize = 30M` y
> `post_max_size = 32M` desde cPanel → *Select PHP Version → Options*, o un
> `.user.ini` en la raíz.

---

## 🗺️ Cómo se usa el mapa
- **Filtros** por zona (Centro, Sopocachi, Miraflores, Sur…) y por circuito.
- **Buscador** por nombre/dirección.
- Click en un museo → ficha con descripción, horario, galería, botón
  **“Cómo llegar”** y, si existe, el **visor 360°**.
- Los marcadores con borde ámbar tienen imagen 360° disponible.

---

## 🔐 Seguridad incluida
- Contraseñas con `password_hash()` (bcrypt).
- Protección **CSRF** en formularios del admin.
- `uploads/` no ejecuta PHP; `includes/` bloqueado al acceso web (`.htaccess`).
- Validación de tipo/tamaño de imágenes por *MIME real*.

---

## 🛠️ Próximos pasos sugeridos
- Galería de varias fotos por museo (la tabla `fotos` ya existe).
- Dibujar las rutas de los circuitos como líneas en el mapa.
- Modo claro/oscuro y compartir ficha por enlace directo (`?id=`).
