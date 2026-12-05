<?php

namespace App\Services\Discord;

/**
 * Proves that a request to the interactions endpoint really comes from Discord:
 * Discord signs "timestamp + raw body" with the Ed25519 key of the application
 * (https://discord.com/developers/docs/interactions/overview).
 */
final class InteractionSignature
{
    public function isValid(string $signature, string $timestamp, string $body): bool
    {
        $publicKey = (string) config('services.discord.public_key');

        // Without the PHP sodium extension or a public key nothing can be verified, so nothing is accepted.
        if (! function_exists('sodium_crypto_sign_verify_detached')) {
            return false;
        }

        if ($timestamp === '' || ! $this->isHex($publicKey, 64) || ! $this->isHex($signature, 128)) {
            return false;
        }

        return sodium_crypto_sign_verify_detached(hex2bin($signature), $timestamp.$body, hex2bin($publicKey));
    }

    private function isHex(string $value, int $length): bool
    {
        return strlen($value) === $length && ctype_xdigit($value);
    }
}
