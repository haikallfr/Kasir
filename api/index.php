<?php

$projectRoot = dirname(__DIR__);
$publicRoot = $projectRoot . '/public';
$runtimeRoot = $projectRoot . '/runtime_pages';
$route = (string) ($_GET['__route'] ?? '/');
$route = rawurldecode($route);
$route = preg_replace('#/+#', '/', $route) ?? '/';
$route = '/' . ltrim($route, '/');

if ($route === '/') {
    $route = '/index.php';
}

$relativePath = ltrim($route, '/');
if ($relativePath === '') {
    $relativePath = 'index.php';
}

if (str_contains($relativePath, '..')) {
    http_response_code(400);
    echo 'Invalid path.';
    exit;
}

$publicRealPath = realpath($publicRoot);
$runtimeRealPath = realpath($runtimeRoot);
$extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

$resolveWithinRoot = static function (string $rootPath, string $requestedPath): ?string {
    $candidatePath = realpath($rootPath . '/' . $requestedPath);
    $rootRealPath = realpath($rootPath);

    if (!$candidatePath || !$rootRealPath || !str_starts_with($candidatePath, $rootRealPath)) {
        return null;
    }

    if (is_dir($candidatePath)) {
        $indexFile = realpath($candidatePath . '/index.php');
        if (!$indexFile || !str_starts_with($indexFile, $rootRealPath)) {
            return null;
        }

        return $indexFile;
    }

    return $candidatePath;
};

$targetPath = null;

if ($extension === 'php' || $extension === '') {
    $targetPath = $resolveWithinRoot($runtimeRoot, $relativePath);

    if (!$targetPath && $extension === '') {
        $targetPath = $resolveWithinRoot($runtimeRoot, $relativePath . '/index.php');
    }
} else {
    $targetPath = $resolveWithinRoot($publicRoot, $relativePath);

    if (!$targetPath) {
        $targetPath = $resolveWithinRoot($runtimeRoot, $relativePath);
    }
}

if (!$targetPath) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}

$resolvedExtension = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));

if ($resolvedExtension !== 'php') {
    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'txt' => 'text/plain; charset=UTF-8',
    ];

    header('Content-Type: ' . ($mimeTypes[$resolvedExtension] ?? 'application/octet-stream'));
    readfile($targetPath);
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $relativePath;
$_SERVER['PHP_SELF'] = '/' . $relativePath;
$_SERVER['DOCUMENT_ROOT'] = $publicRealPath ?: $projectRoot;

require $targetPath;
