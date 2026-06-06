<?php
/**
 * INSTALADOR — ejecútalo UNA vez desde el navegador: http://tudominio/install.php
 *
 * 1. Crea las tablas (importa sql/schema.sql).
 * 2. Te deja crear el usuario admin con una contraseña real (hash seguro).
 *
 * ⚠️ BORRA este archivo después de instalar.
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$paso    = $_GET['paso'] ?? '1';
$mensaje = '';
$error   = '';

function ejecutar_schema(PDO $pdo): array
{
    $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
    if ($sql === false) {
        return [false, 'No se encontró sql/schema.sql'];
    }
    try {
        // Ejecutamos todo el script (PDO con emulación permite multi-statement)
        $pdo->exec($sql);
        return [true, 'Tablas creadas correctamente.'];
    } catch (Throwable $e) {
        return [false, 'Error al crear tablas: ' . $e->getMessage()];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'tablas') {
        [$ok, $msg] = ejecutar_schema(db());
        if ($ok) { $mensaje = $msg; $paso = '2'; } else { $error = $msg; }
    }

    if ($accion === 'admin') {
        $u = trim($_POST['usuario'] ?? '');
        $p = $_POST['password'] ?? '';
        $n = trim($_POST['nombre'] ?? '');
        if ($u === '' || strlen($p) < 6) {
            $error = 'Usuario requerido y contraseña de al menos 6 caracteres.';
        } else {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            $stmt = db()->prepare(
                'INSERT INTO usuarios (usuario, password_hash, nombre) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), nombre = VALUES(nombre)'
            );
            $stmt->execute([$u, $hash, $n ?: $u]);
            $mensaje = 'Usuario administrador listo. ¡Ya puedes entrar al panel!';
            $paso = '3';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Instalador · Noche de Museos 2026</title>
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <style>
    body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;}
    .box{width:min(520px,94vw);background:var(--navy-800);border:1px solid var(--line);
         border-radius:18px;padding:32px;box-shadow:var(--shadow);}
    h1{margin:0 0 6px;font-size:1.4rem;} p{color:var(--text-dim);}
    label{display:block;font-size:.82rem;color:var(--text-dim);margin:14px 0 5px;}
    input{width:100%;padding:11px 13px;background:var(--navy-700);color:var(--text);
          border:1px solid var(--line);border-radius:10px;}
    button{margin-top:20px;width:100%;padding:12px;border:none;border-radius:10px;
           background:var(--amber);color:#1a1206;font-weight:700;font-size:1rem;cursor:pointer;}
    .ok{background:rgba(22,163,74,.15);border:1px solid rgba(22,163,74,.4);color:#86efac;
        padding:11px;border-radius:9px;margin:12px 0;}
    .err{background:rgba(220,38,38,.15);border:1px solid rgba(220,38,38,.4);color:#fca5a5;
         padding:11px;border-radius:9px;margin:12px 0;}
    .steps{display:flex;gap:8px;margin-bottom:20px;}
    .steps span{flex:1;height:5px;border-radius:3px;background:var(--navy-600);}
    .steps span.on{background:var(--amber);}
    .warn{font-size:.8rem;color:#fbbf24;margin-top:18px;}
  </style>
</head>
<body>
  <div class="box">
    <div class="steps">
      <span class="<?= $paso>='1'?'on':'' ?>"></span>
      <span class="<?= $paso>='2'?'on':'' ?>"></span>
      <span class="<?= $paso>='3'?'on':'' ?>"></span>
    </div>
    <h1>🌙 Instalador</h1>
    <p>Larga Noche de Museos · La Paz 2026</p>

    <?php if ($mensaje): ?><div class="ok"><?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="err"><?= e($error) ?></div><?php endif; ?>

    <?php if ($paso === '1'): ?>
      <p>Paso 1: crear las tablas en la base de datos <b><?= e(DB_NAME) ?></b>.</p>
      <form method="post">
        <input type="hidden" name="accion" value="tablas">
        <button type="submit">Crear tablas</button>
      </form>

    <?php elseif ($paso === '2'): ?>
      <p>Paso 2 <b>(opcional)</b>: ya existe el usuario <b>admin / admin</b>.
         Puedes <a href="<?= url('admin/login.php') ?>">entrar directo</a>,
         o crear/cambiar tu propio usuario aquí abajo.</p>
      <form method="post">
        <input type="hidden" name="accion" value="admin">
        <label>Usuario</label>
        <input type="text" name="usuario" value="admin" required>
        <label>Nombre (opcional)</label>
        <input type="text" name="nombre" placeholder="Tu nombre">
        <label>Contraseña (mín. 6 caracteres)</label>
        <input type="password" name="password" required minlength="6">
        <button type="submit">Guardar usuario</button>
      </form>

    <?php else: ?>
      <p>✅ Instalación completa.</p>
      <a href="<?= url('admin/login.php') ?>"><button type="button">Ir al panel admin →</button></a>
      <div class="warn">⚠️ IMPORTANTE: borra <b>install.php</b> del servidor por seguridad.</div>
    <?php endif; ?>
  </div>
</body>
</html>
