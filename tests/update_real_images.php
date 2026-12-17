<?php

require_once __DIR__ . '/../config/database.php';

$rows = db()->query(
    'SELECT ma_laptop, hinh_anh FROM laptop ORDER BY ma_laptop'
)->fetchAll();

$update = db()->prepare('UPDATE laptop SET hinh_anh = ? WHERE ma_laptop = ?');
$updated = 0;

foreach ($rows as $row) {
    $stem = pathinfo((string) $row['hinh_anh'], PATHINFO_FILENAME);
    $jpg = $stem . '.jpg';

    if (is_file(__DIR__ . '/../assets/images/' . $jpg)) {
        $update->execute([$jpg, (int) $row['ma_laptop']]);
        $updated++;
    }
}

echo 'Updated ' . $updated . " laptop image fields.\n";
