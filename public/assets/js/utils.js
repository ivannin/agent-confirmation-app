const Utils = {
    formatCountdown(seconds) {
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return `${m}:${String(s).padStart(2, '0')}`;
    },

    startCountdown(element, expiresTimestamp, warningSeconds = 120) {
        const tick = () => {
            const remaining = Math.max(0, expiresTimestamp - Math.floor(Date.now() / 1000));

            if (remaining <= 0) {
                element.textContent = 'Срок действия истёк';
                element.classList.add('countdown--warning');
                return;
            }

            element.textContent = `Истечёт через ${this.formatCountdown(remaining)}`;

            element.classList.toggle('countdown--warning', remaining < warningSeconds);
            element.classList.toggle('countdown--urgent', remaining < 30);

            setTimeout(tick, 1000);
        };

        tick();
    },

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast--${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    },

    async fetchJson(url, options = {}) {
        const response = await fetch(url, {
            headers: { 'Content-Type': 'application/json', ...options.headers },
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.error || `HTTP ${response.status}`);
        }
        return data;
    },
};
