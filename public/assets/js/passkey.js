const PasskeyService = {
    isSupported() {
        return window.PublicKeyCredential !== undefined;
    },

    bufferToBase64url(buffer) {
        const bytes = new Uint8Array(buffer);
        let str = '';
        bytes.forEach(b => str += String.fromCharCode(b));
        return btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    },

    base64urlToBuffer(base64url) {
        const base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
        const pad = base64.length % 4 === 0 ? '' : '='.repeat(4 - base64.length % 4);
        const binary = atob(base64 + pad);
        const bytes = new Uint8Array(binary.length);
        for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
        return bytes.buffer;
    },

    async getAuthOptions(confirmToken, selectedCode) {
        return Utils.fetchJson('/passkey/auth/options', {
            method: 'POST',
            body: JSON.stringify({ token: confirmToken, selected_code: selectedCode }),
        });
    },

    async verifyAuth(confirmToken, selectedCode, credential) {
        const response = await fetch('/passkey/auth/verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                token: confirmToken,
                selected_code: selectedCode,
                credential: {
                    id: credential.id,
                    rawId: this.bufferToBase64url(credential.rawId),
                    type: credential.type,
                    response: {
                        authenticatorData: this.bufferToBase64url(credential.response.authenticatorData),
                        clientDataJSON: this.bufferToBase64url(credential.response.clientDataJSON),
                        signature: this.bufferToBase64url(credential.response.signature),
                        userHandle: credential.response.userHandle
                            ? this.bufferToBase64url(credential.response.userHandle)
                            : null,
                    },
                },
            }),
        });
        const data = await response.json().catch(() => ({}));

        // 422 = Passkey OK, wrong code — return body for retry UI
        if (response.ok || response.status === 422) {
            return data;
        }

        throw new Error(data.error || `HTTP ${response.status}`);
    },

    async authenticate(options) {
        const publicKey = {
            ...options,
            challenge: this.base64urlToBuffer(options.challenge),
            allowCredentials: (options.allowCredentials || []).map(c => ({
                ...c,
                id: this.base64urlToBuffer(c.id),
            })),
        };
        return navigator.credentials.get({ publicKey });
    },
};
