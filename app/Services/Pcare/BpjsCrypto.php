<?php

namespace App\Services\Pcare;

use App\Models\PcareConfig;

class BpjsCrypto
{
    /**
     * @return array<string, string>
     */
    public static function buildHeaders(PcareConfig $config, ?string $timestamp = null): array
    {
        $ts = $timestamp ?? (string) time();
        $consId = (string) $config->cons_id;
        $secretKey = (string) $config->secret_key;
        $appCode = $config->app_code ?: '095';

        $signature = base64_encode(hash_hmac('sha256', "{$consId}&{$ts}", $secretKey, true));
        $authorization = 'Basic ' . base64_encode("{$config->username}:{$config->password}:{$appCode}");

        return [
            'X-cons-id' => $consId,
            'X-timestamp' => $ts,
            'X-signature' => $signature,
            'X-authorization' => $authorization,
            'user_key' => (string) $config->user_key,
            'Accept' => 'application/json',
        ];
    }

    public static function decryptResponse(string $encrypted, string $consId, string $secretKey, string $timestamp): mixed
    {
        $keyString = "{$consId}{$secretKey}{$timestamp}";
        $keyHash = hex2bin(hash('sha256', $keyString));
        $iv = substr($keyHash, 0, 16);

        $decrypted = openssl_decrypt(base64_decode($encrypted), 'AES-256-CBC', $keyHash, OPENSSL_RAW_DATA, $iv);
        if ($decrypted === false) {
            throw new \RuntimeException('Gagal mendekripsi response BPJS PCare (AES-256-CBC).');
        }

        $decompressed = LzString::decompressFromEncodedURIComponent($decrypted);
        if ($decompressed === null || $decompressed === '') {
            return $decrypted;
        }

        $decoded = json_decode($decompressed, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $decompressed;
    }

    public static function encryptForTest(array|string $payload, string $consId, string $secretKey, string $timestamp): string
    {
        $json = is_array($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE) : $payload;
        $compressed = LzString::compressToEncodedURIComponent($json);

        $keyString = "{$consId}{$secretKey}{$timestamp}";
        $keyHash = hex2bin(hash('sha256', $keyString));
        $iv = substr($keyHash, 0, 16);

        $encrypted = openssl_encrypt($compressed, 'AES-256-CBC', $keyHash, OPENSSL_RAW_DATA, $iv);

        return base64_encode((string) $encrypted);
    }
}
