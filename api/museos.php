<?php
/**
 * API pública (solo lectura) que alimenta el mapa con GeoJSON / JSON.
 *
 *   GET api/museos.php                -> todos los museos activos (JSON)
 *   GET api/museos.php?geojson=1      -> formato GeoJSON para Leaflet
 *   GET api/museos.php?id=5           -> un museo con su galería de fotos
 *   GET api/museos.php?zona=1         -> filtrar por zona
 *   GET api/museos.php?circuito=2     -> filtrar por circuito
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = db();

// ----- Detalle de un museo -----
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare(
        'SELECT m.*, z.nombre AS zona_nombre, z.color AS zona_color,
                c.nombre AS circuito_nombre, c.color AS circuito_color
         FROM museos m
         LEFT JOIN zonas z     ON z.id = m.zona_id
         LEFT JOIN circuitos c ON c.id = m.circuito_id
         WHERE m.id = ? AND m.activo = 1
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $museo = $stmt->fetch();

    if (!$museo) {
        json_out(['error' => 'Museo no encontrado'], 404);
    }

    $fstmt = $pdo->prepare('SELECT archivo, caption FROM fotos WHERE museo_id = ? ORDER BY id');
    $fstmt->execute([$id]);
    $museo['galeria']      = [];
    foreach ($fstmt->fetchAll() as $f) {
        $museo['galeria'][] = [
            'url'     => upload_url($f['archivo'], 'fotos'),
            'caption' => $f['caption'],
        ];
    }
    $museo['panorama_url'] = upload_url($museo['panorama'], 'panoramas');
    $museo['portada_url']  = upload_url($museo['portada'], 'fotos');

    json_out($museo);
}

// ----- Listado (con filtros opcionales) -----
$where  = ['m.activo = 1'];
$params = [];

if (isset($_GET['zona'])) {
    $where[] = 'm.zona_id = ?';
    $params[] = (int) $_GET['zona'];
}
if (isset($_GET['circuito'])) {
    $where[] = 'm.circuito_id = ?';
    $params[] = (int) $_GET['circuito'];
}

$sql = 'SELECT m.id, m.nombre, m.descripcion, m.direccion, m.lat, m.lng,
               m.horario, m.panorama, m.portada, m.zona_id, m.circuito_id,
               z.nombre AS zona_nombre, z.color AS zona_color,
               c.nombre AS circuito_nombre
        FROM museos m
        LEFT JOIN zonas z     ON z.id = m.zona_id
        LEFT JOIN circuitos c ON c.id = m.circuito_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY m.nombre';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ----- Formato GeoJSON para Leaflet -----
if (isset($_GET['geojson'])) {
    $features = [];
    foreach ($rows as $r) {
        $features[] = [
            'type' => 'Feature',
            'geometry' => [
                'type'        => 'Point',
                'coordinates' => [(float) $r['lng'], (float) $r['lat']], // GeoJSON = [lng, lat]
            ],
            'properties' => [
                'id'            => (int) $r['id'],
                'nombre'        => $r['nombre'],
                'direccion'     => $r['direccion'],
                'horario'       => $r['horario'],
                'zona'          => $r['zona_nombre'],
                'color'         => $r['zona_color'] ?: '#2563eb',
                'circuito'      => $r['circuito_nombre'],
                'tiene_360'     => !empty($r['panorama']),
                'portada_url'   => upload_url($r['portada'], 'fotos'),
            ],
        ];
    }
    json_out(['type' => 'FeatureCollection', 'features' => $features]);
}

// ----- JSON plano -----
$out = array_map(function ($r) {
    $r['panorama_url'] = upload_url($r['panorama'], 'panoramas');
    $r['portada_url']  = upload_url($r['portada'], 'fotos');
    $r['tiene_360']    = !empty($r['panorama']);
    return $r;
}, $rows);

json_out($out);
