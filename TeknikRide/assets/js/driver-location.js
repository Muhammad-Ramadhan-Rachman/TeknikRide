document.addEventListener('DOMContentLoaded', () => {
    const config = document.getElementById('driver-location-config');
    if (!config || !navigator.geolocation) return;
    const endpoint = config.dataset.endpoint;
    const token = config.dataset.csrf;
    const message = document.getElementById('driver-location-message');
    let updating = false;
    const updateLocation = () => {
        if (updating) return;
        updating = true;
        navigator.geolocation.getCurrentPosition(async (position) => {
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                    body: JSON.stringify({ latitude: position.coords.latitude, longitude: position.coords.longitude })
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Lokasi gagal diperbarui.');
                if (message) message.textContent = 'Lokasi pengemudi diperbarui.';
            } catch (error) {
                if (message) message.textContent = error.message;
            } finally {
                updating = false;
            }
        }, (error) => {
            message.textContent = error.code === 1
                ? 'Izin GPS ditolak. Aktifkan izin lokasi untuk menerima pesanan terdekat.'
                : 'GPS tidak tersedia saat ini.';
            updating = false;
        }, { enableHighAccuracy: true, maximumAge: 3000, timeout: 10000 });
    };
    updateLocation();
    const timer = window.setInterval(updateLocation, 5000);
    window.addEventListener('beforeunload', () => window.clearInterval(timer));
});
