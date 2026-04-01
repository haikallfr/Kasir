<?php
include __DIR__ . '/../bootstrap.php';

$path = trim((string)($_GET['path'] ?? ''));
if ($path === '') {
    http_response_code(404);
    exit('Not found');
}

$stmt = $db->prepare('SELECT mime_type, content FROM uploaded_assets WHERE asset_key = :asset_key LIMIT 1');
$stmt->execute([':asset_key' => $path]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    http_response_code(404);
    exit('Not found');
}

$content = $asset['content'];
if (is_resource($content)) {
    $content = stream_get_contents($content);
}

header('Content-Type: ' . ($asset['mime_type'] ?? 'application/octet-stream'));
header('Cache-Control: public, max-age=31536000, immutable');
echo $content;
