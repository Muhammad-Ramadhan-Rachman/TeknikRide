window.TeknikRideMap = {
    create(elementId, center, zoom = 2) {
        const element = document.getElementById(elementId);
        if (!element || !window.L || !center) return null;
        const map = L.map(elementId).setView(center, zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        return map;
    },
    locationIcon(kind) {
        const locationType = kind === 'pickup' ? 'pickup' : 'dropoff';
        return L.icon({
            iconUrl: `${document.body.dataset.base}/assets/images/ride-${locationType}.svg`,
            iconSize: [36, 46],
            iconAnchor: [18, 45],
            popupAnchor: [0, -42]
        });
    },
    vehicleIcon(vehicleType) {
        const isMotorcycle = vehicleType === 'motor';
        const label = isMotorcycle ? 'Sepeda motor pengemudi' : 'Mobil pengemudi';
        const glyph = isMotorcycle ? '🏍' : '🚗';
        return L.divIcon({
            className: 'ride-map-marker',
            html: `<span class="ride-vehicle-marker" role="img" aria-label="${label}">${glyph}</span>`,
            iconSize: [42, 42],
            iconAnchor: [21, 21]
        });
    },
    enableLocation(map, onLocation) {
        if (!navigator.geolocation) {
            onLocation(null, 'Browser ini tidak menyediakan GPS.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (position) => onLocation([position.coords.latitude, position.coords.longitude], null),
            () => onLocation(null, 'Izin GPS tidak tersedia. Pilih lokasi secara manual di peta.'),
            { enableHighAccuracy: true, timeout: 10000 }
        );
    }
};
