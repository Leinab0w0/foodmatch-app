@extends('layouts.foodmatch')

@section('title', 'FoodMatch · Explorar')

@section('content')
<style>
    /* ===== Estilo y Cuadro ===== */
    .ubipanel{position:fixed;left:12px;right:12px;bottom:16px;z-index:1200;background:#fff;border-radius:16px;padding:16px;box-shadow:0 8px 30px rgba(0,0,0,.25);max-width:420px;margin:0 auto;display:none}
    .ubipanel.on{display:block}
    .ubipanel h3{margin:0 0 4px;font-size:16px}
    .ubipanel p{margin:0 0 10px;font-size:13px;color:#6b6862}
    .ubi-form{display:flex;gap:8px;margin-bottom:8px}
    .ubi-form input{flex:1;padding:10px;border:1px solid #ddd;border-radius:10px;font-size:14px}
    .ubi-form button,.ubi-botones button,.ubi-opcion{font:inherit;cursor:pointer}
    .ubi-form button{padding:10px 14px;border:0;border-radius:10px;background:#e8590c;color:#fff;font-weight:600}
    #ubi-res{margin-bottom:8px}
    .ubi-opcion{display:block;width:100%;text-align:left;padding:10px;margin-bottom:6px;border:1px solid #eee;border-radius:10px;background:#faf8f5;font-size:13px}
    .ubi-botones{display:flex;gap:8px}
    .ubipanel h3, .ubipanel .ubi-form input, .ubipanel .ubi-opcion, .ubipanel .ubi-botones button { color: #2b2622; }
    .ubipanel .ubi-form input { background: #fff; }
    .ubipanel .ubi-form button { color: #fff; }
    .ubipanel p { color: #6b6862; }
    #ubi-res { color: #2b2622 !important; font-size: 13px; }
    .ubipanel .ubi-botones { display: flex !important; gap: 10px; margin-top: 4px; }
    .ubipanel .ubi-botones button {flex: 1 !important; padding: 12px 8px !important; border-radius: 12px !important;font-size: 14px !important; font-weight: 700 !important; cursor: pointer;}
    .ubipanel #ubi-elegir { background: #fff3ec !important; color: #e8590c !important; border: 1.5px solid #e8590c !important; }
    .ubipanel #ubi-cerrar { background: #f1efec !important; color: #6b6862 !important; border: 1.5px solid #e2dfda !important; }
    .ubipanel .ubi-opcion { color: #2b2622 !important; background: #faf8f5 !important; padding: 11px !important; border-radius: 10px !important; }
    /* ===== Explorar: pantalla completa y panel deslizable ===== */
    .app.explorar { height: 100vh; height: 100dvh; padding: 0; }
    .app.explorar .sheet {
        position: absolute; left: 0; right: 0; bottom: 0; top: auto;
        height: calc(100% - 128px);
        padding: 0; display: flex; flex-direction: column;
        z-index: 2; will-change: transform;
    }
    .sheet-head { padding: 12px 18px 10px; cursor: grab; touch-action: none; user-select: none; -webkit-user-select: none; }
    .sheet-head:active { cursor: grabbing; }
    .sheet-titulo { display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 800; }
    .sheet-titulo .cuenta { font-weight: 600; color: var(--sub); font-size: 12.5px; }
    .btn-vista { margin-left: auto; border: 1px solid var(--line); background: var(--card2); border-radius: 18px;
                 padding: 7px 13px; font-size: 12.5px; font-weight: 700; cursor: pointer; font-family: inherit; color: var(--ink); }
    .sheet-body { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 0 16px; -webkit-overflow-scrolling: touch; }
    .sheet-body .fin { height: var(--tab-h, 76px); }

    .fab { position: absolute; right: 14px; top: -58px; width: 46px; height: 46px; border-radius: 50%;
           border: 1px solid var(--line); background: rgba(22,18,52,.92); backdrop-filter: blur(12px);
           box-shadow: 0 8px 22px rgba(0,0,0,.5); font-size: 19px; cursor: pointer; transition: opacity .2s; }
    .app.explorar .sheet.lleno .fab { opacity: 0; pointer-events: none; }

    .app.explorar .leaflet-top { top: 112px; }
    .toast { position: absolute; left: 14px; right: 14px; top: 116px; z-index: 4; background: rgba(255,107,107,.95); color: #fff;
             border-radius: 14px; padding: 11px 15px; font-size: 13px; font-weight: 600; line-height: 1.4; display: none;
             box-shadow: 0 10px 28px rgba(0,0,0,.5); }
    .toast.on { display: block; }

    .pin-fm { position: relative; width: 30px; height: 30px; }
    .pin-fm i { position: absolute; inset: 0; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); border: 2.5px solid #fff;
                box-shadow: 0 0 0 4px rgba(255,255,255,.12), 0 6px 14px rgba(0,0,0,.55); }
    .pin-fm span { position: absolute; inset: 0; display: grid; place-items: center; font-size: 13px; z-index: 1; padding-bottom: 3px; }
    
    /* ===== Panel de ruta dentro de la app ===== */
    .rutapanel { position: absolute; left: 14px; right: 14px; top: 116px; z-index: 5; display: none;
                 background: rgba(22,18,52,.96); backdrop-filter: blur(12px); border: 1px solid var(--line);
                 border-radius: 18px; padding: 12px 14px; box-shadow: 0 10px 28px rgba(0,0,0,.5);
                 max-height: 55vh; overflow-y: auto; }
    .rp-head { display: flex; align-items: center; gap: 8px; font-size: 15px; }
    .rp-head b { flex: 1; min-width: 0; }
    .rp-head button { border: 0; background: transparent; color: var(--ink); font-size: 18px; cursor: pointer; }
    .rp-modos { display: flex; gap: 6px; margin: 10px 0 8px; }
    .rp-modos button { flex: 1; border: 1px solid var(--line); background: var(--card2); color: var(--ink); border-radius: 12px;
                       padding: 8px 2px; font-size: 12px; font-weight: 700; font-family: inherit; cursor: pointer; }
    .rp-modos button.on { background: #ff7a45; color: #fff; border-color: transparent; }
    .rp-resumen { font-size: 15px; font-weight: 800; }
    .rp-nota { font-size: 12px; color: var(--sub); margin-top: 4px; line-height: 1.4; }
    .rp-pasos { display: none; margin-top: 8px; font-size: 13px; }
    .rp-pasos.on { display: block; }
    .rp-pasos ul { margin: 0; padding: 0; }
    .rp-pasos li { list-style: none; padding: 6px 0; border-top: 1px solid var(--line); }
    .rp-links { display: flex; gap: 14px; margin-top: 8px; font-size: 13px; font-weight: 700; }
    .rp-links a, .rp-links button { color: var(--brand3); background: transparent; border: 0; padding: 0; font: inherit; cursor: pointer; text-decoration: none; }
    @media (min-width: 900px) { .rutapanel { right: 414px; max-width: 520px; } }
</style>

<div class="app explorar" id="app">

    {{-- Mapa real (Leaflet + OpenStreetMap). Los pines vienen de la base de datos. --}}
    <div id="mapa-real" class="map"></div>

    <div class="searchbar">
        {{-- Buscador: escribe y presiona Enter. Mantiene ubicación y filtros activos. --}}
        <form method="GET" action="{{ route('explorar') }}" style="display:flex;flex:1;margin:0">
            @foreach (request()->except('q') as $nombre => $valor)
                @if (is_array($valor))
                    @foreach ($valor as $v)
                        <input type="hidden" name="{{ $nombre }}[]" value="{{ $v }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
                @endif
            @endforeach
            <input type="search" name="q" value="{{ $texto }}" placeholder="¿Qué se te antoja?"
                   style="flex:1;border:0;outline:0;font-size:16px;font-family:inherit;background:transparent;min-width:0;color:var(--ink)">
        </form>
        <a href="{{ route('filtros', request()->query()) }}"><b>Filtros ⚙</b></a>
    </div>
    <div class="chips">
        @foreach ($resumen as $chip)
            <span class="chip o">{{ $chip }}</span>
        @endforeach
    </div>

    <div class="toast" id="aviso" role="status"></div>

    <div class="ubipanel" id="ubipanel">
    <h3>📍 ¿Dónde estás?</h3>
    <p id="ubi-texto">No pudimos usar tu ubicación. Escribe tu dirección o elige un punto en el mapa.</p>
    <form class="ubi-form" id="ubi-form">
        <input type="text" id="ubi-dir" placeholder="Ej: Ugalde 123" autocomplete="off">
        <button type="submit">Buscar</button>
    </form>
    <div id="ubi-res"></div>
    <div class="ubi-botones">
        <button type="button" id="ubi-elegir">Elegir en el mapa</button>
        <button type="button" id="ubi-cerrar">Ahora no</button>
    </div>
</div>
    
    {{-- Ruta dentro de la app: se abre al tocar "Cómo llegar" en un local --}}
    <div class="rutapanel" id="rutapanel">
        <div class="rp-head">
            <b id="rp-destino"></b>
            <button type="button" id="rp-cerrar" aria-label="Cerrar ruta">✕</button>
        </div>
        <div class="rp-modos">
            <button type="button" data-modo="pie">🚶 A pie</button>
            <button type="button" data-modo="bici">🚲 Bici</button>
            <button type="button" data-modo="auto">🚗 Auto</button>
            <button type="button" data-modo="micro">🚌 Micro</button>
        </div>
        <div class="rp-resumen" id="rp-resumen"></div>
        <div class="rp-nota" id="rp-nota"></div>
        <div class="rp-pasos" id="rp-pasos"></div>
        <div class="rp-links">
            <button type="button" id="rp-toggle">Ver pasos ▾</button>
            <a id="rp-google" target="_blank" rel="noopener">Abrir en Google Maps</a>
        </div>
    </div>

    {{-- Panel deslizable: arrastra la manija hacia arriba/abajo, o toca para abrir y cerrar --}}
    <div class="sheet" id="sheet">
        <button class="fab" id="btn-ubicar" aria-label="Ir a mi ubicación" title="Mi ubicación">📍</button>

        <div class="sheet-head" id="sheet-head" role="button" tabindex="0" aria-label="Lista de locales: arrastra o toca para abrir">
            <div class="grab"></div>
            <div class="sheet-titulo">
                <span>Cerca de ti</span>
                <span class="cuenta">{{ $total }} {{ $total === 1 ? 'local' : 'locales' }}</span>
                <button type="button" class="btn-vista" id="btn-vista">📋 Ver lista</button>
            </div>
        </div>

        <div class="sheet-body" id="sheet-body">
            @include('partials.invitar')
            <a class="btn" style="margin:2px 0 8px" href="{{ route('comparar', request()->query()) }}">⭐ Comparar y ver el mejor para ti</a>
            @forelse ($cercanos as $r)
                <a class="rowi" href="{{ route('ficha', array_merge(['restaurante' => $r->id], array_filter(request()->only(['lat', 'lng'])))) }}">
                    @if ($r->imagen)
                        <span class="thumb" style="background-image:url('{{ asset('storage/' . $r->imagen) }}')"></span>
                    @else
                        <span class="dot" style="background:{{ $r->categoria->color ?? '#6b6862' }}"></span>
                    @endif
                    <span style="min-width:0">
                        <b>{{ $r->nombre }}</b><br>
                        <span class="meta">
                            @if ($r->promo) 🔥 {{ $r->promo->titulo }} · @endif{{ $r->distancia_texto }}
                        </span>
                    </span>
                    {{-- Los locales importados de OpenStreetMap tienen precio estimado (~) --}}
                    <span class="ok push">{{ ($r->osm_id && ! $r->productos_count) ? '~' : '' }}${{ number_format($r->precio_promedio, 0, ',', '.') }}</span>
                </a>
            @empty
                <div class="vacio"><span class="emoji">🍽️</span>
                    @if ($hayFiltros)
                        Ningún local cumple esos filtros.
                        <a href="{{ route('explorar', array_merge(array_filter(request()->only(['lat', 'lng'])), ['todos' => 1])) }}"><b>Limpiar filtros</b></a>
                    @else
                        Aún no hay locales cargados.
                    @endif
                </div>
            @endforelse

            <div class="fin"></div>
        </div>
    </div>

    @include('partials.tab', ['activo' => 'explorar', 'q' => array_filter(request()->only(['lat', 'lng']))])
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const centro = @json($centro);
    const pines = @json($pines);
    const ubicacionReal = @json($ubicacionReal);
    const rutaId = @json($rutaId);

    /* ---------- Avisos cortos ---------- */
    const aviso = document.getElementById('aviso');
    let avisoTimer;
    function mostrarAviso(texto) {
        aviso.textContent = texto;
        aviso.classList.add('on');
        clearTimeout(avisoTimer);
        avisoTimer = setTimeout(function () { aviso.classList.remove('on'); }, 7000);
    }

    /* ---------- Mapa ---------- */
    const map = L.map('mapa-real').setView([centro.lat, centro.lng], 15); // botones +/- arriba a la derecha (bajo el buscador)

    // Mapa de OpenStreetMap (gratis, sin clave). El tono oscuro se logra con un filtro CSS (ver .leaflet-tile-pane).
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap', maxZoom: 19
    }).addTo(map);

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function pin(color) {
        return L.divIcon({
            className: '',
            html: '<div class="pin-fm"><i style="background:' + color + '"></i></div>',
            iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -28]
        });
    }

    // "Cómo llegar": Google Maps busca por nombre + ciudad (las coordenadas de OSM pueden caer en el vecino).
    function rutaUrl(p) {
        const destino = p.nombre + ', Melipilla, Chile';
        let url = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(destino) + '&travelmode=walking';
        if (ubicacionReal) { url += '&origin=' + centro.lat + ',' + centro.lng; }
        return url;
    }

        pines.forEach(function (p, i) {
        const foto = p.imagen ? '<img src="' + esc(p.imagen) + '" alt="" style="width:100%;height:70px;object-fit:cover;border-radius:8px;margin-bottom:6px">' : '';
        const promo = p.promo ? '<br>🔥 ' + esc(p.promo) : '';
        const html = foto + '<b>' + esc(p.nombre) + '</b><br>' + esc(p.distancia) + promo
            + '<br><a href="' + esc(p.url) + '">Ver ficha →</a> · <a href="#" class="ir-ruta" data-i="' + i + '">Cómo llegar →</a>';
        L.marker([p.lat, p.lng], { icon: pin(p.color) }).addTo(map).bindPopup(html);
    });

    /* ---------- Ruta dentro de la app (a pie, bici, auto y micro aproximada) ---------- */
    const panelRuta = document.getElementById('rutapanel');
    const rpResumen = document.getElementById('rp-resumen');
    const rpNota = document.getElementById('rp-nota');
    const rpPasos = document.getElementById('rp-pasos');
    const rpToggle = document.getElementById('rp-toggle');
    const COLORES = { pie: '#2ecc71', bici: '#f1c40f', auto: '#ff6b6b', micro: '#4aa3ff' };
    const ICONOS = { pie: '🚶', bici: '🚲', auto: '🚗', micro: '🚌' };
    const SERVICIOS = {
        pie: 'https://routing.openstreetmap.de/routed-foot/route/v1/driving/',
        bici: 'https://routing.openstreetmap.de/routed-bike/route/v1/driving/',
        auto: 'https://routing.openstreetmap.de/routed-car/route/v1/driving/'
    };
    let rutaCapa = null, rutaDestino = null, modoActual = 'pie';
    const cacheRutas = {};

    function tiempoTexto(seg) {
        const min = Math.max(1, Math.round(seg / 60));
        return min >= 60 ? Math.floor(min / 60) + ' h ' + (min % 60) + ' min' : min + ' min';
    }
    function distTexto(m) {
        return m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(1).replace('.', ',') + ' km';
    }
    function textoPaso(s) {
        const m = s.maneuver || {}, tipo = m.type, mod = m.modifier || '';
        const via = s.name ? ' por ' + s.name : '';
        const lado = {
            'left': 'a la izquierda', 'right': 'a la derecha',
            'slight left': 'levemente a la izquierda', 'slight right': 'levemente a la derecha',
            'sharp left': 'bruscamente a la izquierda', 'sharp right': 'bruscamente a la derecha'
        };
        if (tipo === 'depart') { return 'Sal' + via; }
        if (tipo === 'arrive') { return 'Llegaste a tu destino'; }
        if (tipo === 'roundabout' || tipo === 'rotary' || tipo === 'roundabout turn') { return 'En la rotonda, toma la salida ' + (m.exit || '') + via; }
        if (mod === 'uturn') { return 'Haz un cambio de sentido' + via; }
        if (lado[mod]) { return (tipo === 'fork' ? 'Toma la bifurcación ' : 'Gira ') + lado[mod] + via; }
        return 'Sigue recto' + via;
    }

    // Desde dónde sales: tu ubicación real (o la última que se guardó).
    function origenRuta() {
        if (ubicacionReal) { return { lat: centro.lat, lng: centro.lng }; }
        const g = leerPos();
        return g ? { lat: g.lat, lng: g.lng } : null;
    }

    function pedirRuta(modo) {
        const servicio = modo === 'micro' ? 'auto' : modo;   // la micro usa el recorrido en vehículo como referencia
        const clave = servicio + '-' + rutaDestino.i;
        if (cacheRutas[clave]) { return Promise.resolve(cacheRutas[clave]); }
        const o = rutaDestino.origen, d = rutaDestino;
        const url = SERVICIOS[servicio] + o.lng + ',' + o.lat + ';' + d.lng + ',' + d.lat
            + '?overview=full&geometries=geojson&steps=true&alternatives=false';
        return fetch(url)
            .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); })
            .then(function (j) {
                if (!j.routes || !j.routes.length) { throw new Error('sin ruta'); }
                const r = j.routes[0];
                const res = {
                    dist: r.distance,
                    dur: r.duration,
                    coords: r.geometry.coordinates.map(function (c) { return [c[1], c[0]]; }),
                    pasos: (r.legs && r.legs[0]) ? r.legs[0].steps : []
                };
                cacheRutas[clave] = res;
                return res;
            });
    }

    function mostrarRuta(modo) {
        modoActual = modo;
        panelRuta.querySelectorAll('[data-modo]').forEach(function (b) { b.classList.toggle('on', b.dataset.modo === modo); });
        rpResumen.textContent = 'Calculando ruta…';
        rpNota.textContent = '';
        rpPasos.innerHTML = '';
        rpPasos.classList.remove('on');
        rpToggle.textContent = 'Ver pasos ▾';
        rpToggle.style.display = 'none';
        if (rutaCapa) { map.removeLayer(rutaCapa); rutaCapa = null; }

        pedirRuta(modo).then(function (r) {
            if (modoActual !== modo) { return; }   // cambias de modo mientras carga
            rutaCapa = L.polyline(r.coords, { color: COLORES[modo], weight: 6, opacity: .9, dashArray: modo === 'micro' ? '10 10' : null }).addTo(map);
            map.fitBounds(rutaCapa.getBounds(), { paddingTopLeft: [40, 230], paddingBottomRight: [40, 120] });
            const km = distTexto(r.dist);

            if (modo === 'micro') {
                // Aproximado: ~15 km/h de promedio en micro + ~10 min de espera y caminata al paradero.
                const seg = (r.dist / 1000) / 15 * 3600 + 10 * 60;
                rpResumen.textContent = ICONOS.micro + ' ≈ ' + tiempoTexto(seg) + ' · ' + km;
                rpNota.textContent = 'Tiempo aproximado: incluye unos 10 min de espera y caminata hasta el paradero. Los horarios reales de las micros pueden variar. La línea punteada es solo el recorrido de referencia.';
                return;
            }

            rpResumen.textContent = ICONOS[modo] + ' ' + tiempoTexto(r.dur) + ' · ' + km;
            rpNota.textContent = modo === 'auto' ? 'Tiempo estimado sin tráfico.' : '';
            if (r.pasos.length) {
                rpPasos.innerHTML = '<ul>' + r.pasos.map(function (s) {
                    return '<li>' + esc(textoPaso(s)) + (s.distance ? ' <span class="meta">(' + distTexto(s.distance) + ')</span>' : '') + '</li>';
                }).join('') + '</ul>';
                rpToggle.style.display = '';
            }
        }).catch(function () {
            if (modoActual !== modo) { return; }
            rpResumen.textContent = 'No pudimos calcular la ruta ahora.';
            rpNota.textContent = 'Revisa tu conexión y vuelve a intentar, o ábrela en Google Maps.';
        });
    }

    function abrirRuta(i) {
        const p = pines[i];
        const o = origenRuta();
        if (!o) {
            mostrarAviso('Necesitamos tu ubicación para trazar la ruta. Toca 📍 y permite el acceso.');
            pedirUbicacion(true);
            return;
        }
        rutaDestino = { i: i, lat: p.lat, lng: p.lng, origen: o };
        document.getElementById('rp-destino').textContent = p.nombre;
        document.getElementById('rp-google').href = rutaUrl(p);
        panelRuta.style.display = 'block';
        map.closePopup();
        setPosicion('peek');
        mostrarRuta(modoActual);
    }

    function cerrarRuta() {
        panelRuta.style.display = 'none';
        if (rutaCapa) { map.removeLayer(rutaCapa); rutaCapa = null; }
        rutaDestino = null;
    }

    panelRuta.querySelectorAll('[data-modo]').forEach(function (b) {
        b.addEventListener('click', function () { if (rutaDestino) { mostrarRuta(b.dataset.modo); } });
    });
    document.getElementById('rp-cerrar').addEventListener('click', cerrarRuta);
    rpToggle.addEventListener('click', function () {
        const abierto = rpPasos.classList.toggle('on');
        rpToggle.textContent = abierto ? 'Ocultar pasos ▴' : 'Ver pasos ▾';
    });

    // El enlace "Cómo llegar" está dentro del popup del pin: se conecta cada vez que el popup se abre.
    map.on('popupopen', function (e) {
        const a = e.popup.getElement().querySelector('.ir-ruta');
        if (a) {
            a.addEventListener('click', function (ev) { ev.preventDefault(); abrirRuta(Number(a.dataset.i)); });
        }
    });

    /* ---------- Ubicación real (punto azul) ---------- */
    let capaPunto = null;
    function dibujarPunto(lat, lng, precision) {
        if (capaPunto) { map.removeLayer(capaPunto); }
        capaPunto = L.layerGroup([
            L.circle([lat, lng], { radius: Math.min(Math.max(precision || 60, 30), 500), color: '#2f6fed', weight: 1, fillColor: '#2f6fed', fillOpacity: .12, interactive: false }),
            L.circleMarker([lat, lng], { radius: 8, color: '#fff', weight: 3, fillColor: '#2f6fed', fillOpacity: 1 }).bindPopup('Estás aquí')
        ]).addTo(map);
    }
    function guardarPos(lat, lng) {
        try { localStorage.setItem('fm_pos', JSON.stringify({ lat: lat, lng: lng, t: Date.now() })); } catch (e) {}
    }
    function leerPos() {
        try {
            const p = JSON.parse(localStorage.getItem('fm_pos') || 'null');
            if (p && Date.now() - p.t < 6 * 3600 * 1000) { return p; }
        } catch (e) {}
        return null;
    }
    // Recarga una sola vez para que la lista calcule distancias desde tu posición
    function recargarConPos(lat, lng) {
        try {
            if (sessionStorage.getItem('fm_recarga') && Date.now() - Number(sessionStorage.getItem('fm_recarga')) < 60000) { return; }
            sessionStorage.setItem('fm_recarga', String(Date.now()));
        } catch (e) {}
        const url = new URL(window.location.href);
        url.searchParams.set('lat', Number(lat).toFixed(6));
        url.searchParams.set('lng', Number(lng).toFixed(6));
        window.location.replace(url.toString());
    }

      /* ---------- Ubicación por dirección ---------- */
    const GEO_URL = @json(route('geocodificar'));
    const ubiPanel = document.getElementById('ubipanel');
    const ubiRes = document.getElementById('ubi-res');
    const ubiDir = document.getElementById('ubi-dir');
    let ubiModoMapa = false;

    function usarPos(lat, lng) {
        ubiModoMapa = false;
        map.getContainer().style.cursor = '';
        ubiPanel.classList.remove('on');
        guardarPos(lat, lng);
        dibujarPunto(lat, lng, 60);
        try { sessionStorage.removeItem('fm_recarga'); } catch (e) {}
        recargarConPos(lat, lng);
    }

    function errorUbicacion(err, esClick) {
        try {
            if (!esClick && sessionStorage.getItem('fm_ubi_ahora_no')) { return; }
        } catch (e) {}
        let texto = 'No pudimos usar tu ubicación. Escribe tu dirección o elige un punto en el mapa.';
        if (err && err.code === 1) {
            texto = 'La ubicación está bloqueada. Escribe tu dirección o elige un punto en el mapa.';
        } else if (err && err.code === 2) {
            texto = 'No pudimos detectar dónde estás. Escribe tu dirección o elige un punto en el mapa.';
        }
        document.getElementById('ubi-texto').textContent = texto;
        ubiPanel.classList.add('on');
    }

    document.getElementById('ubi-form').addEventListener('submit', function (ev) {
        ev.preventDefault();
        const q = ubiDir.value.trim();
        if (q.length < 3) { ubiRes.textContent = 'Escribe al menos 3 letras.'; return; }
        ubiRes.textContent = 'Buscando…';
        fetch(GEO_URL + '?q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (lista) {
                ubiRes.innerHTML = '';
                if (!lista.length) {
                    ubiRes.textContent = 'No encontramos esa dirección. Prueba con calle y número, o elige en el mapa.';
                    return;
                }
                lista.forEach(function (item) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'ubi-opcion';
                    b.textContent = '📍 ' + item.nombre;
                    b.addEventListener('click', function () { usarPos(item.lat, item.lng); });
                    ubiRes.appendChild(b);
                });
            })
            .catch(function () {
                ubiRes.textContent = 'No pudimos buscar ahora. Intenta de nuevo o elige en el mapa.';
            });
    });

    document.getElementById('ubi-elegir').addEventListener('click', function () {
        ubiModoMapa = true;
        ubiPanel.classList.remove('on');
        map.getContainer().style.cursor = 'crosshair';
        mostrarAviso('Toca en el mapa el lugar donde estás.');
    });

    document.getElementById('ubi-cerrar').addEventListener('click', function () {
        ubiPanel.classList.remove('on');
        try { sessionStorage.setItem('fm_ubi_ahora_no', '1'); } catch (e) {}
    });

    map.on('click', function (e) {
        if (ubiModoMapa) { usarPos(e.latlng.lat, e.latlng.lng); }
    });

    function pedirUbicacion(esClick, intentoPreciso) {
        if (!navigator.geolocation) { mostrarAviso('Este navegador no permite usar la ubicación.'); return; }
        if (!window.isSecureContext) { mostrarAviso('La ubicación solo funciona en una dirección segura (https://).'); return; }
        const preciso = intentoPreciso !== false;
        navigator.geolocation.getCurrentPosition(function (pos) {
            const lat = pos.coords.latitude, lng = pos.coords.longitude;
            guardarPos(lat, lng);
            dibujarPunto(lat, lng, pos.coords.accuracy);   // se ve al instante
            if (!ubicacionReal) {
                map.flyTo([lat, lng], 16);
                recargarConPos(lat, lng);                   // y la lista toma tu posición
            } else if (esClick) {
                map.flyTo([lat, lng], 16);
                setPosicion('peek');
            }
        }, function (err) {
            if (preciso && err && err.code !== 1) { pedirUbicacion(esClick, false); return; } // reintento sin GPS fino (PC / Wi-Fi)
            if (esClick || (!ubicacionReal && !leerPos())) { errorUbicacion(err, esClick); }
        }, preciso
            ? { timeout: 8000, enableHighAccuracy: true, maximumAge: 30000 }
            : { timeout: 15000, enableHighAccuracy: false, maximumAge: 300000 });
    }

    document.getElementById('btn-ubicar').addEventListener('click', function () {
        pedirUbicacion(true);
    });

    if (ubicacionReal) {
        dibujarPunto(centro.lat, centro.lng, 60);
        guardarPos(centro.lat, centro.lng);
        pedirUbicacion(false);                 // refresca el punto con la posición actual
    } else {
        const guardada = leerPos();
        if (guardada) {                        // volviste desde otra pantalla: usa la última posición conocida
            dibujarPunto(guardada.lat, guardada.lng, 60);
            recargarConPos(guardada.lat, guardada.lng);
        }
        pedirUbicacion(false);
    }

    /* ---------- Panel deslizable ---------- */
    const sheet = document.getElementById('sheet');
    const head = document.getElementById('sheet-head');
    const body = document.getElementById('sheet-body');
    const btnVista = document.getElementById('btn-vista');
    const tab = document.querySelector('.tab');

    let snaps = { lleno: 0, medio: 0, peek: 0 };
    let y = 0;           // desplazamiento actual (px hacia abajo)
    let posicion = 'peek';

    function medir() {
        const H = sheet.offsetHeight;
        const tabH = (tab ? tab.offsetHeight : 48) + 14; // la barra flota 12px sobre el borde
        document.documentElement.style.setProperty('--tab-h', (tabH + 16) + 'px');
        snaps.lleno = 0;
        snaps.peek = Math.max(80, H - (tabH + 128));          // solo se ve el encabezado + 1 local
        snaps.medio = Math.round(snaps.peek * 0.45);
    }

    function aplicar(v, animar) {
        y = v;
        sheet.style.transition = animar ? 'transform .28s cubic-bezier(.2,.8,.2,1)' : 'none';
        sheet.style.transform = 'translateY(' + v + 'px)';
    }

    function masCercana(v) {
        let mejor = 'peek', dist = Infinity;
        Object.keys(snaps).forEach(function (k) {
            const d = Math.abs(snaps[k] - v);
            if (d < dist) { dist = d; mejor = k; }
        });
        return mejor;
    }

    function setPosicion(nombre) {
        posicion = nombre;
        aplicar(snaps[nombre], true);
        sheet.classList.toggle('lleno', nombre === 'lleno');
        body.style.overflowY = nombre === 'peek' ? 'hidden' : 'auto';
        btnVista.textContent = nombre === 'peek' ? '📋 Ver lista' : '🗺 Ver mapa';
        head.setAttribute('aria-expanded', nombre === 'peek' ? 'false' : 'true');
        if (nombre === 'peek') { body.scrollTop = 0; }
    }

    // Arrastre con dedo o mouse (Pointer Events)
    let arrastrando = false, movido = false, y0 = 0, pos0 = 0, ultY = 0, ultT = 0, vel = 0;

    head.addEventListener('pointerdown', function (e) {
        if (e.target.closest('.btn-vista')) { return; }
        arrastrando = true; movido = false;
        y0 = e.clientY; pos0 = y; ultY = e.clientY; ultT = performance.now(); vel = 0;
        head.setPointerCapture(e.pointerId);
    });

    head.addEventListener('pointermove', function (e) {
        if (!arrastrando) { return; }
        const dy = e.clientY - y0;
        if (Math.abs(dy) > 4) { movido = true; }
        const t = performance.now();
        vel = (e.clientY - ultY) / Math.max(1, t - ultT); // px por ms
        ultY = e.clientY; ultT = t;
        aplicar(Math.min(snaps.peek, Math.max(0, pos0 + dy)), false);
    });

    function soltar() {
        if (!arrastrando) { return; }
        arrastrando = false;
        if (!movido) { // un toque: alterna abrir / cerrar
            setPosicion(posicion === 'peek' ? 'medio' : 'peek');
            return;
        }
        setPosicion(masCercana(y + vel * 200)); // un "empujón" rápido avanza más
    }
    head.addEventListener('pointerup', soltar);
    head.addEventListener('pointercancel', soltar);

    head.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            setPosicion(posicion === 'peek' ? 'medio' : 'peek');
        } else if (e.key === 'ArrowUp') {
            setPosicion(posicion === 'peek' ? 'medio' : 'lleno');
        } else if (e.key === 'ArrowDown') {
            setPosicion(posicion === 'lleno' ? 'medio' : 'peek');
        }
    });

    // Botón "Ver lista / Ver mapa"
    btnVista.addEventListener('click', function () {
        setPosicion(posicion === 'peek' ? 'lleno' : 'peek');
    });

    // Tocar el mapa con el panel abierto lo cierra
    map.on('click', function () { if (posicion !== 'peek') { setPosicion('peek'); } });

    // Reajustar al girar el celular o cambiar el tamaño de la ventana
    function reajustar() { medir(); aplicar(snaps[posicion], false); map.invalidateSize(); }
    window.addEventListener('resize', reajustar);
    window.addEventListener('orientationchange', function () { setTimeout(reajustar, 250); });

        medir();
    aplicar(snaps.peek, false);
    setPosicion('peek');

    // Si vienes de la ficha con "Cómo llegar", abre directo el panel de ruta de ese local
    if (rutaId) {
        const idx = pines.findIndex(function (p) { return p.id === rutaId; });
        if (idx >= 0) {
            setTimeout(function () { abrirRuta(idx); }, 600);
        } else {
            mostrarAviso('No encontramos ese local en el mapa.');
        }
    }
});
</script>
@endsection