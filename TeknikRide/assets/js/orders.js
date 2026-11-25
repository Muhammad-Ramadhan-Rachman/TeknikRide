document.addEventListener('DOMContentLoaded', () => {
    const message = document.getElementById('order-action-message');
    const token = document.body.dataset.csrf;
    const endpoints = {
        accept: '/api/accept_order.php',
        decline: '/api/decline_order.php',
        status: '/api/update_order_status.php',
        payment: '/api/confirm_payment.php'
    };
    document.querySelectorAll('[data-action]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            const action = button.dataset.action;
            const payload = { order_id: button.dataset.orderId };
            if (action === 'status') payload.status = button.dataset.nextStatus;
            try {
                const response = await fetch(document.body.dataset.base + endpoints[action], {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Aksi belum dapat diproses.');
                message.textContent = result.message;
                window.location.reload();
            } catch (error) {
                message.textContent = error.message;
                button.disabled = false;
            }
        });
    });
});
