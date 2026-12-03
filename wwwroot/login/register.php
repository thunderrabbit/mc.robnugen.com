<?php

// This is only run if users table is empty
// We do *not* include prepend.php because
// it would cause a circular dependency

# Extract DreamHost project root: /home/username/domain.com
preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
include_once $matches[1] . '/classes/Mlaphp/Autoloader.php';
// create autoloader instance and register the method with SPL
$autoloader = new \Mlaphp\Autoloader();
spl_autoload_register($autoloader->load(...));

// This page runs without prepend.php, so it checks the PHP floor itself.
\Version\Php::requireFloor();

// Errors go to the log until Config says otherwise, below.
\Security\ErrorOutput::hide();

// This page runs without prepend.php, so it sends them itself.
\Security\Headers::send();

$mla_request = new \Mlaphp\Request();

try {
    $config = \Config\Loader::load($matches[1]);
} catch (\Config\EConfigInvalid $e) {
    // Names the file or key, never a value, and the path is ours: log, don't show.
    error_log("Couldn't load config: " . $e->getMessage());
    http_response_code(503);
    echo "<h1>Site unavailable</h1><p>This site is not configured yet.</p>";
    exit;
}

if ($config->display_errors) {
    \Security\ErrorOutput::show();
}

$mla_database = \Database\Base::getPDO($config);
// Check if the database exists and is accessible
$dbExistaroo = new \Database\DBExistaroo(
    config: $config,
    pdo: $mla_database,
);

$creating_admin_user = !$dbExistaroo->firstUserExistBool();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // handle form submission...
    $mla_database = \Database\Base::getPDO($config);
    $username = $_POST['username'] ?? '';
    $password = $_POST['pass'] ?? '';
    // A field posted as an array (name[]=x) counts as empty.
    $username = is_string($username) ? trim($username) : '';
    $password = is_string($password) ? $password : '';

    // Validate input
    $errors = [];
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    } else {
        // The first admin's password is held to the policy like anyone's.
        $errors = [...$errors, ...\Auth\PasswordPolicy::problems($password)];
    }

    // If errors, redisplay form with errors
    if (!empty($errors)) {
        echo "<h1>Registration Errors</h1><ul>";
        foreach ($errors as $e) {
            echo "<li>" . htmlspecialchars($e) . "</li>";
        }
        echo "</ul><a href=\"/\">Go back</a>";
        exit;
    }

    // Hash password
    $hash = \Auth\PasswordHash::make($password);

    try {
        $role = $creating_admin_user ? "admin" : "user";
        new \Database\UserRepository($mla_database)->create($username, $hash, $role);

        // Redirect to login page with success message
        header("Location: /login/?registered=1");
        exit;
    } catch (\PDOException $e) {
        if ($e->getCode() == '23000') { // Duplicate key error
            echo "<h1>Error</h1><p>User already exists. Try a different username.</p>";
        } else {
            echo "<h1>Unexpected Error</h1><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
        }
    }

    exit;
} else {
    $page = new \Template(config: $config, admin_count: 0);
    $page->setTemplate("layout/welcome_base.tpl.php");
    $page->set("page_title", "Create Account - Minecraft Coordinate Visualizer");

    // Get the inner content
    $inner_page = new \Template(config: $config, admin_count: 0);
    $inner_page->setTemplate("login/register_content.tpl.php");
    $page->set("page_content", $inner_page->grabTheGoods());

    $page->echoToScreen();
    exit;
}
