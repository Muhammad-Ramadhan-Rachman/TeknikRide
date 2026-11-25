document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('live-driver-rows');
    const message = document.getElementById('live-drivers-message');
    const mapElement = document.getElementById('driver-map');
    const center = JSON.parse(mapElement.dataset.center || 'null');
    const map = window.TeknikRideMap?.create('driver-map', center, Number(mapElement.dataset.zoom || 2));
    const markers = new Map();
    const refresh = async () => {
        try {
            const response = await fetch(`${document.body.dataset.base}/api/get_drivers.php`);
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Lokasi driver tidak dapat dimuat.');
            table.replaceChildren();
            const currentDrivers = new Set();
            result.drivers.forEach((driver) => {
                const key = `${driver.full_name}:${driver.plate_number || ''}`;
                currentDrivers.add(key);
                const row = document.createElement('tr');
                const values = [
                    driver.full_name,
                    driver.availability,
                    driver.vehicle_type || '—',
                    driver.plate_number || '—',
                    driver.latitude && driver.longitude ? `${driver.latitude}, ${driver.longitude}` : 'Belum ada GPS',
                    driver.updated_at || 'Belum tersedia'
                ];
                values.forEach((value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    row.appendChild(cell);
                });
                table.appendChild(row);
                if (map && driver.latitude && driver.longitude) {
                    const point = [Number(driver.latitude), Number(driver.longitude)];
                    let marker = markers.get(key);
                    if (marker) marker.setLatLng(point);
                    else {
                        const popup = document.createElement('span');
                        popup.textContent = driver.full_name;
                        marker = L.marker(point).addTo(map).bindPopup(popup);
                        markers.set(key, marker);
                    }
                }
            });
            markers.forEach((marker, key) => {
                if (!currentDrivers.has(key)) {
                    map.removeLayer(marker);
                    markers.delete(key);
                }
            });
            message.textContent = result.drivers.length
                ? `Menampilkan ${result.drivers.length} pengemudi yang online/bertugas. Pembaruan otomatis setiap 5 detik.`
                : 'Belum ada pengemudi online atau bertugas.';
        } catch (error) {
            message.textContent = error.message;
        }
    };
    refresh();
    window.setInterval(refresh, 5000);
});
