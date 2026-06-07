document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.confirm-page');
    if (!page) return;

    const token = page.dataset.token;
    const expires = parseInt(page.dataset.expires, 10);
    const countdown = document.getElementById('countdown');
    const codeCards = page.querySelectorAll('.code-card');
    const stepCode = document.getElementById('step-code');
    const stepPasskey = document.getElementById('step-passkey');
    const stepResult = document.getElementById('step-result');
    const resultCard = document.getElementById('result-card');
    const retryBtn = document.getElementById('passkey-retry');
    const steps = page.querySelectorAll('.step');

    let selectedCode = null;
    let isAuthenticating = false;

    Utils.startCountdown(countdown, expires);

    function goToStep(n) {
        [stepCode, stepPasskey, stepResult].forEach((el, i) => {
            el.classList.toggle('step-panel--active', i === n - 1);
        });
        steps.forEach((s, i) => {
            s.classList.toggle('step--active', i === n - 1);
            s.classList.toggle('step--done', i < n - 1);
        });
    }

    function showResult(type, heading, message) {
        const iconClass = type === 'success' ? 'icon-circle--success' : 'icon-circle--error';
        const icon = type === 'success'
            ? '<path d="M20 6 9 17l-5-5"/>'
            : '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>';

        resultCard.innerHTML = `
            <div class="icon-circle ${iconClass}">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">${icon}</svg>
            </div>
            <h2 class="heading">${heading}</h2>
            <p class="text-secondary">${message}</p>
        `;
        goToStep(3);
    }

    async function startPasskeyAuth() {
        if (isAuthenticating) return;
        isAuthenticating = true;

        if (!PasskeyService.isSupported()) {
            isAuthenticating = false;
            showResult('error', 'Не поддерживается', 'Ваш браузер не поддерживает Passkey');
            return;
        }

        try {
            const options = await PasskeyService.getAuthOptions(token, selectedCode);
            const credential = await PasskeyService.authenticate(options.publicKey);
            const result = await PasskeyService.verifyAuth(token, selectedCode, credential);

            if (result.success) {
                showResult('success', 'Подтверждено', 'Агент получил уведомление');
            } else if (result.attempts >= 2) {
                codeCards.forEach(c => c.disabled = true);
                showResult('error', 'НЕВЕРНО', 'Попросите агента выслать повторный запрос');
            } else {
                showResult('error', 'Неверный код', 'Выберите код, который сообщил вам агент. Осталась ещё одна попытка.');
                setTimeout(() => {
                    goToStep(1);
                    codeCards.forEach(c => {
                        c.disabled = false;
                        c.classList.remove('code-card--selected');
                    });
                }, 2000);
            }
        } catch (err) {
            if (err.name === 'NotAllowedError') {
                goToStep(2);
            } else {
                const msg = err.message || 'Не удалось выполнить аутентификацию';
                if (msg.includes('passkeys') || msg.includes('Passkey') || msg.includes('403')) {
                    showResult('error', 'Нет ключей', 'Сначала добавьте Passkey в личном кабинете');
                } else {
                    showResult('error', 'Ошибка', msg);
                }
            }
        } finally {
            isAuthenticating = false;
        }
    }

    codeCards.forEach(card => {
        card.addEventListener('click', () => {
            if (card.disabled || isAuthenticating) return;

            codeCards.forEach(c => c.classList.remove('code-card--selected'));
            card.classList.add('code-card--selected');
            selectedCode = card.dataset.code;
            codeCards.forEach(c => { c.disabled = true; });

            goToStep(2);
            startPasskeyAuth().finally(() => {
                if (!document.querySelector('#step-result.step-panel--active')) {
                    codeCards.forEach(c => { c.disabled = false; });
                }
            });
        });
    });

    retryBtn?.addEventListener('click', () => {
        if (selectedCode) startPasskeyAuth();
    });
});
