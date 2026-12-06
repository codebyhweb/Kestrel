<?php

namespace Kestrel\Support;

/**
 * VSL: Crypto — hashing and encryption helpers.
 * 
 *   Crypto::hash($password)
 *   Crypto::encrypt($secret, $key)
 *   Crypto::decrypt($cipher, $key)
 *   Crypto::uuid()
 */
class Crypto
{
    /**
     * Hash a value (default SHA-256).
     */
    public static function hash(string $value, string $algo = 'sha256'): string
    {
        return hash($algo, $value);
    }

    /**
     * Hash a value using PHP's password API (bcrypt).
     */
    public static function hashPassword(string $value): string
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    /**
     * Verify a password hash.
     */
    public static function verifyPassword(string $value, string $hash): bool
    {
        return password_verify($value, $hash);
    }

    /**
     * Constant-time hash comparison.
     */
    public static function verifyHash(string $value, string $hash): bool
    {
        return hash_equals($hash, self::hash($value));
    }

    /**
     * Encrypt a value using AES-256-GCM.
     * Returns base64( iv(12) + tag(16) + ciphertext ).
     */
    public static function encrypt(string $value, string $key): string
    {
        $cipher = 'aes-256-gcm';
        $iv = random_bytes(openssl_cipher_iv_length($cipher));
        $tag = '';
        $encrypted = openssl_encrypt($value, $cipher, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false) {
            throw new \RuntimeException('Encryption failed');
        }
        return base64_encode($iv . $tag . $encrypted);
    }

    /**
     * Decrypt a value encrypted with encrypt().
     */
    public static function decrypt(string $payload, string $key): string
    {
        $raw = base64_decode($payload, true);
        if ($raw === false) {
            throw new \RuntimeException('Invalid cipher payload');
        }

        $cipher = 'aes-256-gcm';
        $ivLength = openssl_cipher_iv_length($cipher);
        $iv = substr($raw, 0, $ivLength);
        $tag = substr($raw, $ivLength, 16);
        $data = substr($raw, $ivLength + 16);

        $decrypted = openssl_decrypt($data, $cipher, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($decrypted === false) {
            throw new \RuntimeException('Decryption failed (bad key or tampered data)');
        }
        return $decrypted;
    }

    /**
     * HMAC signature.
     */
    public static function hmac(string $value, string $key, string $algo = 'sha256'): string
    {
        return hash_hmac($algo, $value, $key);
    }

    /**
     * Cryptographically secure random bytes (hex).
     */
    public static function random(int $bytes = 16): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function randomInt(int $min, int $max): int
    {
        return random_int($min, $max);
    }

    /**
     * A v4 UUID.
     */
    public static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // version 4
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // variant 10
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function base64Encode(string $value): string
    {
        return base64_encode($value);
    }

    public static function base64Decode(string $value): string
    {
        return base64_decode($value, true) ?: '';
    }
}
