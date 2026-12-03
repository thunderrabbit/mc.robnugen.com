<?php

# Must include here because DH runs FastCGI https://www.phind.com/search?cache=zfj8o8igbqvaj8cm91wp1b7k
# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/prepend.php';

/**
 * Set up by prepend.php.
 *
 * @var \Config\Settings $config
 * @var int $admin_count
 * @var \Auth\IsLoggedIn $is_logged_in
 */

if ($is_logged_in->isLoggedIn()) {
    // We logged in.. yay!
    header(header: "Location: /");
    exit;
}

$page = new \Template(config: $config, admin_count: $admin_count);
$page->setTemplate("layout/welcome_base.tpl.php");
$page->set("page_title", "Log In - Minecraft Coordinate Visualizer");

// Get the inner content
$inner_page = new \Template(config: $config, admin_count: $admin_count);
$inner_page->setTemplate("login/login_content.tpl.php");

// Check if user just registered
$show_success = isset($_GET['registered']) && $_GET['registered'] === '1';
$inner_page->set("show_success_message", $show_success);
$inner_page->set("show_throttled_message", $is_logged_in->wasThrottled());

$page->set("page_content", $inner_page->grabTheGoods());

$page->echoToScreen();
exit;
