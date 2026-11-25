document.addEventListener('DOMContentLoaded', () => {
    const accountType = document.querySelector('[data-account-type]');
    const driverFields = document.querySelector('[data-driver-fields]');
    const updateDriverFields = () => {
        if (!accountType || !driverFields) return;
        const enabled = accountType.value === 'driver';
        driverFields.hidden = !enabled;
        driverFields.querySelectorAll('[data-driver-required]').forEach((field) => {
            field.required = enabled;
            field.disabled = !enabled;
        });
    };
    accountType?.addEventListener('change', updateDriverFields);
    updateDriverFields();

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.textContent = visible ? 'Sembunyikan' : 'Lihat';
            button.setAttribute('aria-pressed', String(visible));
        });
    });
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.reportValidity()) event.preventDefault();
            const password = form.querySelector('[name="password"]');
            const confirmation = form.querySelector('[name="password_confirmation"]');
            if (password && confirmation && password.value !== confirmation.value) {
                confirmation.setCustomValidity('Konfirmasi password belum sama.');
                confirmation.reportValidity();
                event.preventDefault();
            } else if (confirmation) {
                confirmation.setCustomValidity('');
            }
        });
    });
});
