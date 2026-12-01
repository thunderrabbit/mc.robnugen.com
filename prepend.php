<?php

const SENTIMENTAL_VERSION = "MG Steps";

require_once __DIR__ . '/classes/Mlaphp/Autoloader.php';
// create autoloader instance and register the method with SPL
$autoloader = new \Mlaphp\Autoloader();
spl_autoload_register($autoloader->load(...));

// Errors go to the log until Config says otherwise, below.
\Security\ErrorOutput::hide();

// Before any output, so the error pages carry them too.
\Security\Headers::send();

\Auth\Session::start();

$mla_request = new \Mlaphp\Request();

try {
    $config = new \Config();
    // @phpstan-ignore catch.neverThrown (the autoloader throws when Config.php is missing)
} catch (\Exception $e) {
    // The message names paths: log it, don't show it.
    error_log("Couldn't create Config cause " . $e->getMessage());
    http_response_code(503);
    echo "<h1>Site unavailable</h1><p>This site is not configured yet.</p>";
    exit;
}

// A Config.php older than $display_errors has no such property.
$show_errors = (get_object_vars($config)['display_errors'] ?? false) === true;
if ($show_errors) {
    \Security\ErrorOutput::show();
}

$mla_database = \Database\Base::getPDO($config);
// Check if the database exists and is accessible
$dbExistaroo = new \Database\DBExistaroo(
    config: $config,
    pdo: $mla_database,
);

$errors = $dbExistaroo->checkaroo();

$uri_path = $_SERVER['REQUEST_URI'] ?? '';

if (
    !empty($errors)
    && $errors[0] == "YallGotAnyMoreOfThemUsers"
    && $uri_path != "/login/register.php"
) {
    header(header: "Location: /login/register.php");
    exit;
}


if (!empty($errors)) {
    // These name the database. The operator reads them in the error log,
    // or on screen with $display_errors on.
    foreach ($errors as $error) {
        error_log("Setup problem: " . $error);
    }
    http_response_code(503);
    echo "<h1>Site unavailable</h1>";
    if ($show_errors) {
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>" . htmlspecialchars($error) . "</li>";
        }
        echo "</ul>";
    }
    exit;
}

$is_logged_in = new \Auth\IsLoggedIn(
    $mla_database,
    $config,
    new \Auth\LoginThrottle($mla_database),
);
$is_logged_in->checkLogin($mla_request);

// Count what waits for an admin: pending migrations plus due notifications.
// Ask again here: the list checkaroo() built is from before its auto-apply,
// so it can be stale. Nobody else is counted, and no query runs.
$admin_count = 0;
if ($is_logged_in->isLoggedIn() && $is_logged_in->isAdmin()) {
    $admin_count = count($dbExistaroo->getPendingMigrations())
        + new \Admin\Notifications($mla_database)->dueCount();
}
