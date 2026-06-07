<?php

declare(strict_types=1);

namespace App\Services;

use App\Config;
use App\Logger;
use App\Models\AccountSession;
use App\Models\ConfirmationSession;
use App\WebAuthn\AuthenticatorData;
use App\WebAuthn\Base64Url;
use App\WebAuthn\CborDecoder;
use App\WebAuthn\ClientData;
use App\WebAuthn\CoseKey;
use App\WebAuthn\SignatureVerifier;
use RuntimeException;

final class PasskeyService
{
    private readonly Config $config;
    private readonly PasskeyRepository $repository;
    private readonly SessionService $sessionService;
    private readonly ConfirmationService $confirmationService;
    private readonly WebhookService $webhookService;

    public function __construct(
        ?Config $config = null,
        ?PasskeyRepository $repository = null,
        ?SessionService $sessionService = null,
        ?ConfirmationService $confirmationService = null,
        ?WebhookService $webhookService = null,
    ) {
        $this->config = $config ?? Config::getInstance();
        $this->repository = $repository ?? new PasskeyRepository();
        $this->sessionService = $sessionService ?? new SessionService();
        $this->confirmationService = $confirmationService ?? new ConfirmationService();
        $this->webhookService = $webhookService ?? new WebhookService();
    }

    /** @return array{publicKey: array<string, mixed>} */
    public function createRegistrationOptions(string $accountToken): array
    {
        $session = $this->requireActiveAccountSession($accountToken);
        $fresh = $this->sessionService->findAccountByToken($accountToken);
        $challenge = $fresh?->webauthnChallenge;

        if ($challenge === null || $challenge === '') {
            $challenge = $this->generateChallenge();
            $this->sessionService->setAccountChallenge($accountToken, $challenge);
        }

        $existing = $this->repository->findByUserEmail($session->userEmail);

        return [
            'publicKey' => [
                'challenge' => $challenge,
                'rp' => [
                    'name' => $this->config->get('WEBAUTHN_RP_NAME', 'Agent Confirmation'),
                    'id' => $this->rpId(),
                ],
                'user' => [
                    'id' => Base64Url::encode($this->userHandle($session->userEmail)),
                    'name' => $session->userEmail,
                    'displayName' => $session->userEmail,
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7],
                    ['type' => 'public-key', 'alg' => -257],
                ],
                'timeout' => 60000,
                'attestation' => 'none',
                'authenticatorSelection' => [
                    'residentKey' => 'preferred',
                    'userVerification' => 'required',
                ],
                'excludeCredentials' => array_map(
                    fn ($cred) => [
                        'type' => 'public-key',
                        'id' => $cred->credentialId,
                    ],
                    $existing,
                ),
            ],
        ];
    }

    /** @param array<string, mixed> $credential */
    public function verifyRegistration(string $accountToken, array $credential, string $origin): void
    {
        $session = $this->requireActiveAccountSession($accountToken);
        $fresh = $this->sessionService->findAccountByToken($accountToken);
        $storedChallenge = $fresh?->webauthnChallenge;

        if ($storedChallenge === null || $storedChallenge === '') {
            throw new RuntimeException('Registration challenge not found');
        }

        $clientDataJson = Base64Url::decode((string) ($credential['response']['clientDataJSON'] ?? ''));
        $attestationObject = Base64Url::decode((string) ($credential['response']['attestationObject'] ?? ''));

        $clientData = ClientData::parse($clientDataJson);
        $clientData->verify('webauthn.create', $storedChallenge, $origin);

        $attestation = CborDecoder::decode($attestationObject);

        if (!is_array($attestation) || ($attestation['fmt'] ?? '') !== 'none') {
            throw new RuntimeException('Unsupported attestation format');
        }

        $authDataBytes = $attestation['authData'] ?? null;

        if (!is_string($authDataBytes)) {
            throw new RuntimeException('Missing authenticator data');
        }

        $authData = new AuthenticatorData($authDataBytes);
        $authData->verifyRpId($this->rpId());
        $authData->verifyUserPresent();
        $authData->verifyUserVerified();

        $credentialIdRaw = $authData->credentialId();
        $coseBytes = $authData->cosePublicKey();

        if ($credentialIdRaw === null || $coseBytes === null) {
            throw new RuntimeException('Credential data missing from attestation');
        }

        $cose = CborDecoder::decode($coseBytes);

        if (!is_array($cose)) {
            throw new RuntimeException('Invalid COSE key');
        }

        $credentialId = Base64Url::encode($credentialIdRaw);
        $publicKeyPem = CoseKey::toPem($cose);

        if ($this->repository->findByCredentialId($credentialId) !== null) {
            throw new RuntimeException('Credential already registered');
        }

        $this->repository->save(
            $session->userEmail,
            $credentialId,
            $publicKeyPem,
            $authData->signCount(),
            'Passkey ' . gmdate('Y-m-d'),
        );

        $this->sessionService->setAccountChallenge($accountToken, '');
        Logger::info('Passkey registered', ['email' => $session->userEmail]);
    }

    /** @return array{publicKey: array<string, mixed>} */
    public function createAuthenticationOptions(string $confirmToken): array
    {
        $session = $this->requirePendingConfirmation($confirmToken);
        $credentials = $this->repository->findByUserEmail($session->userEmail);

        if ($credentials === []) {
            throw new RuntimeException('No passkeys registered for this user');
        }

        $fresh = $this->confirmationService->findByToken($confirmToken);
        $challenge = $fresh?->webauthnChallenge;

        if ($challenge === null || $challenge === '') {
            $challenge = $this->generateChallenge();
            $this->setConfirmationChallenge($confirmToken, $challenge);
        }

        return [
            'publicKey' => [
                'challenge' => $challenge,
                'timeout' => 60000,
                'rpId' => $this->rpId(),
                'allowCredentials' => array_map(
                    fn ($cred) => [
                        'type' => 'public-key',
                        'id' => $cred->credentialId,
                    ],
                    $credentials,
                ),
                'userVerification' => 'required',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $credential
     * @return array{success: bool, message?: string, attempts?: int}
     */
    public function verifyAuthentication(
        string $confirmToken,
        string $selectedCode,
        array $credential,
        string $origin,
    ): array {
        $session = $this->requirePendingConfirmation($confirmToken);
        $fresh = $this->confirmationService->findByToken($confirmToken);
        $storedChallenge = $fresh?->webauthnChallenge;

        if ($storedChallenge === null || $storedChallenge === '') {
            throw new RuntimeException('Authentication challenge not found');
        }

        $credentialId = (string) ($credential['rawId'] ?? '');

        if ($credentialId === '') {
            $credentialId = (string) ($credential['id'] ?? '');
        }

        $stored = $this->repository->findByCredentialId($credentialId)
            ?? (isset($credential['id']) ? $this->repository->findByCredentialId((string) $credential['id']) : null);

        if ($stored === null) {
            throw new RuntimeException('Unknown credential');
        }

        if (strcasecmp($stored->userEmail, $session->userEmail) !== 0) {
            throw new RuntimeException('Credential does not belong to user');
        }

        $clientDataJson = Base64Url::decode((string) ($credential['response']['clientDataJSON'] ?? ''));
        $authDataBytes = Base64Url::decode((string) ($credential['response']['authenticatorData'] ?? ''));
        $signature = Base64Url::decode((string) ($credential['response']['signature'] ?? ''));

        $clientData = ClientData::parse($clientDataJson);
        $clientData->verify('webauthn.get', $storedChallenge, $origin);

        $authData = new AuthenticatorData($authDataBytes);
        $authData->verifyRpId($this->rpId());
        $authData->verifyUserPresent();
        $authData->verifyUserVerified();

        if ($stored->signCount > 0 && $authData->signCount() <= $stored->signCount) {
            throw new RuntimeException('Sign count mismatch — possible cloned authenticator');
        }

        $signedData = $authDataBytes . hash('sha256', $clientDataJson, true);
        $algorithm = $this->detectAlgorithm($stored->publicKey);

        if (!SignatureVerifier::verify($signedData, $signature, $stored->publicKey, $algorithm)) {
            throw new RuntimeException('Invalid signature');
        }

        $this->repository->updateSignCount($stored->id, $authData->signCount());
        $this->setConfirmationChallenge($confirmToken, '');

        if (!hash_equals($session->shortCode, strtoupper($selectedCode))) {
            $attempts = $this->confirmationService->incrementAttempts($confirmToken);

            if ($attempts >= 2) {
                $this->confirmationService->updateStatus($confirmToken, 'failed');

                return [
                    'success' => false,
                    'message' => 'НЕВЕРНО, попросите агента выслать повторный запрос',
                    'attempts' => $attempts,
                ];
            }

            return [
                'success' => false,
                'message' => 'Подтверждение не выполнено',
                'attempts' => $attempts,
            ];
        }

        $this->confirmationService->updateStatus($confirmToken, 'confirmed');
        $this->webhookService->sendSuccess(
            $session->userEmail,
            $session->agentRequestId,
            $session->agentSessionId,
        );

        Logger::info('Confirmation successful', ['token' => $confirmToken]);

        return ['success' => true];
    }

    private function requireActiveAccountSession(string $token): AccountSession
    {
        $session = $this->sessionService->findAccountByToken($token);
        $session = $session ? $this->sessionService->expireAccountIfNeeded($session) : null;

        if ($session === null || !$session->isActive()) {
            throw new RuntimeException('Account session invalid or expired');
        }

        return $session;
    }

    private function requirePendingConfirmation(string $token): ConfirmationSession
    {
        $session = $this->confirmationService->findByToken($token);
        $session = $session ? $this->confirmationService->expireIfNeeded($session) : null;

        if ($session === null || !$session->isPending()) {
            throw new RuntimeException('Confirmation session invalid or expired');
        }

        return $session;
    }

    private function generateChallenge(): string
    {
        return Base64Url::encode(random_bytes(32));
    }

    private function rpId(): string
    {
        return $this->config->get('WEBAUTHN_RP_ID', 'localhost') ?? 'localhost';
    }

    private function userHandle(string $email): string
    {
        return hash('sha256', strtolower($email), true);
    }

    private function setConfirmationChallenge(string $token, string $challenge): void
    {
        $stmt = \App\Database::connection()->prepare(
            'UPDATE confirmation_sessions SET webauthn_challenge = :challenge WHERE token = :token',
        );
        $stmt->execute(['challenge' => $challenge, 'token' => $token]);
    }

    private function detectAlgorithm(string $publicKeyPem): int
    {
        $key = openssl_pkey_get_public($publicKeyPem);

        if ($key === false) {
            return -7;
        }

        $details = openssl_pkey_get_details($key);

        return ($details['type'] ?? OPENSSL_KEYTYPE_EC) === OPENSSL_KEYTYPE_RSA ? -257 : -7;
    }

    public static function resolveOrigin(?string $headerOrigin): string
    {
        $config = Config::getInstance();
        $appUrl = rtrim($config->get('APP_URL', 'http://localhost:8080') ?? 'http://localhost:8080', '/');

        if ($headerOrigin !== null && $headerOrigin !== '') {
            return rtrim($headerOrigin, '/');
        }

        return $appUrl;
    }
}
