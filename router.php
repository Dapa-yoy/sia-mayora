<?php
/**
 * PHP Built-in Server Router Script
 * Usage: php -S localhost:8000 router.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Block direct access to sensitive files and directories
if (preg_match('/\.(env|sql|md|log|json|lock|git|bak)|^\/(app|database|tests|\.git)/i', $uri)) {
    http_response_code(403);
    echo '403 Forbidden - Direct access to internal application resources is strictly denied.';
    exit;
}

$publicFile = __DIR__ . '/public' . $uri;

if ($uri !== '/' && $uri !== '/index.php' && file_exists($publicFile) && !is_dir($publicFile)) {
    return false;
}

chdir(__DIR__ . '/public');
require __DIR__ . '/public/index.php';
