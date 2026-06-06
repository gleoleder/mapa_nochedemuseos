<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
auth_require();

$pdo = db();
$id  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$error = '';

// Cargar listas para los selects
$zonas     = $pdo->query('SELECT id, nombre FROM zonas ORDER BY orden, nombre')->fetchAll();
$circuitos = $pdo->query('SELECT id, nombre FROM circuitos ORDER BY nombre')->fetchAll();

// Valores por defecto (museo nuevo) — centro de La Paz
$m = [
    'nombre' => '', 'descripcion' => '', 'direccion' => '',
    'zona_id' => '', 'circuito_id' => '',
    'lat' => '-16.4990', 'lng' => '-68.1335',
    'horario' => '', 'telefono' => '', 'sitio_web' => '',
    'panorama' => null, 'portada' => null, 'activo' => 1,
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM museos WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { header('Location: ' . url('admin/')); exit; }
    $m = $found;
}

// ----- Guardar -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Sesión expirada, recarga la página e intenta de nuevo.';
    } else {
        $datos = [
            'nombre'      => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'direccion'   => trim($_POST['direccion'] ?? ''),
            'zona_id'     => $_POST['zona_id']     !== '' ? (int) $_POST['zona_id']     : null,
            'circuito_id' => $_POST['circuito_id'] !== '' ? (int) $_POST['circuito_id'] : null,
            'lat'         => (float) ($_POST['lat'] ?? 0),
            'lng'         => (float) ($_POST['lng'] ?? 0),
            'horario'     => trim($_POST['horario'] ?? ''),
            'telefono'    => trim($_POST['telefono'] ?? ''),
            'sitio_web'   => trim($_POST['sitio_web'] ?? ''),
            'activo'      => isset($_POST['activo']) ? 1 : 0,
        ];

        if ($datos['nombre'] === '') {
            $error = 'El nombre es obligatorio.';
        } elseif ($datos['lat'] == 0 || $datos['lng'] == 0) {
            $error = 'Debes marcar la ubicación en el mapa.';
        } else {
            // Subir panorama 360 (opcional)
            $panorama = $m['panorama'];
            if (!empty($_FILES['panorama']['name'])) {
                $nuevo = guardar_imagen($_FILES['panorama'], UPLOAD_PANORAMAS);
                if ($nuevo) {
                    borrar_imagen($m['panorama'], UPLOAD_PANORAMAS);
                    $panorama = $nuevo;
                } else {
                    $error = 'La imagen 360° no es válida (usa JPG/PNG/WEBP, máx 25 MB).';
                }
            }
            // Subir portada (opcional)
            $portada = $m['portada'];
            if (!$error && !empty($_FILES['portada']['name'])) {
                $nuevo = guardar_imagen($_FILES['portada'], UPLOAD_FOTOS);
                if ($nuevo) {
                    borrar_imagen($m['portada'], UPLOAD_FOTOS);
                    $portada = $nuevo;
                } else {
                    $error = 'La foto de portada no es válida (JPG/PNG/WEBP, máx 25 MB).';
                }
            }

            if (!$error) {
                if ($id) {
                    $sql = 'UPDATE museos SET nombre=?, descripcion=?, direccion=?, zona_id=?,
                            circuito_id=?, lat=?, lng=?, horario=?, telefono=?, sitio_web=?,
                            panorama=?, portada=?, activo=? WHERE id=?';
                    $pdo->prepare($sql)->execute([
                        $datos['nombre'], $datos['descripcion'], $datos['direccion'], $datos['zona_id'],
                        $datos['circuito_id'], $datos['lat'], $datos['lng'], $datos['horario'],
                        $datos['telefono'], $datos['sitio_web'], $panorama, $portada, $datos['activo'], $id,
                    ]);
                } else {
                    $sql = 'INSERT INTO museos (nombre, descripcion, direccion, zona_id, circuito_id,
                            lat, lng, horario, telefono, sitio_web, panorama, portada, activo)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    $pdo->prepare($sql)->execute([
                        $datos['nombre'], $datos['descripcion'], $datos['direccion'], $datos['zona_id'],
                        $datos['circuito_id'], $datos['lat'], $datos['lng'], $datos['horario'],
                        $datos['telefono'], $datos['sitio_web'], $panorama, $portada, $datos['activo'],
                    ]);
                }
                header('Location: ' . url('admin/'));
                exit;
            }
        }
        // Si hubo error, conservamos lo que el usuario escribió
        $m = array_merge($m, $datos);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $id ? 'Editar' : 'Nuevo' ?> museo · Admin</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    .wrap { max-width:760px; margin:0 auto; padding:24px 18px 60px; }
    .wrap h1 { font-size:1.25rem; }
    form.card2 { background:var(--navy-800); border:1px solid var(--line); border-radius:16px; padding:24px; }
    label { display:block; font-size:.82rem; color:var(--text-dim); margin:14px 0 5px; }
    input[type=text], input[type=url], textarea, select {
      width:100%; padding:10px 12px; background:var(--navy-700); color:var(--text);
      border:1px solid var(--line); border-radius:10px; font-size:.92rem; font-family:inherit; }
    textarea { min-height:90px; resize:vertical; }
    .row { display:flex; gap:14px; flex-wrap:wrap; }
    .row > div { flex:1; min-width:160px; }
    #map-pick { height:320px; border-radius:12px; margin-top:6px; border:1px solid var(--line); }
    .hint { font-size:.76rem; color:var(--text-dim); margin-top:4px; }
    .actions { display:flex; gap:12px; margin-top:24px; }
    .btn { background:var(--amber); color:#1a1206; font-weight:700; padding:11px 20px;
           border-radius:10px; border:none; cursor:pointer; font-size:.95rem; text-decoration:none; }
    .btn.sec { background:var(--navy-600); color:var(--text); }
    .err { background:rgba(220,38,38,.15); border:1px solid rgba(220,38,38,.4); color:#fca5a5;
           padding:10px 12px; border-radius:9px; font-size:.85rem; margin-bottom:8px; }
    .preview { max-width:160px; border-radius:8px; margin-top:8px; display:block; }
    .check { display:flex; align-items:center; gap:8px; margin-top:16px; }
    .check input { width:auto; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1><?= $id ? '✏️ Editar museo' : '➕ Nuevo museo' ?></h1>
    <p><a href="<?= url('admin/') ?>" style="color:var(--text-dim)">← Volver al listado</a></p>

    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

    <form class="card2" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <label>Nombre del museo / espacio *</label>
      <input type="text" name="nombre" value="<?= e($m['nombre']) ?>" required>

      <label>Descripción</label>
      <textarea name="descripcion"><?= e($m['descripcion']) ?></textarea>

      <label>Dirección</label>
      <input type="text" name="direccion" value="<?= e($m['direccion']) ?>">

      <div class="row">
        <div>
          <label>Zona / macrodistrito</label>
          <select name="zona_id">
            <option value="">— Sin zona —</option>
            <?php foreach ($zonas as $z): ?>
              <option value="<?= $z['id'] ?>" <?= ((string)$m['zona_id'] === (string)$z['id']) ? 'selected' : '' ?>>
                <?= e($z['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Circuito cultural</label>
          <select name="circuito_id">
            <option value="">— Sin circuito —</option>
            <?php foreach ($circuitos as $c): ?>
              <option value="<?= $c['id'] ?>" <?= ((string)$m['circuito_id'] === (string)$c['id']) ? 'selected' : '' ?>>
                <?= e($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Horario del evento</label>
          <input type="text" name="horario" value="<?= e($m['horario']) ?>" placeholder="18:00 - 00:00">
        </div>
        <div>
          <label>Teléfono</label>
          <input type="text" name="telefono" value="<?= e($m['telefono']) ?>">
        </div>
      </div>

      <label>Sitio web</label>
      <input type="url" name="sitio_web" value="<?= e($m['sitio_web']) ?>" placeholder="https://…">

      <label>Ubicación en el mapa * — haz clic para marcar el punto</label>
      <div id="map-pick"></div>
      <div class="row" style="margin-top:8px;">
        <div>
          <label>Latitud</label>
          <input type="text" id="lat" name="lat" value="<?= e((string)$m['lat']) ?>" readonly>
        </div>
        <div>
          <label>Longitud</label>
          <input type="text" id="lng" name="lng" value="<?= e((string)$m['lng']) ?>" readonly>
        </div>
      </div>

      <label>Imagen 360° (equirectangular del DJI Mini 5 Pro) — JPG, máx 25 MB</label>
      <input type="file" name="panorama" accept="image/jpeg,image/png,image/webp">
      <?php if (!empty($m['panorama'])): ?>
        <span class="hint">Actual: <?= e($m['panorama']) ?> (sube otra para reemplazar)</span>
      <?php endif; ?>

      <label>Foto de portada (plana) — opcional</label>
      <input type="file" name="portada" accept="image/jpeg,image/png,image/webp">
      <?php if (!empty($m['portada'])): ?>
        <img class="preview" src="<?= e(upload_url($m['portada'], 'fotos')) ?>" alt="portada actual">
      <?php endif; ?>

      <div class="check">
        <input type="checkbox" id="activo" name="activo" <?= $m['activo'] ? 'checked' : '' ?>>
        <label for="activo" style="margin:0;">Visible en el mapa público</label>
      </div>

      <div class="actions">
        <button class="btn" type="submit"><?= $id ? 'Guardar cambios' : 'Crear museo' ?></button>
        <a class="btn sec" href="<?= url('admin/') ?>">Cancelar</a>
      </div>
    </form>
  </div>

  <script>
    var lat = parseFloat(document.getElementById('lat').value) || -16.4990;
    var lng = parseFloat(document.getElementById('lng').value) || -68.1335;

    var map = L.map('map-pick').setView([lat, lng], 15);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO', maxZoom: 20, subdomains: 'abcd'
    }).addTo(map);

    var marker = L.marker([lat, lng], { draggable: true }).addTo(map);

    function setCoords(ll) {
      document.getElementById('lat').value = ll.lat.toFixed(7);
      document.getElementById('lng').value = ll.lng.toFixed(7);
    }
    map.on('click', function (e) { marker.setLatLng(e.latlng); setCoords(e.latlng); });
    marker.on('dragend', function () { setCoords(marker.getLatLng()); });
  </script>
</body>
</html>
