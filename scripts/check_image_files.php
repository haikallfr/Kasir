<?php
// Skrip untuk memeriksa apakah file gambar di kolom image_path ada di folder uploads

require_once __DIR__ . '/../bootstrap.php';

$pdo = $db; // Asumsi $db adalah PDO instance dari bootstrap.php

$stmt = $pdo->query("SELECT id, name, image_path FROM menu_items WHERE image_path IS NOT NULL AND image_path != ''");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$missingFiles = [];

foreach ($items as $item) {
    $filePath = __DIR__ . '/../public/uploads/' . $item['image_path'];
    if (!file_exists($filePath)) {
        $missingFiles[] = [
            'id' => $item['id'],
            'name' => $item['name'],
            'image_path' => $item['image_path']
        ];
    }
}

if (count($missingFiles) > 0) {
    echo "File gambar yang hilang atau tidak ditemukan di folder uploads:\n";
    foreach ($missingFiles as $miss) {
        echo "ID: {$miss['id']}, Nama: {$miss['name']}, Image Path: {$miss['image_path']}\n";
    }
} else {
    echo "Semua file gambar ditemukan di folder uploads.\n";
}
