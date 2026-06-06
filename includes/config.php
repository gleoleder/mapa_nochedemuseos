<?php
/**
 * Configuración global del sistema.
 * AJUSTA estos valores con los datos que te da tu hosting (cPanel > Bases de datos MySQL).
 */

// ----- Base de datos -----
define('DB_HOST', 'localhost');                 // Hostinger usa 'localhost'
define('DB_NAME', 'u991303692_museos');         // Base de datos
define('DB_USER', 'u991303692_museos');         // Usuario de la BD
define('DB_PASS', 'LeoLeder30Lobito30');        // Contraseña de la BD
define('DB_CHARSET', 'utf8mb4');

// ----- Rutas / URL base -----
// Si subes el sitio a una subcarpeta, ponla aquí. Ej: '/noche-museos'
// Si va en la raíz del dominio, déjalo vacío ''.
define('BASE_URL', '');

// ----- Subida de archivos -----
define('UPLOAD_PANORAMAS', __DIR__ . '/../uploads/panoramas/');
define('UPLOAD_FOTOS',     __DIR__ . '/../uploads/fotos/');
define('MAX_UPLOAD_BYTES', 25 * 1024 * 1024); // 25 MB (las 360° del DJI son pesadas)

// ----- Sesión / seguridad -----
define('SESSION_NAME', 'nm_admin');

// Mostrar errores solo en desarrollo. En producción, ponlo en false.
define('DEBUG', true);

if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

date_default_timezone_set('America/La_Paz');
