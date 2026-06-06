/* =====================================================================
   Noche de Museos La Paz 2026 — app.js (mobile-first)
   Mapas base · Geolocalización · Ruteo OSRM · Visor 360 · Bottom sheets
   ===================================================================== */
(function () {
  'use strict';

  var BASE = window.BASE_URL || '';
  var api  = BASE + '/api/museos.php';
  var $ = function (id) { return document.getElementById(id); };

  /* ---------- Mapas base ---------- */
  var BASEMAPS = {
    oscuro:   { nombre: 'Noche',    url: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',  attr: '&copy; OSM &copy; CARTO', sub: 'abcd', max: 20, swatch: 'https://a.basemaps.cartocdn.com/dark_all/13/2546/3667.png' },
    claro:    { nombre: 'Claro',    url: 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', attr: '&copy; OSM &copy; CARTO', sub: 'abcd', max: 20, swatch: 'https://a.basemaps.cartocdn.com/light_all/13/2546/3667.png' },
    calles:   { nombre: 'Calles',   url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',             attr: '&copy; OpenStreetMap',    sub: 'abc',  max: 19, swatch: 'https://a.tile.openstreetmap.org/13/2546/3667.png' },
    satelite: { nombre: 'Satélite', url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', attr: 'Tiles &copy; Esri', sub: '', max: 19, swatch: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/13/3667/2546' },
    relieve:  { nombre: 'Relieve',  url: 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',               attr: '&copy; OpenTopoMap',      sub: 'abc',  max: 17, swatch: 'https://a.tile.opentopomap.org/13/2546/3667.png' }
  };
  var basemapActual = 'oscuro';

  /* ---------- Mapa ---------- */
  var map = L.map('map', { zoomControl: true, attributionControl: true, tap: true })
             .setView([-16.4990, -68.1335], 14);

  var baseLayer = null;
  function setBasemap(key) {
    var b = BASEMAPS[key]; if (!b) return;
    if (baseLayer) map.removeLayer(baseLayer);
    baseLayer = L.tileLayer(b.url, { attribution: b.attr, maxZoom: b.max, subdomains: b.sub || 'abc' }).addTo(map);
    baseLayer.bringToBack();
    basemapActual = key;
    document.querySelectorAll('.capa-opt').forEach(function (el) { el.classList.toggle('sel', el.dataset.key === key); });
  }
  setBasemap(basemapActual);

  var markersLayer = L.layerGroup().addTo(map);
  var todosMuseos = [];
  var markerPorId = {};

  /* ---------- Iconos ---------- */
  function pinIcon(color, t360) {
    return L.divIcon({ className: '', html: '<div class="marker-pin' + (t360 ? ' has360' : '') + '" style="background:' + (color || '#2563eb') + '"></div>', iconSize: [28,28], iconAnchor: [14,28], popupAnchor: [0,-28] });
  }
  var meIcon = L.divIcon({ className: '', html: '<div class="me-dot"></div>', iconSize: [18,18], iconAnchor: [9,9] });
  function thumbStyle(u) { return u ? ('background-image:url(' + u + ')') : ''; }

  /* ---------- Estado de filtros ---------- */
  var fZona = '', fCirc = '', fTexto = '';

  function aplicarFiltros() {
    var lista = todosMuseos.filter(function (m) {
      if (fZona && String(m.zona_id) !== fZona) return false;
      if (fCirc && String(m.circuito_id) !== fCirc) return false;
      if (fTexto && (m.nombre + ' ' + (m.direccion || '')).toLowerCase().indexOf(fTexto) === -1) return false;
      return true;
    });
    renderLista(lista);
    renderMarcadores(lista);
  }

  /* ---------- Render lista ---------- */
  function renderLista(museos) {
    var lista = $('lista'); lista.innerHTML = '';
    $('contador').textContent = museos.length + ' espacio' + (museos.length === 1 ? '' : 's');
    museos.forEach(function (m) {
      var card = document.createElement('div');
      card.className = 'card';
      card.innerHTML =
        '<div class="thumb" style="' + thumbStyle(m.portada_url) + '">' + (m.portada_url ? '' : '🏛️') + '</div>' +
        '<div class="info"><b>' + esc(m.nombre) + '</b>' +
          '<span>' + esc(m.zona_nombre || '') + (m.horario ? ' · ' + esc(m.horario) : '') + '</span>' +
          '<span>' + esc(m.direccion || '') + '</span>' +
          (m.tiene_360 ? '<span class="badge">360°</span>' : '') + '</div>';
      card.addEventListener('click', function () {
        var mk = markerPorId[m.id];
        if (mk) map.setView(mk.getLatLng(), 17, { animate: true });
        cerrarListaSheet();
        abrirDetalle(m.id);
      });
      lista.appendChild(card);
    });
  }

  /* ---------- Render marcadores ---------- */
  function renderMarcadores(museos) {
    markersLayer.clearLayers(); markerPorId = {};
    museos.forEach(function (m) {
      var mk = L.marker([m.lat, m.lng], { icon: pinIcon(m.zona_color, m.tiene_360) });
      mk.bindPopup('<b>' + esc(m.nombre) + '</b><br>' + esc(m.direccion || '') +
        '<br><a href="#" onclick="window.__verMuseo(' + m.id + ');return false;">Ver detalle →</a>');
      mk.addTo(markersLayer);
      markerPorId[m.id] = mk;
    });
  }

  /* ---------- Chips de zona ---------- */
  function construirChips() {
    var zonas = {};
    todosMuseos.forEach(function (m) { if (m.zona_id) zonas[m.zona_id] = m.zona_nombre; });
    var cont = $('chips-zona'); cont.innerHTML = '';
    var todos = document.createElement('button');
    todos.className = 'chip active'; todos.textContent = 'Todos'; todos.dataset.zona = '';
    cont.appendChild(todos);
    Object.keys(zonas).forEach(function (id) {
      var c = document.createElement('button');
      c.className = 'chip'; c.textContent = zonas[id]; c.dataset.zona = id;
      cont.appendChild(c);
    });
    cont.addEventListener('click', function (ev) {
      var chip = ev.target.closest('.chip'); if (!chip) return;
      cont.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      fZona = chip.dataset.zona; aplicarFiltros();
    });
  }

  /* ---------- Select de circuitos ---------- */
  function construirCircuitos() {
    var circs = {};
    todosMuseos.forEach(function (m) { if (m.circuito_id) circs[m.circuito_id] = m.circuito_nombre; });
    var sel = $('f-circuito'); sel.innerHTML = '<option value="">Todos los circuitos</option>';
    Object.keys(circs).forEach(function (id) {
      var o = document.createElement('option'); o.value = id; o.textContent = circs[id]; sel.appendChild(o);
    });
  }

  /* ========================================================
     GEOLOCALIZACIÓN
     ======================================================== */
  var miUbic = null, meMarker = null, meCirc = null;

  function ubicarme(centrar, luego) {
    if (!navigator.geolocation) { toast('Tu navegador no soporta geolocalización'); return; }
    var btn = $('btn-ubicacion'); btn.classList.add('cargando');
    navigator.geolocation.getCurrentPosition(function (pos) {
      btn.classList.remove('cargando'); btn.classList.add('activo');
      var ll = L.latLng(pos.coords.latitude, pos.coords.longitude); miUbic = ll;
      if (meMarker) meMarker.setLatLng(ll); else meMarker = L.marker(ll, { icon: meIcon, zIndexOffset: 1000 }).addTo(map);
      var acc = pos.coords.accuracy || 50;
      if (meCirc) meCirc.setLatLng(ll).setRadius(acc);
      else meCirc = L.circle(ll, { radius: acc, color: '#22d3ee', fillColor: '#22d3ee', fillOpacity: .12, weight: 1 }).addTo(map);
      if (centrar !== false) map.setView(ll, 16, { animate: true });
      if (luego) luego();
    }, function (err) {
      btn.classList.remove('cargando');
      var msg = 'No se pudo obtener tu ubicación';
      if (err.code === 1) msg = 'Permiso de ubicación denegado';
      else if (err.code === 3) msg = 'Tiempo agotado, intenta otra vez';
      toast(msg);
    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 15000 });
  }

  /* ========================================================
     RUTEO (OSRM)
     ======================================================== */
  var rutaLayer = null;

  function trazarRuta(dLat, dLng, nombre) {
    function ir() {
      mostrarRuta(nombre, 'Calculando…');
      var url = 'https://router.project-osrm.org/route/v1/driving/' +
        miUbic.lng + ',' + miUbic.lat + ';' + dLng + ',' + dLat + '?overview=full&geometries=geojson';
      fetch(url).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.routes || !d.routes.length) throw 0;
        dibujar(d.routes[0].geometry);
        var km = (d.routes[0].distance / 1000).toFixed(1), min = Math.round(d.routes[0].duration / 60);
        mostrarRuta(nombre, '🚗 ' + km + ' km · ' + min + ' min');
      }).catch(function () {
        dibujar({ type: 'LineString', coordinates: [[miUbic.lng, miUbic.lat], [dLng, dLat]] });
        var d2 = (map.distance(miUbic, L.latLng(dLat, dLng)) / 1000).toFixed(1);
        mostrarRuta(nombre, '📏 ' + d2 + ' km en línea recta');
      });
    }
    if (miUbic) ir();
    else { toast('Obteniendo tu ubicación…'); ubicarme(false, ir); }
  }
  function dibujar(geo) {
    if (rutaLayer) { if (rutaLayer._halo) map.removeLayer(rutaLayer._halo); map.removeLayer(rutaLayer); }
    var halo = L.geoJSON(geo, { style: { color: '#f59e0b', weight: 11, opacity: .25 } }).addTo(map);
    rutaLayer = L.geoJSON(geo, { style: { color: '#fbbf24', weight: 5, opacity: .95, lineCap: 'round' } }).addTo(map);
    rutaLayer._halo = halo;
    map.fitBounds(rutaLayer.getBounds(), { padding: [60, 60] });
  }
  function limpiarRuta() {
    if (rutaLayer) { if (rutaLayer._halo) map.removeLayer(rutaLayer._halo); map.removeLayer(rutaLayer); rutaLayer = null; }
    $('ruta-card').classList.remove('show');
  }
  function mostrarRuta(n, s) { $('ruta-dest').textContent = n; $('ruta-stats').textContent = s; $('ruta-card').classList.add('show'); }

  /* ========================================================
     MODAL DETALLE + 360
     ======================================================== */
  var panoViewer = null, museoActual = null;

  function abrirDetalle(id) {
    fetch(api + '?id=' + id).then(function (r) { return r.json(); }).then(function (m) {
      if (m.error) return; museoActual = m;
      $('m-nombre').textContent = m.nombre;
      $('m-desc').textContent = m.descripcion || '';
      var meta = [];
      if (m.zona_nombre) meta.push('<span>📍 <b>' + esc(m.zona_nombre) + '</b></span>');
      if (m.horario) meta.push('<span>🕒 <b>' + esc(m.horario) + '</b></span>');
      if (m.circuito_nombre) meta.push('<span>🎭 ' + esc(m.circuito_nombre) + '</span>');
      if (m.direccion) meta.push('<span>' + esc(m.direccion) + '</span>');
      $('m-meta').innerHTML = meta.join('');
      $('m-ruta').href = 'https://www.google.com/maps/dir/?api=1&destination=' + m.lat + ',' + m.lng;
      var gal = $('m-galeria'); gal.innerHTML = '';
      (m.galeria || []).forEach(function (f) { var i = document.createElement('img'); i.src = f.url; i.alt = f.caption || ''; i.loading = 'lazy'; gal.appendChild(i); });
      if (panoViewer) { panoViewer.destroy(); panoViewer = null; }
      var pe = $('m-pano'), ee = $('m-pano-empty');
      if (m.panorama_url) {
        pe.style.display = 'block'; ee.style.display = 'none';
        panoViewer = pannellum.viewer('m-pano', { type: 'equirectangular', panorama: m.panorama_url, autoLoad: true, autoRotate: -2, showControls: true });
      } else { pe.style.display = 'none'; ee.style.display = 'flex'; }
      $('modal').classList.add('open');
    });
  }
  window.__verMuseo = abrirDetalle;
  function cerrarModal() { $('modal').classList.remove('open'); if (panoViewer) { panoViewer.destroy(); panoViewer = null; } }

  /* ---------- Selector de capas (UI) ---------- */
  function construirCapas() {
    var grid = $('capas-grid'); grid.innerHTML = '';
    Object.keys(BASEMAPS).forEach(function (key) {
      var b = BASEMAPS[key];
      var o = document.createElement('div');
      o.className = 'capa-opt' + (key === basemapActual ? ' sel' : ''); o.dataset.key = key;
      o.innerHTML = '<div class="swatch" style="background-image:url(' + b.swatch + ')"></div><span>' + b.nombre + '</span>';
      o.addEventListener('click', function () { setBasemap(key); cerrarCapas(); });
      grid.appendChild(o);
    });
  }

  /* ---------- Sheets (abrir/cerrar) ---------- */
  function abrirListaSheet()  { $('lista-sheet').classList.add('open'); setNav('nav-lista'); }
  function cerrarListaSheet() { $('lista-sheet').classList.remove('open'); setNav('nav-mapa'); }
  function toggleListaSheet() { $('lista-sheet').classList.contains('open') ? cerrarListaSheet() : abrirListaSheet(); }
  function abrirCapas()  { $('capas-sheet').classList.add('open'); $('capas-bg').classList.add('show'); $('btn-capas').classList.add('activo'); }
  function cerrarCapas() { $('capas-sheet').classList.remove('open'); $('capas-bg').classList.remove('show'); $('btn-capas').classList.remove('activo'); }
  function setNav(id) {
    document.querySelectorAll('.nav-btn').forEach(function (b) { b.classList.toggle('active', b.id === id); });
  }

  /* ---------- Utilidades ---------- */
  var tT = null;
  function toast(msg) { var t = $('toast'); t.textContent = msg; t.classList.add('show'); clearTimeout(tT); tT = setTimeout(function () { t.classList.remove('show'); }, 3200); }
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

  /* ========================================================
     INIT
     ======================================================== */
  construirCapas();

  // Leaflet no debe robar clics de los controles flotantes
  ['map-ctrls', 'capas-sheet', 'ruta-card', 'search-float'].forEach(function (cls) {
    var el = document.querySelector('.' + cls);
    if (el && window.L && L.DomEvent) { L.DomEvent.disableClickPropagation(el); L.DomEvent.disableScrollPropagation(el); }
  });

  fetch(api).then(function (r) { return r.json(); }).then(function (data) {
    todosMuseos = data;
    construirChips();
    construirCircuitos();
    renderLista(data);
    renderMarcadores(data);
  }).catch(function () { $('contador').textContent = 'Error al cargar los museos.'; });

  /* ---------- Eventos: búsqueda ---------- */
  var inp = $('f-buscar'), wrap = inp.closest('.search-wrap');
  inp.addEventListener('input', function () {
    fTexto = this.value.trim().toLowerCase();
    wrap.classList.toggle('has-text', this.value.length > 0);
    aplicarFiltros();
    if (fTexto && !$('lista-sheet').classList.contains('open')) abrirListaSheet();
  });
  $('f-clear').addEventListener('click', function () { inp.value = ''; fTexto = ''; wrap.classList.remove('has-text'); aplicarFiltros(); inp.focus(); });

  $('f-circuito').addEventListener('change', function () { fCirc = this.value; aplicarFiltros(); });

  /* ---------- Modal ---------- */
  $('m-close').addEventListener('click', cerrarModal);
  $('modal').addEventListener('click', function (e) { if (e.target === this) cerrarModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrarModal(); cerrarCapas(); } });
  $('m-ruta-mapa').addEventListener('click', function () {
    if (!museoActual) return; cerrarModal();
    trazarRuta(parseFloat(museoActual.lat), parseFloat(museoActual.lng), museoActual.nombre);
  });

  /* ---------- Controles del mapa ---------- */
  $('btn-ubicacion').addEventListener('click', function () { ubicarme(true); });
  $('btn-capas').addEventListener('click', function () { $('capas-sheet').classList.contains('open') ? cerrarCapas() : abrirCapas(); });
  $('capas-bg').addEventListener('click', cerrarCapas);
  $('ruta-cerrar').addEventListener('click', limpiarRuta);

  /* ---------- Bottom nav ---------- */
  $('nav-mapa').addEventListener('click', function () { cerrarListaSheet(); cerrarCapas(); });
  $('nav-lista').addEventListener('click', toggleListaSheet);
  $('nav-ubicar').addEventListener('click', function () { ubicarme(true); });
  $('nav-capas').addEventListener('click', function () { $('capas-sheet').classList.contains('open') ? cerrarCapas() : abrirCapas(); });

  /* ---------- Arrastrar el handle de la lista para cerrar ---------- */
  (function () {
    var handle = $('lista-handle'), sheet = $('lista-sheet'), startY = 0, dy = 0, dragging = false;
    function start(y) { startY = y; dragging = true; sheet.style.transition = 'none'; }
    function move(y) { if (!dragging) return; dy = Math.max(0, y - startY); sheet.style.transform = 'translateY(' + dy + 'px)'; }
    function end() { if (!dragging) return; dragging = false; sheet.style.transition = ''; sheet.style.transform = ''; if (dy > 90) cerrarListaSheet(); dy = 0; }
    handle.addEventListener('touchstart', function (e) { start(e.touches[0].clientY); }, { passive: true });
    handle.addEventListener('touchmove', function (e) { move(e.touches[0].clientY); }, { passive: true });
    handle.addEventListener('touchend', end);
  })();

  /* ---------- Recalcular mapa al rotar/redimensionar ---------- */
  var rT = null;
  function refrescar() { clearTimeout(rT); rT = setTimeout(function () { map.invalidateSize(); }, 200); }
  window.addEventListener('resize', refrescar);
  window.addEventListener('orientationchange', refrescar);

  /* ---------- Cerrar capas al tocar el mapa ---------- */
  map.on('click', cerrarCapas);
})();
