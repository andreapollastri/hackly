<?php

namespace App\Support;

/**
 * Target domains: what users paste (URLs, ports, trailing dots) becomes a bare host name.
 */
class Domains
{
    public const PATTERN = '/^(?!-)(?:[a-z0-9-]{1,63}\.)+[a-z]{2,63}$/i';

    public const MESSAGE = 'Enter a domain name such as example.com — no scheme, path or IP address.';

    public static function normalize(string $value): string
    {
        $value = strtolower(trim($value));
        $value = (string) preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $value);
        $value = explode('/', $value, 2)[0];
        $value = explode('?', $value, 2)[0];
        $value = explode('#', $value, 2)[0];
        $value = (string) preg_replace('/^[^@]*@/', '', $value);
        $value = (string) preg_replace('/:\d+$/', '', $value);

        return rtrim($value, '.');
    }
}
