<?php

# Must include here because DH runs FastCGI https://www.phind.com/search?cache=zfj8o8igbqvaj8cm91wp1b7k
# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/prepend.php';

/**
 * Set up by prepend.php.
 *
 * @var \Auth\IsLoggedIn $is_logged_in
 */

// Logging out changes state, so it takes a POST carrying the session's CSRF
// token. A GET (a link, an <img>, a redirect from another site) logs nobody
// out, and neither does a POST from a page that could not read our token.
$is_post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($is_post && new \Security\Csrf($_SESSION)->isValid($_POST[\Security\Csrf::FIELD] ?? null)) {
    $is_logged_in->logout();
}
header(header: "Location: /");
exit;
