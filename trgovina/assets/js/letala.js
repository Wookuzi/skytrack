// ---------------------------------------------------------------------------
// Letala v bližini (letala.php)
//
// 1. Lokacija: Geolocation API, ob zavrnitvi Ljubljana.
// 2. Zemljevid: Leaflet s satelitskimi posnetki Esri World Imagery.
// 3. Podatki: api/letala.php vsakih 10 s; oznake se premaknejo, nove se dodajo,
//    letala, ki jih ni več, se odstranijo.
// 4. Seznam najbližjih in podrobnosti izbranega letala.
// ---------------------------------------------------------------------------

(() => {
    const root = document.querySelector('.radar-layout');
    if (!root || !window.L) return;

    const REFRESH_MS = 10000;
    const FALLBACK = { lat: 46.0569, lon: 14.5058, name: 'Ljubljana' };
    const api = root.dataset.api;
    const shop = root.dataset.shop;
    const models = JSON.parse(root.dataset.models || '{}');

    const $ = (sel) => root.querySelector(sel);
    const ui = {
        location: $('[data-location]'), radius: $('[data-radius]'), count: $('[data-count]'),
        highest: $('[data-highest]'), updated: $('[data-updated]'), list: $('[data-list]'),
        detail: $('[data-detail]'), error: $('[data-error]'), source: $('[data-source]'),
    };

    let center = null;
    let selected = null;
    let timer = null;
    const markers = new Map();   // hex -> { marker, data }

    /* Zemljevid ------------------------------------------------------------ */
    const map = L.map('radar-map', { zoomControl: false, attributionControl: true, worldCopyJump: true });
    L.control.zoom({ position: 'bottomleft' }).addTo(map);
    // Satelitski posnetek od zgoraj (Esri World Imagery), kot pogled "satelit" v Google Maps.
    const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19, maxNativeZoom: 18,
        attribution: 'Esri, Maxar, Earthstar Geographics',
    }).addTo(map);
    let tileErrors = 0;
    satellite.on('tileerror', () => {
        if (++tileErrors === 6) {
            ui.error.textContent = 'Satelitski posnetki se ne naložijo. Preveri internetno povezavo';
            ui.error.hidden = false;
        }
    });
    satellite.on('tileload', () => { tileErrors = 0; });
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19, maxNativeZoom: 18, opacity: .6,
    }).addTo(map);

    let rangeCircle = null;
    let homeMarker = null;

    const planePath = 'M12 2c.8 0 1.2 1.1 1.2 2.4v5.1l8.3 4.6v1.9l-8.3-2.5v4.6l2.4 1.8v1.4L12 20.4l-3.6.9v-1.4l2.4-1.8v-4.6l-8.3 2.5v-1.9l8.3-4.6V4.4C10.8 3.1 11.2 2 12 2z';

    function planeIcon(a) {
        const cls = ['plane-marker'];
        if (a.hex === selected) cls.push('is-selected');
        if (a.alt === 'ground') cls.push('is-ground');
        if (a.military) cls.push('is-military');
        return L.divIcon({
            className: cls.join(' '),
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            html: `<svg viewBox="0 0 24 24" style="transform: rotate(${a.track ?? 0}deg)"><path d="${planePath}"/></svg>`
                + `<span class="plane-label">${escapeHtml(a.callsign || a.reg || a.hex)}</span>`,
        });
    }

    /* Pomožne funkcije ----------------------------------------------------- */
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    const nf = new Intl.NumberFormat('sl-SI');
    const fmtAlt = (a) => a === 'ground' ? 'na tleh' : a == null ? '–' : `${nf.format(a)} ft`;
    const fmtFl = (a) => a === 'ground' ? 'GND' : a == null ? '–' : `FL${String(Math.round(a / 100)).padStart(3, '0')}`;

    /** Razdalja v km (haversine). */
    function distanceKm(a, b) {
        const R = 6371, rad = Math.PI / 180;
        const dLat = (b.lat - a.lat) * rad, dLon = (b.lon - a.lon) * rad;
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin(dLon / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    function modelLink(type) {
        const q = models[type];
        return q ? `<a class="btn btn-primary btn-sm" href="${shop}?q=${encodeURIComponent(q)}">Model tega letala</a>` : '';
    }

    /* Podrobnosti ---------------------------------------------------------- */
    function renderDetail() {
        const entry = selected && markers.get(selected);
        if (!entry) { ui.detail.hidden = true; return; }
        const a = entry.data;
        const rows = [
            ['Registracija', a.reg || '–'],
            ['Tip', a.type || '–'],
            ['Višina', fmtAlt(a.alt)],
            ['Hitrost', a.gs != null ? `${a.gs} kt` : '–'],
            ['Smer', a.track != null ? `${a.track}°` : '–'],
            ['Vertikalno', a.vs != null ? `${a.vs > 0 ? '+' : ''}${nf.format(a.vs)} ft/min` : '–'],
            ['Squawk', a.squawk || '–'],
            ['Razdalja', `${nf.format(Math.round(distanceKm(center, a)))} km`],
        ];
        ui.detail.innerHTML = `
            <div class="radar-detail-head">
                <div>
                    <span class="code">${escapeHtml(a.hex.toUpperCase())}${a.military ? ' · vojaško' : ''}</span>
                    <h2>${escapeHtml(a.callsign || a.reg || 'Brez klicnega znaka')}</h2>
                    ${a.desc ? `<p class="muted small">${escapeHtml(a.desc)}</p>` : ''}
                </div>
                <button type="button" class="btn-icon" data-close aria-label="Zapri podrobnosti">×</button>
            </div>
            <dl class="radar-facts">${rows.map(([k, v]) => `<div><dt>${k}</dt><dd>${escapeHtml(v)}</dd></div>`).join('')}</dl>
            ${modelLink(a.type)}`;
        ui.detail.hidden = false;
        ui.detail.querySelector('[data-close]').addEventListener('click', () => select(null));
    }

    function select(hex, pan = false) {
        const prev = selected;
        selected = hex;
        [prev, hex].forEach((h) => {
            const e = h && markers.get(h);
            if (e) e.marker.setIcon(planeIcon(e.data));
        });
        if (pan && hex && markers.get(hex)) {
            const { lat, lon } = markers.get(hex).data;
            map.panTo([lat, lon]);
        }
        renderDetail();
        renderList();
    }

    /* Seznam --------------------------------------------------------------- */
    function renderList() {
        const all = [...markers.values()].map((e) => e.data)
            .map((a) => ({ a, d: distanceKm(center, a) }))
            .sort((x, y) => x.d - y.d)
            .slice(0, 30);
        ui.list.innerHTML = all.map(({ a, d }) => `
            <li>
                <button type="button" class="radar-item${a.hex === selected ? ' is-selected' : ''}" data-hex="${a.hex}">
                    <span class="radar-item-main">
                        <span class="radar-call">${escapeHtml(a.callsign || a.reg || a.hex.toUpperCase())}</span>
                        <span class="muted small">${escapeHtml(a.type || 'neznan tip')}</span>
                    </span>
                    <span class="radar-item-data">
                        <span>${fmtFl(a.alt)}</span>
                        <span class="muted">${nf.format(Math.round(d))} km</span>
                    </span>
                </button>
            </li>`).join('');
    }
    ui.list.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-hex]');
        if (btn) select(btn.dataset.hex, true);
    });

    /* Nalaganje ------------------------------------------------------------ */
    async function load() {
        clearTimeout(timer);
        const radius = Number(ui.radius.value);
        try {
            const res = await fetch(`${api}?lat=${center.lat}&lon=${center.lon}&r=${radius}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Napaka strežnika');
            update(data);
            if (tileErrors < 6) ui.error.hidden = true;
        } catch (err) {
            ui.error.textContent = `${err.message}. Poskusim znova čez 10 s`;
            ui.error.hidden = false;
        }
        timer = setTimeout(load, REFRESH_MS);
    }

    function update(data) {
        const seen = new Set();
        for (const a of data.aircraft) {
            seen.add(a.hex);
            const entry = markers.get(a.hex);
            if (entry) {
                entry.data = a;
                entry.marker.setLatLng([a.lat, a.lon]);
                entry.marker.setIcon(planeIcon(a));
            } else {
                const marker = L.marker([a.lat, a.lon], { icon: planeIcon(a), keyboard: false })
                    .on('click', () => select(a.hex))
                    .addTo(map);
                markers.set(a.hex, { marker, data: a });
            }
        }
        for (const [hex, entry] of markers) {
            if (!seen.has(hex)) {
                entry.marker.remove();
                markers.delete(hex);
                if (hex === selected) selected = null;
            }
        }

        const airborne = data.aircraft.filter((a) => typeof a.alt === 'number');
        ui.count.textContent = data.aircraft.length;
        ui.highest.textContent = airborne.length ? fmtFl(Math.max(...airborne.map((a) => a.alt))) : '–';
        ui.updated.textContent = new Date(data.time * 1000).toLocaleTimeString('sl-SI', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        ui.source.textContent = data.source;
        renderList();
        renderDetail();
    }

    function setCenter(lat, lon, label) {
        center = { lat, lon };
        if (!map._loaded) map.setView([lat, lon], 9);
        ui.location.textContent = label;
        const km = Number(ui.radius.value) * 1.852;
        if (rangeCircle) rangeCircle.remove();
        if (homeMarker) homeMarker.remove();
        rangeCircle = L.circle([lat, lon], { radius: km * 1000, className: 'range-ring', interactive: false }).addTo(map);
        homeMarker = L.circleMarker([lat, lon], { radius: 5, className: 'home-dot', interactive: false }).addTo(map);
        map.fitBounds(L.latLng(lat, lon).toBounds(km * 2000), { padding: [16, 16] });
        load();
    }

    ui.radius.addEventListener('change', () => setCenter(center.lat, center.lon, ui.location.textContent));

    // Ko zavihek ni viden, ne osvežujemo.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else if (center) load();
    });

    if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
            (pos) => setCenter(+pos.coords.latitude.toFixed(3), +pos.coords.longitude.toFixed(3), 'Tvoja lokacija'),
            () => setCenter(FALLBACK.lat, FALLBACK.lon, `${FALLBACK.name}, lokacija ni dovoljena`),
            { timeout: 8000, maximumAge: 300000 },
        );
    } else {
        setCenter(FALLBACK.lat, FALLBACK.lon, FALLBACK.name);
    }
})();
