document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('booking-form');
    const message = document.getElementById('booking-message');
    const estimate = document.getElementById('estimate-result');
    const confirmButton = document.getElementById('confirm-order');
    const mapElement = document.getElementById('ride-map');
    if (!form || !window.TeknikRideMap || !mapElement) return;

    const token = form.querySelector('[name="csrf_token"]').value;
    const center = JSON.parse(mapElement.dataset.center || 'null');
    const map = window.TeknikRideMap.create('ride-map', center, Number(mapElement.dataset.zoom || 2));
    if (!map) {
        message.textContent = 'Titik tengah peta belum dikonfigurasi. Admin perlu mengisi config/location.php.';
        return;
    }
    const fields = {
        pickupLat: form.querySelector('[name="pickup_lat"]'),
        pickupLng: form.querySelector('[name="pickup_lng"]'),
        dropoffLat: form.querySelector('[name="dropoff_lat"]'),
        dropoffLng: form.querySelector('[name="dropoff_lng"]')
    };
    const locationFields = {
        pickup: {
            label: form.querySelector('[name="pickup_label"]'),
            hint: document.getElementById('pickup-coordinate-hint')
        },
        dropoff: {
            label: form.querySelector('[name="dropoff_label"]'),
            hint: document.getElementById('dropoff-coordinate-hint')
        }
    };
    const markers = {};
    let routeLine = null;
    let selecting = 'pickup';
    const normalizeLongitude = (longitude) => ((longitude + 180) % 360 + 360) % 360 - 180;
    const formatPoint = (latitude, longitude) => `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
    const updateSelectionButtons = () => {
        document.querySelectorAll('[data-select-location]').forEach((button) => {
            const active = button.dataset.selectLocation === selecting;
            button.classList.toggle('is-selecting', active);
            button.setAttribute('aria-pressed', String(active));
        });
    };
    const invalidateRoute = () => {
        if (routeLine) map.removeLayer(routeLine);
        routeLine = null;
        estimate.textContent = 'Titik atau kendaraan berubah. Hitung kembali estimasi rute sebelum konfirmasi.';
        confirmButton.disabled = true;
    };
    map.on('click', (event) => {
        const prefix = selecting === 'pickup' ? 'pickup' : 'dropoff';
        const latitude = event.latlng.lat;
        const longitude = normalizeLongitude(event.latlng.lng);
        const selectedPoint = [latitude, longitude];
        fields[`${prefix}Lat`].value = latitude.toFixed(7);
        fields[`${prefix}Lng`].value = longitude.toFixed(7);
        locationFields[prefix].label.value = formatPoint(latitude, longitude);
        locationFields[prefix].hint.textContent = prefix === 'pickup'
            ? 'Pin biru · titik jemput'
            : 'Pin merah · titik tujuan';
        if (markers[prefix]) markers[prefix].setLatLng(selectedPoint);
        else markers[prefix] = L.marker(selectedPoint, { icon: window.TeknikRideMap.locationIcon(prefix) })
            .addTo(map)
            .bindPopup(prefix === 'pickup' ? 'Titik jemput' : 'Titik tujuan');
        if (longitude !== event.latlng.lng) map.setView(selectedPoint, map.getZoom(), { animate: false });
        invalidateRoute();
        message.textContent = `${prefix === 'pickup' ? 'Titik jemput' : 'Titik tujuan'} disimpan: ${formatPoint(latitude, longitude)}.`;
    });
    document.querySelectorAll('[data-select-location]').forEach((button) => {
        button.addEventListener('click', () => {
            selecting = button.dataset.selectLocation;
            updateSelectionButtons();
            message.textContent = selecting === 'pickup'
                ? 'Mode titik jemput aktif. Klik lokasi jemput pada peta.'
                : 'Mode titik tujuan aktif. Klik lokasi tujuan pada peta.';
        });
    });
    form.querySelector('[name="vehicle_type"]')?.addEventListener('change', invalidateRoute);
    const gpsButton = document.getElementById('use-gps');
    gpsButton?.addEventListener('click', () => {
        window.TeknikRideMap.enableLocation(map, (point, error) => {
            if (!point) { message.textContent = error; return; }
            fields.pickupLat.value = point[0];
            fields.pickupLng.value = point[1];
            locationFields.pickup.label.value = formatPoint(point[0], point[1]);
            locationFields.pickup.hint.textContent = 'Pin biru · titik jemput dari GPS';
            map.setView(point, 17);
            if (markers.pickup) markers.pickup.setLatLng(point);
            else markers.pickup = L.marker(point, { icon: window.TeknikRideMap.locationIcon('pickup') }).addTo(map).bindPopup('Titik jemput dari GPS');
            selecting = 'pickup';
            updateSelectionButtons();
            invalidateRoute();
            message.textContent = `Lokasi GPS tersimpan sebagai titik jemput: ${formatPoint(point[0], point[1])}.`;
        });
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!fields.pickupLat.value || !fields.dropoffLat.value) {
            message.textContent = 'Pilih titik jemput dan tujuan pada peta sebelum menghitung rute.';
            return;
        }
        message.textContent = 'Menghitung rute dan estimasi...';
        estimate.textContent = '';
        confirmButton.disabled = true;
        const data = Object.fromEntries(new FormData(form).entries());
        try {
            const response = await fetch(form.dataset.routeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Rute tidak dapat dihitung.');
            const vehicleLabel = data.vehicle_type === 'motor' ? 'Sepeda motor' : 'Mobil';
            estimate.textContent = `${vehicleLabel} · ${result.distance_km} km · Dasar Rp ${Number(result.base_fare).toLocaleString('id-ID')} + Rp ${Number(result.fare_per_km).toLocaleString('id-ID')}/km · Total ${result.formatted_total}`;
            if (routeLine) map.removeLayer(routeLine);
            const routePoints = result.route_coordinates.map(([longitude, latitude]) => [latitude, longitude]);
            routeLine = L.polyline(routePoints, { color: '#237a57', weight: 5, opacity: 0.8 }).addTo(map);
            map.fitBounds(routeLine.getBounds(), { padding: [24, 24] });
            message.textContent = 'Rute berhasil dihitung. Pesanan akan divalidasi ulang oleh server saat dikonfirmasi.';
            confirmButton.disabled = false;
        } catch (error) {
            message.textContent = error.message;
        }
    });
    confirmButton.addEventListener('click', async () => {
        confirmButton.disabled = true;
        message.textContent = 'Mengirim pesanan...';
        try {
            const response = await fetch(form.dataset.createUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                body: JSON.stringify(Object.fromEntries(new FormData(form).entries()))
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Pesanan belum dapat dibuat.');
            window.location.href = `${form.dataset.trackingUrl}?order=${encodeURIComponent(result.order_id)}`;
        } catch (error) {
            message.textContent = error.message;
            confirmButton.disabled = false;
        }
    });
});
