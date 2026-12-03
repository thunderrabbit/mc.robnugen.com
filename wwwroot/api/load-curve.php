<?php

/**
 * Load a specific curve file and return its coordinates
 * Accepts: filename (GET or POST)
 * Returns: JSON with coordinates array
 */

// This endpoint runs without prepend.php, so it registers the autoloader
// checks the PHP floor and sends the security headers itself.
require_once dirname(__DIR__, 2) . '/classes/Mlaphp/Autoloader.php';
$autoloader = new \Mlaphp\Autoloader();
spl_autoload_register($autoloader->load(...));
\Version\Php::requireFloor();
\Security\Headers::send();

header('Content-Type: application/json');

// Paths to curves directories (relative to project root)
$projectRoot = dirname(__DIR__, 2);

$response = [
    'success' => false,
    'coordinates' => [],
    'metadata' => [],
    'error' => null
];

try {
    // Get filename and directory from request
    $filename = $_GET['filename'] ?? $_POST['filename'] ?? null;
    $directory = $_GET['directory'] ?? $_POST['directory'] ?? 'curves'; // Default to curves

    if (!is_string($filename) || !$filename) {
        throw new Exception("No filename provided");
    }

    // Security: prevent directory traversal
    if (str_contains($filename, '..') || str_contains($filename, '/')) {
        throw new Exception("Invalid filename");
    }

    // Validate directory parameter
    if ($directory !== 'curves' && $directory !== 'curves_north') {
        throw new Exception("Invalid directory parameter");
    }

    // Ensure .txt extension
    if (!str_ends_with($filename, '.txt')) {
        $filename .= '.txt';
    }

    $curvesDir = $projectRoot . '/' . $directory;
    $filepath = $curvesDir . '/' . $filename;

    // Check if file exists
    if (!file_exists($filepath)) {
        throw new Exception("Curve file not found: $filename in $directory");
    }

    // Read and parse file
    $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        throw new Exception("Could not read curve file: $filename");
    }

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip comment lines
        if (empty($line) || $line[0] === '#') {
            // Extract metadata from comments
            if (preg_match('/^#\s*(\w+):\s*(.+)$/', $line, $matches)) {
                $response['metadata'][$matches[1]] = $matches[2];
            }
            continue;
        }

        // Parse coordinate line: [x, y, z]
        if (preg_match('/^\[(-?\d+),\s*(-?\d+),\s*(-?\d+)\]$/', $line, $matches)) {
            $response['coordinates'][] = [
                'x' => (int)$matches[1],
                'y' => (int)$matches[2],
                'z' => (int)$matches[3]
            ];
        }
    }

    if (empty($response['coordinates'])) {
        throw new Exception("No valid coordinates found in file");
    }

    $response['success'] = true;
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
