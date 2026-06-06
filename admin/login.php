<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (auth_check()) {
    header('Location: ' . url('admin/'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $_POST['usuario'] ?? '';
    $p = $_POST['password'] ?? '';
    if (auth_login($u, $p)) {
        header('Location: ' . url('admin/'));
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acceso · Admin · Noche de Museos</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .login { width:min(380px,92vw); background:var(--navy-800); border:1px solid var(--line);
             border-radius:18px; padding:32px; box-shadow:var(--shadow); }
    .login h1 { margin:0 0 4px; font-size:1.3rem; }
    .login p  { color:var(--text-dim); margin:0 0 22px; font-size:.9rem; }
    .login label { display:block; font-size:.8rem; color:var(--text-dim); margin:12px 0 5px; }
    .login input { width:100%; padding:11px 13px; background:var(--navy-700); color:var(--text);
                   border:1px solid var(--line); border-radius:10px; font-size:.95rem; }
    .login button { width:100%; margin-top:22px; padding:12px; border:none; border-radius:10px;
                    background:var(--amber); color:#1a1206; font-weight:700; font-size:1rem; cursor:pointer; }
    .err { background:rgba(220,38,38,.15); border:1px solid rgba(220,38,38,.4); color:#fca5a5;
           padding:10px 12px; border-radius:9px; font-size:.85rem; margin-bottom:14px; }
    .back { display:block; text-align:center; margin-top:18px; color:var(--text-dim); font-size:.85rem; }
  </style>
</head>
<body>
  <form class="login" method="post">
    <h1>🌙 Panel de Museos</h1>
    <p>Larga Noche de Museos · La Paz 2026</p>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
    <label>Usuario</label>
    <input type="text" name="usuario" autofocus required>
    <label>Contraseña</label>
    <input type="password" name="password" required>
    <button type="submit">Ingresar</button>
    <a class="back" href="<?= url('') ?>">← Volver al mapa público</a>
  </form>
</body>
</html>
