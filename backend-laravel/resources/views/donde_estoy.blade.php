@extends('layouts.panel')

@section('contenido_panel')
<style>
    .location-page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .location-page-header > div {
        flex: 1;
        min-width: 250px;
    }

    .location-page-header h2 {
        margin: 0;
        font-size: 28px;
        font-weight: 700;
        color: #1f2937;
    }

    .location-page-header p {
        margin: 8px 0 0 0;
        color: #6b7280;
        font-size: 15px;
    }

    .btn-locate {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    .btn-locate:hover {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
    }

    .btn-locate:active {
        transform: translateY(0);
    }

    .btn-locate.loading {
        opacity: 0.7;
        pointer-events: none;
    }

    .map-card {
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .map-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .map-header h5 {
        margin: 0;
        font-weight: 700;
        color: #1f2937;
    }

    .status-badge {
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        letter-spacing: 0.3px;
    }

    .status-badge.waiting {
        background: #f3f4f6;
        color: #6b7280;
    }

    .status-badge.loading {
        background: #fef3c7;
        color: #92400e;
        animation: pulse 1.5s ease-in-out infinite;
    }

    .status-badge.success {
        background: #dcfce7;
        color: #166534;
    }

    .status-badge.error {
        background: #fee2e2;
        color: #991b1b;
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.6;
        }
    }

    #map {
        width: 100%;
        height: 520px;
        border-radius: 16px;
        overflow: hidden;
        background: #e5e7eb;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .map-placeholder {
        text-align: center;
        color: #9ca3af;
        font-size: 14px;
    }

    .card-custom {
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        border: 1px solid rgba(0, 0, 0, 0.05);
        background: white;
    }

    .card-custom .card-header {
        background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
        border: none;
    }

    .info-card h5 {
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 12px;
    }

    .info-card p {
        font-size: 14px;
        color: #6b7280;
        line-height: 1.6;
        margin: 0 0 15px 0;
    }

    .info-card ul {
        padding-left: 20px;
    }

    .info-card li {
        font-size: 14px;
        color: #4b5563;
        margin-bottom: 8px;
    }

    .clinics-list-header {
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 15px;
    }

    .clinic-item {
        display: block;
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 14px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        color: inherit;
    }

    .clinic-item:hover {
        border-color: #3b82f6;
        background: #f0f9ff;
        transform: translateX(4px);
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
    }

    .clinic-item-content {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }

    .clinic-item-info h6 {
        margin: 0 0 6px 0;
        font-weight: 700;
        color: #1f2937;
        font-size: 15px;
    }

    .clinic-item-info p {
        margin: 0;
        font-size: 13px;
        color: #6b7280;
    }

    .clinic-item-info .badge {
        display: inline-block;
        margin-top: 6px;
        font-size: 11px;
        padding: 4px 8px;
    }

    .clinic-item-distance {
        text-align: right;
        white-space: nowrap;
        margin-left: 10px;
    }

    .clinic-item-distance .distance-value {
        display: block;
        font-weight: 700;
        font-size: 16px;
        color: #3b82f6;
    }

    .clinic-item-distance .distance-label {
        display: block;
        font-size: 11px;
        color: #9ca3af;
        margin-top: 2px;
    }

    .empty-state {
        text-align: center;
        padding: 30px 20px;
        color: #9ca3af;
    }

    .empty-state-icon {
        font-size: 40px;
        margin-bottom: 10px;
        opacity: 0.6;
    }

    /* Leaflet overrides */
    .leaflet-popup-content-wrapper {
        border-radius: 12px;
        background: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .leaflet-popup-content {
        font-size: 14px;
        color: #4b5563;
    }

    .leaflet-popup-content strong {
        color: #1f2937;
    }

    @media (max-width: 768px) {
        .location-page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .btn-locate {
            width: 100%;
        }

        #map {
            height: 380px;
        }
    }
</style>

