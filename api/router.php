<?php
/**
 * Vercel Serverless PHP Router
 * Maps incoming HTTP requests to the corresponding PHP entry point.
 */

$projectRoot = realpath(__DIR__ . '/..');
if ($projectRoot === false) {
    http_response_code(500);
    exit('Server configuration error.');
}

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}

// Normalize path and guard against null-byte or traversal attempts
$path = str_replace('\\', '/', $path);
if (str_contains($path, "\0") || preg_match('#(^|/)\.\.(/|$)#', $path)) {
    http_response_code(400);
    exit('Bad Request');
}

// Block direct web access to sensitive directories, dotfiles, and the router itself
$blockedPrefixes = ['/config/', '/includes/', '/data/', '/logs/', '/bin/', '/tests/', '/.'];
foreach ($blockedPrefixes as $prefix) {
    if (stripos($path, $prefix) === 0 || $path === rtrim($prefix, '/')) {
        http_response_code(403);
        exit('403 Forbidden');
    }
}
if ($path === '/api/router.php' || $path === '/api/router') {
    http_response_code(403);
    exit('403 Forbidden');
}

// Map URI path to target PHP script relative to project root
$trimmed = trim($path, '/');
if ($trimmed === '') {
    $relativeTarget = 'index.php';
} elseif ($trimmed === 'admin') {
    $relativeTarget = 'admin/index.php';
} elseif ($trimmed === 'user') {
    $relativeTarget = 'user/index.php';
} elseif (str_ends_with($trimmed, '.php')) {
    $relativeTarget = $trimmed;
} elseif (is_file($projectRoot . '/' . $trimmed . '/index.php')) {
    $relativeTarget = $trimmed . '/index.php';
} elseif (is_file($projectRoot . '/' . $trimmed . '.php')) {
    $relativeTarget = $trimmed . '.php';
} else {
    $relativeTarget = $trimmed;
}

$targetFile = realpath($projectRoot . '/' . $relativeTarget);

// Ensure target exists, is inside the project root, and is a PHP file
if (
    $targetFile === false
    || !is_file($targetFile)
    || !str_starts_with(str_replace('\\', '/', $targetFile), str_replace('\\', '/', $projectRoot) . '/')
    || pathinfo($targetFile, PATHINFO_EXTENSION) !== 'php'
) {
    http_response_code(404);
    exit('404 Not Found');
}

// Update server environment and working directory for the target script
$scriptName = '/' . ltrim(str_replace('\\', '/', $relativeTarget), '/');
$_SERVER['DOCUMENT_ROOT']   = $projectRoot;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;
$_SERVER['SCRIPT_NAME']     = $scriptName;
$_SERVER['PHP_SELF']        = $scriptName;

chdir(dirname($targetFile));

require $targetFile;
