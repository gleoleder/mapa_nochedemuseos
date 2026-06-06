<?php
require_once __DIR__ . '/includes/helpers.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=5">
  <title>XX Larga Noche de Museos · La Paz 2026</title>
  <meta name="description" content="Mapa interactivo de la XX Larga Noche de Museos de La Paz, sábado 13 de junio de 2026. Recorridos 360°, circuitos, rutas y horarios.">
  <meta name="theme-color" content="#0a0f1c">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

  <link rel="preconnect" href="https://unpkg.com">
  <link rel="preconnect" href="https://cdn.jsdelivr.net">

  <!-- Leaflet -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <!-- Pannellum (visor 360) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css">
  <script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>

  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=4">
</head>
<body>
<div class="app">

  <!-- ============ TOPBAR ============ -->
  <header class="topbar">
    <div class="brand">
      <span class="logo">🌙</span>
      <span class="brand-text">
        <b>Noche de Museos</b>
        <small>La Paz · 13 jun 2026</small>
      </span>
    </div>
    <a class="icon-btn admin-link" href="<?= url('admin/') ?>" aria-label="Administración">⚙️</a>
  </header>

  <!-- ============ BÚSQUEDA FLOTANTE (sobre el mapa) ============ -->
  <div class="search-float">
    <div class="search-wrap">
      <span class="search-ico">🔍</span>
      <input type="search" id="f-buscar" placeholder="Buscar museo, dirección…" autocomplete="off">
      <button class="search-clear" id="f-clear" aria-label="Limpiar">✕</button>
    </div>
    <div class="chips" id="chips-zona"></div>
  </div>

  <!-- ============ MAPA ============ -->
  <div class="map-wrap">
    <div id="map"></div>

    <!-- Controles laterales del mapa -->
    <div class="map-ctrls">
      <button class="map-btn" id="btn-capas" aria-label="Cambiar mapa">
        <span class="mb-ico">🗺️</span>
      </button>
      <button class="map-btn primary" id="btn-ubicacion" aria-label="Mi ubicación">
        <span class="mb-ico">📍</span>
      </button>
    </div>

    <!-- Tarjeta de ruta activa -->
    <div class="ruta-card" id="ruta-card">
      <span class="ruta-ico">🧭</span>
      <div class="ruta-info">
        <b id="ruta-dest">—</b>
        <span id="ruta-stats">Calculando…</span>
      </div>
      <button class="ruta-cerrar" id="ruta-cerrar" aria-label="Cancelar ruta">✕</button>
    </div>
  </div>

  <!-- ============ PANEL DE CAPAS (hoja inferior) ============ -->
  <div class="sheet-bg" id="capas-bg"></div>
  <div class="capas-sheet" id="capas-sheet">
    <div class="sheet-handle"></div>
    <h4>Estilo de mapa</h4>
    <div class="capas-grid" id="capas-grid"></div>
  </div>

  <!-- ============ LISTA (bottom sheet deslizable) ============ -->
  <section class="lista-sheet" id="lista-sheet">
    <div class="sheet-handle" id="lista-handle"></div>
    <div class="lista-head">
      <span class="contador" id="contador">Cargando…</span>
      <select id="f-circuito" class="mini-select"><option value="">Todos los circuitos</option></select>
    </div>
    <div class="lista" id="lista"></div>
  </section>

  <!-- ============ BARRA INFERIOR DE NAVEGACIÓN ============ -->
  <nav class="bottom-nav">
    <button class="nav-btn active" id="nav-mapa">
      <span class="nav-ico">🗺️</span><span class="nav-lbl">Mapa</span>
    </button>
    <button class="nav-btn" id="nav-lista">
      <span class="nav-ico">📋</span><span class="nav-lbl">Lista</span>
    </button>
    <button class="nav-btn" id="nav-ubicar">
      <span class="nav-ico">📍</span><span class="nav-lbl">Ubicarme</span>
    </button>
    <button class="nav-btn" id="nav-capas">
      <span class="nav-ico">🎨</span><span class="nav-lbl">Estilo</span>
    </button>
  </nav>
</div>

<!-- ============ MODAL DE DETALLE / VISOR 360 ============ -->
<div class="modal-bg" id="modal">
  <div class="modal">
    <button class="close" id="m-close" aria-label="Cerrar">×</button>
    <div class="pano" id="m-pano"></div>
    <div class="pano-empty" id="m-pano-empty" style="display:none;">
      <span class="pe-ico">🏛️</span>
      <span>Aún no hay imagen 360° de este espacio</span>
    </div>
    <div class="body">
      <h2 id="m-nombre"></h2>
      <div class="meta" id="m-meta"></div>
      <p id="m-desc"></p>
      <div class="acciones-modal">
        <button class="btn-ruta" id="m-ruta-mapa">🧭 Trazar ruta</button>
        <a class="btn-ruta sec" id="m-ruta" target="_blank" rel="noopener">📲 Google Maps</a>
      </div>
      <div class="galeria" id="m-galeria"></div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= url('assets/js/app.js') ?>?v=4"></script>
</body>
</html>
