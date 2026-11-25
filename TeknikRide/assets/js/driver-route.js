document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('driver-order-map');
    if (!mapElement || !window.TeknikRideMap) return;
    const map = window.TeknikRideMap.create(
        'driver-order-map',
        JSON.parse(mapElement.dataset.center || 'null'),
        Number(mapElement.dataset.zoom || 2)
    );
    if (!map) return;

    const message = document.getElementById('driver-route-message');
    const routeLayer = L.layerGroup().addTo(map);
    let selectedOrderId = null;
    let vehicleMarker = null;
    let refreshing = false;
    const coordinate = (latitude, longitude) => {
        const lat = Number(latitude);
        const lng = Number(longitude);
        return Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : null;
    };
    const refreshOrder = async (orderId) => {
        if (refreshing) return;
        refreshing = true;
        try {
            const url = `${document.body.dataset.base}/api/get_driver_order.php?order=${encodeURIComponent(orderId)}`;
            const response = await fetch(url);
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Rute tidak dapat dimuat.');
            const order = result.order;

            if (selectedOrderId !== String(order.id)) {
                selectedOrderId = String(order.id);
                routeLayer.clearLayers();
                vehicleMarker = null;
                const routePoints = Array.isArray(order.route_coordinates)
                    ? order.route_coordinates.map(([longitude, latitude]) => [Number(latitude), Number(longitude)])
                    : [];
                if (routePoints.length) {
                    L.polyline(routePoints, { color: '#237a57', weight: 5, opacity: .8 }).addTo(routeLayer);
                    L.marker([Number(order.pickup_lat), Number(order.pickup_lng)], {
                        icon: window.TeknikRideMap.locationIcon('pickup')
                    }).addTo(routeLayer).bindPopup(`Jemput: ${order.pickup_label}`);
                    L.marker([Number(order.dropoff_lat), Number(order.dropoff_lng)], {
                        icon: window.TeknikRideMap.locationIcon('dropoff')
                    }).addTo(routeLayer).bindPopup(`Tujuan: ${order.dropoff_label}`);
                    map.fitBounds(L.latLngBounds(routePoints), { padding: [28, 28] });
                }
            }

            let position = coordinate(order.driver_latitude, order.driver_longitude);
            if (order.status === 'arrived') position = coordinate(order.pickup_lat, order.pickup_lng);
            if (order.status === 'completed') position = coordinate(order.dropoff_lat, order.dropoff_lng);
            if (position) {
                if (!vehicleMarker) {
                    vehicleMarker = L.marker(position, {
                        icon: window.TeknikRideMap.vehicleIcon(order.vehicle_type)
                    }).addTo(routeLayer);
                } else {
                    vehicleMarker.setLatLng(position);
                    vehicleMarker.setIcon(window.TeknikRideMap.vehicleIcon(order.vehicle_type));
                }
                vehicleMarker.bindPopup(`Kendaraan Anda · status ${order.status}`);
                map.panTo(position);
            }
            message.textContent = `Rute order #${order.id} ditampilkan. Status: ${order.status}. ${
                order.driver_location_updated_at ? `GPS diperbarui ${order.driver_location_updated_at}.` : 'Menunggu lokasi GPS.'
            }`;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            refreshing = false;
        }
    };

    document.querySelectorAll('[data-show-route]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            message.textContent = 'Memuat rute perjalanan...';
            await refreshOrder(button.dataset.showRoute);
            button.disabled = false;
        });
    });

    const activeOrder = Array.from(document.querySelectorAll('[data-tracking-order]'))
        .find((card) => card.dataset.trackingOrder);
    if (activeOrder) {
        refreshOrder(activeOrder.dataset.trackingOrder);
        window.setInterval(() => {
            if (selectedOrderId) refreshOrder(selectedOrderId);
        }, 5000);
    }
});
