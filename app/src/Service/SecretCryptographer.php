<?php

namespace App\Service;

class SecretCryptographer
{
    private const CIPHER = 'aes-256-gcm';

    public function __construct(
        private readonly string $appSecret,
    ) {
    }

    public function encryptString(string $plaintext): string
    {
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = random_bytes($ivLength);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->key(),
            \OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if (false === $ciphertext) {
            throw new \RuntimeException('Unable to encrypt secret payload.');
        }

        return base64_encode(json_encode([
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'value' => base64_encode($ciphertext),
        ], \JSON_THROW_ON_ERROR));
    }

    public function decryptString(?string $payload): ?string
    {
        if (null === $payload || '' === $payload) {
            return null;
        }

        $decoded = json_decode(base64_decode($payload, true) ?: '', true, 512, \JSON_THROW_ON_ERROR);
        $plaintext = openssl_decrypt(
            base64_decode((string) $decoded['value'], true) ?: '',
            self::CIPHER,
            $this->key(),
            \OPENSSL_RAW_DATA,
            base64_decode((string) $decoded['iv'], true) ?: '',
            base64_decode((string) $decoded['tag'], true) ?: ''
        );

        if (false === $plaintext) {
            throw new \RuntimeException('Unable to decrypt secret payload.');
        }

        return $plaintext;
    }

    /** @param array<string, mixed> $payload */
    public function encryptArray(array $payload): string
    {
        return $this->encryptString(json_encode($payload, \JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    public function decryptArray(?string $payload): array
    {
        $plaintext = $this->decryptString($payload);
        if (null === $plaintext) {
            return [];
        }

        $decoded = json_decode($plaintext, true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($decoded) ? $decoded : [];
    }

    private function key(): string
    {
        return hash('sha256', $this->appSecret, true);
    }
}
