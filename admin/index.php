<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
auth_require();

$museos = db()->query(
    'SELECT m.id, m.nombre, m.lat, m.lng, m.activo, m.panorama,
            z.nombre AS zona
     FROM museos m
     LEFT JOIN zonas z ON z.id = m.zona_id
     ORDER BY m.actualizado_en DESC'
)->fetchAll();

$total   = count($museos);
$con360  = count(array_filter($museos, fn($m) => !empty($m['panorama'])));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin · Museos · Noche de Museos 2026</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    .wrap { max-width:1000px; margin:0 auto; padding:24px 18px 60px; }
    .adminbar { display:flex; align-items:center; gap:14px; margin-bottom:24px; }
    .adminbar h1 { font-size:1.25rem; margin:0; }
    .adminbar .sp { margin-left:auto; }
    .stats { display:flex; gap:14px; margin-bottom:22px; flex-wrap:wrap; }
    .stat { background:var(--navy-800); border:1px solid var(--line); border-radius:14px;
            padding:14px 20px; flex:1; min-width:140px; }
    .stat b { display:block; font-size:1.8rem; color:var(--amber); }
    .stat span { color:var(--text-dim); font-size:.82rem; }
    .btn { background:var(--amber); color:#1a1206; font-weight:700; padding:10px 16px;
           border-radius:10px; border:none; cursor:pointer; }
    .btn.sec { background:var(--navy-600); color:var(--text); }
    .btn.danger { background:rgba(220,38,38,.85); color:#fff; }
    table { width:100%; border-collapse:collapse; background:var(--navy-800);
            border:1px solid var(--line); border-radius:14px; overflow:hidden; }
    th, td { padding:11px 14px; text-align:left; border-bottom:1px solid var(--line); font-size:.9rem; }
    th { background:var(--navy-700); color:var(--text-dim); text-transform:uppercase; font-size:.72rem; letter-spacing:.5px; }
    tr:last-child td { border-bottom:none; }
    .tag { font-size:.7rem; padding:2px 8px; border-radius:999px; }
    .tag.on { background:rgba(22,163,74,.25); color:#86efac; }
    .tag.off{ background:rgba(100,116,139,.25); color:#cbd5e1; }
    .tag.p360{ background:var(--amber-600); color:#fff; }
    .acciones { display:flex; gap:8px; }
    .acciones a, .acciones button { font-size:.8rem; padding:6px 11px; border-radius:8px; text-decoration:none; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="adminbar">
      <h1>🌙 Panel de Museos</h1>
      <span class="sp"></span>
      <a class="btn sec" href="<?= url('') ?>" target="_blank">Ver mapa público ↗</a>
      <a class="btn" href="<?= url('admin/museo_form.php') ?>">+ Nuevo museo</a>
      <a class="btn sec" href="<?= url('admin/logout.php') ?>">Salir</a>
    </div>

    <div class="stats">
      <div class="stat"><b><?= $total ?></b><span>Museos registrados</span></div>
      <div class="stat"><b><?= $con360 ?></b><span>Con imagen 360°</span></div>
      <div class="stat"><b><?= $total - $con360 ?></b><span>Pendientes de 360°</span></div>
    </div>

    <table>
      <thead>
        <tr><th>Museo</th><th>Zona</th><th>360°</th><th>Estado</th><th>Acciones</th></tr>
      </thead>
      <tbody>
        <?php foreach ($museos as $m): ?>
        <tr>
          <td><b><?= e($m['nombre']) ?></b></td>
          <td><?= e($m['zona'] ?? '—') ?></td>
          <td><?= $m['panorama'] ? '<span class="tag p360">360°</span>' : '—' ?></td>
          <td><?= $m['activo']
                ? '<span class="tag on">Visible</span>'
                : '<span class="tag off">Oculto</span>' ?></td>
          <td>
            <div class="acciones">
              <a class="btn sec" href="<?= url('admin/museo_form.php?id=' . $m['id']) ?>">Editar</a>
              <form method="post" action="<?= url('admin/museo_eliminar.php') ?>"
                    onsubmit="return confirm('¿Eliminar &quot;<?= e($m['nombre']) ?>&quot; y sus imágenes?');"
                    style="margin:0;">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <button class="btn danger" type="submit">Eliminar</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$museos): ?>
        <tr><td colspan="5" style="text-align:center;color:var(--text-dim);padding:30px;">
          Aún no hay museos. ¡Crea el primero!
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
