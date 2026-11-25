document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.menu-toggle');
    const nav = document.querySelector('.top-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => button.closest('[role="alert"]')?.remove());
    });
    const area = document.getElementById('notification-area');
    if (area && document.body.dataset.base && document.body.dataset.authenticated === 'true') {
        const poll = async () => {
            try {
                const response = await fetch(`${document.body.dataset.base}/api/notifications.php`);
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Notifikasi tidak dapat dimuat.');
                result.notifications.forEach((item) => {
                    const notice = document.createElement('div');
                    notice.className = 'notice notification-toast';
                    notice.setAttribute('role', 'status');
                    notice.textContent = item.message;
                    area.appendChild(notice);
                    window.setTimeout(() => notice.remove(), 7000);
                });
            } catch (error) {
                let errorNotice = area.querySelector('[data-notification-error]');
                if (!errorNotice) {
                    errorNotice = document.createElement('div');
                    errorNotice.className = 'notice notice-error notification-toast';
                    errorNotice.dataset.notificationError = 'true';
                    errorNotice.setAttribute('role', 'status');
                    area.appendChild(errorNotice);
                }
                errorNotice.textContent = error.message;
            }
        };
        poll();
        window.setInterval(poll, 5000);
    }
});
