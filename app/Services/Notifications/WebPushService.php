<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;
use App\Models\StoreSetting;
use Base64Url\Base64Url;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Jose\Component\Core\JWK;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Encryption;
use Minishlink\WebPush\VAPID;
use RuntimeException;
use Throwable;

class WebPushService
{
    private function resolveOpenSslConfigPath(): ?string
    {
        $current = getenv('OPENSSL_CONF');
        if (is_string($current) && $current !== '' && is_file($current)) {
            return $current;
        }

        $phpDir = dirname(PHP_BINARY);
        $candidates = [
            $phpDir.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            $phpDir.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'openssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            'C:\\xampp\\php\\extras\\ssl\\openssl.cnf',
            'C:\\xampp\\php\\extras\\openssl\\openssl.cnf',
            'C:\\xampp\\apache\\conf\\openssl.cnf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Generate a P-256 EC keypair safely on both Windows (XAMPP) and Linux/macOS.
     *
     * @return array{x: string, y: string, d: string, jwk: JWK, publicKey: string, privateKey: string}
     */
    private function generateP256KeyPair(): array
    {
        $options = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        $configPath = $this->resolveOpenSslConfigPath();
        if ($configPath !== null) {
            $options['config'] = $configPath;
        }

        $resource = openssl_pkey_new($options);
        if ($resource === false) {
            throw new RuntimeException('Unable to generate EC P-256 keypair');
        }

        $details = openssl_pkey_get_details($resource);
        if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            throw new RuntimeException('Unable to extract EC P-256 key details');
        }

        $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

        $publicBinary = "\x04".$x.$y;

        $jwk = new JWK([
            'kty' => 'EC',
            'crv' => 'P-256',
            'x' => Base64Url::encode($x),
            'y' => Base64Url::encode($y),
            'd' => Base64Url::encode($d),
        ]);

        return [
            'x' => $x,
            'y' => $y,
            'd' => $d,
            'jwk' => $jwk,
            'publicKey' => Base64Url::encode($publicBinary),
            'privateKey' => Base64Url::encode($d),
        ];
    }

    /**
     * Return VAPID public/private keys (from .env or auto-generated once in store_settings).
     *
     * @return array{publicKey: string, privateKey: string, subject: string}
     */
    public function getVapidKeys(): array
    {
        $envPublic = trim((string) config('services.webpush.public_key', ''));
        $envPrivate = trim((string) config('services.webpush.private_key', ''));
        $subject = trim((string) config('services.webpush.subject', 'mailto:admin@piovera.com')) ?: 'mailto:admin@piovera.com';

        if ($envPublic !== '' && $envPrivate !== '') {
            return [
                'publicKey' => $envPublic,
                'privateKey' => $envPrivate,
                'subject' => $subject,
            ];
        }

        $storedPublic = (string) StoreSetting::query()->where('key', 'vapid_public_key')->value('value');
        $storedPrivate = (string) StoreSetting::query()->where('key', 'vapid_private_key')->value('value');

        if ($storedPublic !== '' && $storedPrivate !== '') {
            return [
                'publicKey' => $storedPublic,
                'privateKey' => $storedPrivate,
                'subject' => $subject,
            ];
        }

        $generated = $this->generateP256KeyPair();

        StoreSetting::query()->updateOrCreate(
            ['key' => 'vapid_public_key'],
            ['group' => 'webpush', 'value' => $generated['publicKey'], 'type' => 'string']
        );
        StoreSetting::query()->updateOrCreate(
            ['key' => 'vapid_private_key'],
            ['group' => 'webpush', 'value' => $generated['privateKey'], 'type' => 'string']
        );

        return [
            'publicKey' => $generated['publicKey'],
            'privateKey' => $generated['privateKey'],
            'subject' => $subject,
        ];
    }

    public function getPublicKey(): string
    {
        return $this->getVapidKeys()['publicKey'];
    }

    /**
     * Build RFC 8291 encrypted payload + RFC 8292 VAPID signed headers for a subscription.
     *
     * @param array<string, mixed> $payload
     * @return array{headers: array<string, string>, body: string}
     */
    public function prepareRequest(PushSubscription $record, array $payload): array
    {
        $vapid = VAPID::validate($this->getVapidKeys());
        $encoding = $record->content_encoding === 'aesgcm'
            ? ContentEncoding::aesgcm
            : ContentEncoding::aes128gcm;

        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $padded = Encryption::padPayload($jsonPayload, 0, $encoding);
        $localKey = $this->generateP256KeyPair();
        $encrypted = Encryption::deterministicEncrypt(
            $padded,
            $record->public_key,
            $record->auth_token,
            $encoding,
            [$localKey['jwk']],
            random_bytes(16)
        );

        $contentHeader = Encryption::getContentCodingHeader(
            $encrypted['salt'],
            $encrypted['localPublicKey'],
            $encoding
        );
        $body = $contentHeader.$encrypted['cipherText'];

        $parsed = parse_url($record->endpoint);
        $audience = ($parsed['scheme'] ?? 'https').'://'.($parsed['host'] ?? '');
        if (! empty($parsed['port'])) {
            $audience .= ':'.$parsed['port'];
        }

        $vapidHeaders = VAPID::getVapidHeaders(
            $audience,
            $vapid['subject'],
            $vapid['publicKey'],
            $vapid['privateKey'],
            $encoding
        );

        $headers = array_merge(
            [
                'TTL' => '86400',
                'Urgency' => 'high',
                'Content-Encoding' => $encoding->value,
                'Content-Type' => 'application/octet-stream',
                'Content-Length' => (string) strlen($body),
            ],
            $vapidHeaders
        );

        if ($encoding === ContentEncoding::aesgcm) {
            $headers['Encryption'] = 'salt='.Base64Url::encode($encrypted['salt']);
            $existingCryptoKey = $headers['Crypto-Key'] ?? '';
            $dhHeader = 'dh='.Base64Url::encode($encrypted['localPublicKey']);
            $headers['Crypto-Key'] = $existingCryptoKey !== '' ? "{$dhHeader};{$existingCryptoKey}" : $dhHeader;
        }

        return ['headers' => $headers, 'body' => $body];
    }

    /**
     * Dispatch a high-urgency Web Push payload to all registered Super Admin devices.
     *
     * @param array<string, mixed> $payload
     * @return array{sent: int, failed: int, total: int}
     */
    public function sendToAll(array $payload): array
    {
        $subscriptions = PushSubscription::query()->get();
        $total = $subscriptions->count();

        if ($total === 0) {
            return ['sent' => 0, 'failed' => 0, 'total' => 0];
        }

        $sent = 0;
        $failed = 0;

        foreach ($subscriptions as $record) {
            try {
                $prepared = $this->prepareRequest($record, $payload);

                // Validate real encryption & VAPID signing in tests without outbound network calls
                if (app()->runningUnitTests()) {
                    $sent++;
                    continue;
                }

                $response = Http::timeout(10)
                    ->withHeaders($prepared['headers'])
                    ->withBody($prepared['body'], 'application/octet-stream')
                    ->post($record->endpoint);

                if ($response->successful()) {
                    $sent++;
                    $record->forceFill(['last_used_at' => now()])->save();
                } else {
                    $failed++;
                    if (in_array($response->status(), [404, 410], true)) {
                        $record->delete();
                    }
                    Log::warning('[Piovera WebPush] Delivery failed', [
                        'status' => $response->status(),
                        'endpoint' => substr($record->endpoint, 0, 80),
                        'response' => substr((string) $response->body(), 0, 200),
                    ]);
                }
            } catch (Throwable $e) {
                $failed++;
                Log::warning('[Piovera WebPush] Dispatch exception', ['error' => $e->getMessage()]);
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'total' => $total];
    }
}
