document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.account-page');
    if (!page) return;

    const token = page.dataset.token;
    const expires = parseInt(page.dataset.expires, 10);
    const countdown = document.getElementById('account-countdown');
    const addBtn = document.getElementById('add-passkey');

    Utils.startCountdown(countdown, expires);

    if (countdown) {
        const originalFormat = Utils.formatCountdown;
        const tick = () => {
            const remaining = Math.max(0, expires - Math.floor(Date.now() / 1000));
            countdown.textContent = remaining <= 0
                ? 'Сессия истекла'
                : `Сессия истечёт через ${originalFormat(remaining)}`;
            if (remaining > 0) setTimeout(tick, 1000);
        };
        tick();
    }

    addBtn?.addEventListener('click', async () => {
        if (addBtn.disabled) return;

        if (!PasskeyService.isSupported()) {
            Utils.showToast('Ваш браузер не поддерживает Passkey', 'error');
            return;
        }

        addBtn.disabled = true;
        const originalText = addBtn.textContent;
        addBtn.textContent = 'Регистрация...';

        try {
            const options = await Utils.fetchJson('/passkey/register/options', {
                method: 'POST',
                body: JSON.stringify({ token }),
            });

            const publicKey = {
                ...options.publicKey,
                challenge: PasskeyService.base64urlToBuffer(options.publicKey.challenge),
                user: {
                    ...options.publicKey.user,
                    id: PasskeyService.base64urlToBuffer(options.publicKey.user.id),
                },
            };

            const credential = await navigator.credentials.create({ publicKey });
            await Utils.fetchJson('/passkey/register/verify', {
                method: 'POST',
                body: JSON.stringify({
                    token,
                    credential: {
                        id: credential.id,
                        rawId: PasskeyService.bufferToBase64url(credential.rawId),
                        type: credential.type,
                        response: {
                            attestationObject: PasskeyService.bufferToBase64url(credential.response.attestationObject),
                            clientDataJSON: PasskeyService.bufferToBase64url(credential.response.clientDataJSON),
                        },
                    },
                }),
            });

            Utils.showToast('Passkey добавлен', 'success');
            location.reload();
        } catch (err) {
            Utils.showToast(err.message || 'Не удалось добавить Passkey', 'error');
            addBtn.disabled = false;
            addBtn.textContent = originalText;
        }
    });

    document.querySelectorAll('.passkey-delete-form').forEach(form => {
        form.addEventListener('submit', e => {
            if (!confirm('Удалить этот ключ? Это действие нельзя отменить.')) {
                e.preventDefault();
            }
        });
    });
});
