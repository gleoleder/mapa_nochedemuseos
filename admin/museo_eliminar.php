<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
auth_require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? null)) {
    header('Location: ' . url('admin/'));
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id) {
    $pdo = db();
    // Recuperar imágenes para borrarlas del disco
    $stmt = $pdo->prepare('SELECT panorama, portada FROM museos WHERE id = ?');
    $stmt->execute([$id]);
    if ($m = $stmt->fetch()) {
        borrar_imagen($m['panorama'], UPLOAD_PANORAMAS);
        borrar_imagen($m['portada'], UPLOAD_FOTOS);
        // Las fotos de galería se borran en cascada en BD; borramos también sus archivos
        $fs = $pdo->prepare('SELECT archivo FROM fotos WHERE museo_id = ?');
        $fs->execute([$id]);
        foreach ($fs->fetchAll() as $f) {
            borrar_imagen($f['archivo'], UPLOAD_FOTOS);
        }
        $pdo->prepare('DELETE FROM museos WHERE id = ?')->execute([$id]);
    }
}

header('Location: ' . url('admin/'));
exit;
