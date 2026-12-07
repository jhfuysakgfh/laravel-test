<?php
$publicRoot = dirname(__DIR__, 3) . '/public';
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$segments = explode('/', str_replace('\\', '/', $path));
foreach ($segments as $segment) {
    if (str_starts_with($segment, '.')) {
        http_response_code(404);
        return;
    }
}
if ($path !== '/' && is_file($publicRoot . $path) && !str_ends_with(strtolower($path), '.php')) {
    return false;
}
if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}
require $publicRoot . '/index.php';
