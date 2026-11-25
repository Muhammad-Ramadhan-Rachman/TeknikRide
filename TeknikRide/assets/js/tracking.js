document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('tracking-map');
    if (!mapElement || !window.TeknikRideMap) return;
    const center = JSON.parse(mapElement.dataset.center || 'null');
    const map = window.TeknikRideMap.create('tracking-map', center, Number(mapElement.dataset.zoom || 2));
    const base = mapElement.dataset.base;
    const notice = document.getElementById('tracking-message');
    const statusText = document.getElementById('live-order-status');
    const driverDetails = document.getElementById('driver-details');
    const orderId = new URLSearchParams(window.location.search).get('order');
    const cancelButton = document.getElementById('cancel-order');
    const ratingForm = document.getElementById('rating-form');
    const token = cancelButton?.dataset.csrf || ratingForm?.dataset.csrf;
    let driverMarker = null;
    let routeLine = null;
    let pickupMarker = null;
    let dropoffMarker = null;
    let routeLoaded = false;
    const refresh = async () => {
        try {
            const routeQuery = routeLoaded ? '' : '&include_route=1';
            const response = await fetch(`${base}/api/get_order_status.php?order=${encodeURIComponent(orderId)}${routeQuery}`);
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Status pesanan tidak dapat dimuat.');
            const order = data.order;
            routeLoaded = true;
            statusText.textContent = `Status: ${order.status}`;
            if (order.driver_name) {
                driverDetails.hidden = false;
                driverDetails.textContent = `Pengemudi: ${order.driver_name} · ${order.driver_phone} · ${order.driver_vehicle_type} ${order.driver_vehicle_brand} ${order.driver_vehicle_model} (${order.driver_plate_number})`;
            } else {
                driverDetails.hidden = true;
            }
            if (map && !routeLine && order.route_coordinates?.length) {
                routeLine = L.polyline(order.route_coordinates.map(([longitude, latitude]) => [latitude, longitude]), {
                    color: '#237a57', weight: 5, opacity: 0.75
                }).addTo(map);
                pickupMarker = L.marker([Number(order.pickup_lat), Number(order.pickup_lng)], {
                    icon: window.TeknikRideMap.locationIcon('pickup')
                }).addTo(map).bindPopup('Titik jemput');
                dropoffMarker = L.marker([Number(order.dropoff_lat), Number(order.dropoff_lng)], {
                    icon: window.TeknikRideMap.locationIcon('dropoff')
                }).addTo(map).bindPopup('Titik tujuan');
                map.fitBounds(routeLine.getBounds(), { padding: [24, 24] });
            }
            let driverPosition = order.latitude !== null && order.longitude !== null
                ? [Number(order.latitude), Number(order.longitude)]
                : null;
            if (order.status === 'arrived') driverPosition = [Number(order.pickup_lat), Number(order.pickup_lng)];
            if (order.status === 'completed') driverPosition = [Number(order.dropoff_lat), Number(order.dropoff_lng)];
            if (map && driverPosition && driverPosition.every(Number.isFinite)) {
                const position = driverPosition;
                if (driverMarker) driverMarker.setLatLng(position);
                else {
                    driverMarker = L.marker(position, {
                        icon: window.TeknikRideMap.vehicleIcon(order.driver_vehicle_type || order.vehicle_type)
                    }).addTo(map);
                }
                driverMarker.setIcon(window.TeknikRideMap.vehicleIcon(order.driver_vehicle_type || order.vehicle_type));
                driverMarker.bindPopup('Posisi kendaraan pengemudi');
                map.setView(position, Math.max(map.getZoom(), 15));
                notice.textContent = order.status === 'completed'
                    ? 'Pengemudi telah sampai di titik tujuan.'
                    : `Posisi pengemudi diperbarui ${order.location_updated_at || 'barusan'}.`;
            } else if (order.latitude && order.longitude && !map) {
                notice.textContent = 'Titik tengah peta belum dikonfigurasi. Posisi tersedia di data pesanan, tetapi tidak dapat dipetakan.';
            } else {
                notice.textContent = order.driver_id ? 'Pengemudi belum mengirim posisi GPS.' : 'Pesanan masih menunggu pengemudi.';
            }
        } catch (error) {
            notice.textContent = error.message;
        }
    };
    refresh();
    window.setInterval(refresh, 5000);
    cancelButton?.addEventListener('click', async () => {
        cancelButton.disabled = true;
        try {
            const response = await fetch(`${base}/api/cancel_order.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                body: JSON.stringify({ order_id: cancelButton.dataset.orderId })
            });
            const result = await response.json();
            document.getElementById('tracking-action-message').textContent = result.message;
            if (!response.ok) throw new Error(result.message);
            window.location.reload();
        } catch (error) {
            document.getElementById('tracking-action-message').textContent = error.message;
            cancelButton.disabled = false;
        }
    });
    ratingForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(ratingForm).entries());
        const response = await fetch(ratingForm.dataset.endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': ratingForm.dataset.csrf },
            body: JSON.stringify({ ...fields, order_id: ratingForm.dataset.orderId })
        });
        const result = await response.json();
        document.getElementById('tracking-action-message').textContent = result.message;
        if (response.ok) window.location.reload();
    });
});
