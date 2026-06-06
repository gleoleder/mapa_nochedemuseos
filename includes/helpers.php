<?php
/**
 * Funciones de utilidad compartidas.
 */
require_once __DIR__ . '/config.php';

/** Escapa para imprimir en HTML de forma segura. */
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** URL absoluta dentro del sitio respetando BASE_URL. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Devuelve la URL pública de un archivo subido (o null). */
function upload_url(?string $file, string $tipo = 'panoramas'): ?string
{
    if (!$file) return null;
    return url("uploads/$tipo/" . rawurlencode($file));
}

/**
 * Guarda un archivo subido validando tipo y tamaño.
 * @return string|null  nombre de archivo guardado, o null si falla
 */
function guardar_imagen(array $file, string $destinoDir): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($permitidos[$mime])) {
        return null;
    }

    if (!is_dir($destinoDir)) {
        mkdir($destinoDir, 0775, true);
    }

    $ext    = $permitidos[$mime];
    $nombre = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $ruta   = rtrim($destinoDir, '/\\') . DIRECTORY_SEPARATOR . $nombre;

    if (!move_uploaded_file($file['tmp_name'], $ruta)) {
        return null;
    }
    return $nombre;
}

/** Borra un archivo subido si existe. */
function borrar_imagen(?string $file, string $destinoDir): void
{
    if (!$file) return;
    $ruta = rtrim($destinoDir, '/\\') . DIRECTORY_SEPARATOR . basename($file);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

/** Respuesta JSON estandarizada. */
function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
