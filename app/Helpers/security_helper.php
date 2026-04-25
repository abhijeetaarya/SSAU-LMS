<?php

/**
 * Encrypt a string for use in URLs.
 *
 * Keys are read from .env (security.encryption_key, security.iv, security.encryption_method).
 * Backward-compatible with the original security.ini-based implementation.
 */
function encrypt_url(string $string): string
{
    $key    = hash('sha256', (string) env('security.encryption_key'));
    $iv     = substr(hash('sha256', (string) env('security.iv')), 0, 16);
    $method = (string) env('security.encryption_method', 'aes-256-cbc');

    $result = openssl_encrypt($string, $method, $key, 0, $iv);

    return base64_encode($result);
}

/**
 * Decrypt a string that was encrypted with encrypt_url().
 */
function decrypt_url(string $string): string|false
{
    $key    = hash('sha256', (string) env('security.encryption_key'));
    $iv     = substr(hash('sha256', (string) env('security.iv')), 0, 16);
    $method = (string) env('security.encryption_method', 'aes-256-cbc');

    return openssl_decrypt(base64_decode($string), $method, $key, 0, $iv);
}
