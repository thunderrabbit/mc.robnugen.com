<?php

declare(strict_types=1);

namespace Auth;

/**
 * The remember-me login cookie's name and setcookie() options, so setting
 * and killing it can't drift apart.
 */
final class CookieOptions
{
    /**
     * Browsers accept a cookie whose name starts with this only over HTTPS,
     * with Path=/ and with no Domain attribute, and refuse it otherwise. That
     * turns "host-only" from something build() intends into something a
     * sibling subdomain cannot undo by setting a cookie of the same name.
     */
    public const string HOST_PREFIX = '__Host-';

    /**
     * The cookie's name as the browser sees it: the site's configured name
     * behind the __Host- prefix. A name that already has the prefix is left
     * alone, so a site_config.php may spell it out.
     */
    public static function name(string $configured_name): string
    {
        if (str_starts_with($configured_name, self::HOST_PREFIX)) {
            return $configured_name;
        }
        return self::HOST_PREFIX . $configured_name;
    }

    /**
     * Options for setcookie()'s array form.
     *
     * `secure` is required by the __Host- prefix; `httponly` keeps the
     * login token out of document.cookie.
     *
     * There is no `domain` key, on purpose. A cookie with a Domain attribute
     * goes to every subdomain of that domain, and any of them may overwrite
     * it; without one it belongs to the exact host that set it.
     *
     * @return array{expires: int, path: string, secure: bool, httponly: bool, samesite: 'Strict'}
     */
    public static function build(int $expires): array
    {
        return [
            'expires' => $expires,
            'path' => '/',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ];
    }
}