<div class="container">
    <div class="location-page-header">
        <div>
            <h2>¿Dónde estoy?</h2>
            <p>Localiza tu posición y encuentra las clínicas u hospitales cercanos más relevantes para tu salud dermatológica.</p>
        </div>
        <button id="btn-activar-ubicacion" class="btn-locate">
            <span id="btn-text">Activar ubicación</span>
        </button>
    </div>

    <div class="row g-4">
        <!-- Map Column -->
        <div class="col-xl-8">
            <div class="map-card p-3">
                <div class="map-header">
                    <div>
                        <h5>Mapa de ubicación</h5>
                        <p style="font-size: 13px; color: #6b7280; margin: 6px 0 0 0;">El mapa se actualiza con tu ubicación actual y muestra clínicas cercanas.</p>
                    </div>
                    <span id="geo-status" class="status-badge waiting">Esperando localización</span>
                </div>
                <div id="map" class="map-placeholder">
                    <div>Presiona "Activar ubicación" para cargar el mapa</div>
                </div>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="col-xl-4">
            <!-- How it works -->
            <div class="card-custom p-3 mb-4">
                <h5>Cómo funciona</h5>
                <p style="font-size: 14px; color: #6b7280; line-height: 1.6;">La aplicación usa tu GPS para ubicarte en el mapa y encuentra centros de salud cercanos que pueden atender casos dermatológicos. Comparte tu ubicación solo si te sientes cómodo.</p>
                <ul style="padding-left: 20px; margin: 0;">
                    <li style="font-size: 14px; color: #4b5563; margin-bottom: 8px;">1. Presiona "Activar ubicación".</li>
                    <li style="font-size: 14px; color: #4b5563; margin-bottom: 8px;">2. Permite el acceso al GPS del dispositivo.</li>
                    <li style="font-size: 14px; color: #4b5563;">3. Consulta la lista de clínicas y sus distancias.</li>
                </ul>
            </div>

            <!-- Nearby Clinics -->
            <div class="card-custom p-3">
                <h5 class="clinics-list-header">Clínicas cercanas</h5>
                <div id="lista-clinicas">
                    <div class="empty-state">
                        <div class="empty-state-icon"></div>
                        <p style="margin: 0; font-size: 14px;">Activa tu ubicación para ver clínicas disponibles</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    const defaultCenter = [-17.3895, -66.1568];
    const hospitalesApiUrl = @json('/api/v1/hospitales/cercanos');
    let map = null;
    let userMarker = null;
    let userLocation = null;
    let clinicGroup = null;
    let markers = [];

    // Initialize map with default view
    function initializeMap() {
        if (map) return;

        document.getElementById('map').innerHTML = '';
        map = L.map('map', { scrollWheelZoom: true, zoomControl: true }).setView(defaultCenter, 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            maxZoom: 19
        }).addTo(map);

        clinicGroup = L.layerGroup().addTo(map);
    }

    // Create custom icons
    const userIcon = L.icon({
        iconUrl: 'https://cdn.jsdelivr.net/gh/pointhi/leaflet-color-markers@master/img/marker-icon-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    const clinicIcon = L.icon({
        iconUrl: 'https://cdn.jsdelivr.net/gh/pointhi/leaflet-color-markers@master/img/marker-icon-blue.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // Render clinics list
    function renderClinicas(clinicData) {
        const list = document.getElementById('lista-clinicas');
        list.innerHTML = '';

        if (clinicGroup) {
            clinicGroup.clearLayers();
        }
        
        markers.length = 0;

        if (clinicData.length === 0) {
            list.innerHTML = '<div class="empty-state"><div class="empty-state-icon"></div><p style="margin: 0; font-size: 14px;">No hay clínicas disponibles</p></div>';
            return;
        }

        clinicData.forEach((clinic, index) => {
            const item = document.createElement('a');
            item.href = '#';
            item.className = 'clinic-item';
            
            item.innerHTML = `
                <div class="clinic-item-content">
                    <div class="clinic-item-info">
                        <h6>${clinic.nombre}</h6>
                        <p>${clinic.direccion || 'Dirección no disponible'}</p>
                        <span class="badge bg-info text-dark">${clinic.tipo || 'Centro de salud'}</span>
                    </div>
                    <div class="clinic-item-distance">
                        <span class="distance-value">${clinic.distancia_km ?? '-'}</span>
                        <span class="distance-label">km</span>
                    </div>
                </div>
            `;

            item.addEventListener('click', (event) => {
                event.preventDefault();
                if (map && markers[index]) {
                    map.setView(markers[index].getLatLng(), 15, { animate: true });
                    markers[index].openPopup();
                }
            });

            list.appendChild(item);

            // Add clinic marker to map
            if (clinicGroup) {
                const marker = L.marker([clinic.latitud, clinic.longitud], { icon: clinicIcon }).addTo(clinicGroup);
                marker.bindPopup(`
                    <div style="min-width: 200px;">
                        <strong>${clinic.nombre}</strong><br>
                        <small>${clinic.direccion || ''}</small><br>
                        <small>${clinic.telefono || ''}</small>
                    </div>
                `);
                markers.push(marker);
            }
        });
    }

    // Update position and render clinics
    function updateClinicsPosition(position, usandoFallback = false) {
        const { latitude, longitude } = position.coords;
        userLocation = { lat: latitude, lng: longitude };

        // Initialize map if not already done
        if (!map) {
            initializeMap();
        }

        // Update status
        const statusBadge = document.getElementById('geo-status');
        statusBadge.textContent = usandoFallback ? 'Usando ubicación de Cochabamba' : '✓ Ubicación detectada';
        statusBadge.className = usandoFallback ? 'status-badge waiting' : 'status-badge success';

        // Remove old user marker
        if (userMarker) {
            map.removeLayer(userMarker);
        }

        // Add user marker
        userMarker = L.marker([latitude, longitude], { icon: userIcon }).addTo(map);
        userMarker.bindPopup('<div><strong>Tu ubicación</strong></div>').openPopup();
        map.setView([latitude, longitude], 14);

        cargarHospitales(latitude, longitude);

        // Reset button state
        resetButton();
    }

    // Handle geolocation error
    function geoError(error) {
        const statusBadge = document.getElementById('geo-status');
        
        let errorMsg = 'No se pudo obtener ubicación';
        
        if (error.code === 1) {
            errorMsg = 'Permiso denegado. Habilita GPS en tu dispositivo.';
        } else if (error.code === 2) {
            errorMsg = 'Ubicación no disponible. Intenta de nuevo.';
        } else if (error.code === 3) {
            errorMsg = 'Tiempo agotado. Intenta de nuevo.';
        }

        statusBadge.textContent = errorMsg;
        statusBadge.className = 'status-badge error';
        
        console.error('Geolocation error:', error);

        updateClinicsPosition({ coords: { latitude: defaultCenter[0], longitude: defaultCenter[1] } }, true);
        resetButton();
    }

    async function cargarHospitales(latitude, longitude) {
        try {
            const response = await fetch(`${hospitalesApiUrl}?lat=${encodeURIComponent(latitude)}&lng=${encodeURIComponent(longitude)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('No se pudo consultar los hospitales.');
            const data = await response.json();
            renderClinicas(data.hospitales || []);
        } catch (error) {
            document.getElementById('geo-status').textContent = 'No se pudieron cargar los centros';
            document.getElementById('geo-status').className = 'status-badge error';
            renderClinicas([]);
            console.error(error);
        }
    }

    // Reset button state
    function resetButton() {
        const btn = document.getElementById('btn-activar-ubicacion');
        btn.classList.remove('loading');
        document.getElementById('btn-text').textContent = 'Activar ubicación';
    }

    // Handle button click
    document.getElementById('btn-activar-ubicacion').addEventListener('click', () => {
        if (!navigator.geolocation) {
            geoError({ code: 0, message: 'Geolocalización no soportada.' });
            return;
        }

        // Initialize map on first click
        if (!map) {
            initializeMap();
        }

        // Update UI
        const btn = document.getElementById('btn-activar-ubicacion');
        btn.classList.add('loading');
        document.getElementById('btn-text').textContent = 'Solicitando permiso...';

        const statusBadge = document.getElementById('geo-status');
        statusBadge.textContent = 'Solicitando permiso...';
        statusBadge.className = 'status-badge loading';

        // Request geolocation
        navigator.geolocation.getCurrentPosition(updateClinicsPosition, geoError, {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 60000
        });
    });

    // Show clinics without distances on page load
    document.addEventListener('DOMContentLoaded', () => {
        initializeMap();
    });
</script>

@endsection