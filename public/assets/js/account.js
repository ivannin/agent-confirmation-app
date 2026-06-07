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

    document.querySelectorAll('.passkey-rename-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const item = btn.closest('.passkey-item');
            if (!item || item.dataset.editing === 'true') return;

            const credentialId = parseInt(item.dataset.credentialId, 10);
            const nameRow = item.querySelector('.passkey-name-row');
            const nameEl = item.querySelector('.passkey-name');
            const actions = item.querySelector('.passkey-actions');
            const currentName = nameEl.textContent;

            item.dataset.editing = 'true';
            actions.hidden = true;

            const form = document.createElement('form');
            form.className = 'passkey-rename-form';
            form.innerHTML = `
                <input type="text" class="passkey-name-input" maxlength="100" value="">
                <button type="submit" class="btn btn--primary btn--small">Сохранить</button>
                <button type="button" class="btn btn--secondary btn--small passkey-rename-cancel">Отмена</button>
            `;

            const input = form.querySelector('.passkey-name-input');
            input.value = currentName === 'Passkey' ? '' : currentName;

            nameRow.replaceChildren(form);

            const restoreView = (name) => {
                delete item.dataset.editing;
                nameRow.innerHTML = `<span class="passkey-name">${escapeHtml(name)}</span>`;
                actions.hidden = false;
                input.removeEventListener('keydown', onKeydown);
            };

            const onKeydown = (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    restoreView(currentName);
                }
            };

            input.addEventListener('keydown', onKeydown);
            input.focus();
            input.select();

            form.querySelector('.passkey-rename-cancel').addEventListener('click', () => {
                restoreView(currentName);
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const newName = input.value.trim();
                const saveBtn = form.querySelector('[type="submit"]');
                saveBtn.disabled = true;

                try {
                    const result = await Utils.fetchJson(`/account/${token}/passkey/rename`, {
                        method: 'POST',
                        body: JSON.stringify({
                            credential_id: credentialId,
                            name: newName,
                        }),
                    });

                    restoreView(result.name);
                    Utils.showToast('Имя ключа обновлено', 'success');
                } catch (err) {
                    Utils.showToast(err.message || 'Не удалось переименовать ключ', 'error');
                    saveBtn.disabled = false;
                    input.focus();
                }
            });
        });
    });
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
