<?php

require_once __DIR__ . '/../config/database.php';

$outputDir = __DIR__ . '/../assets/images';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0775, true);
}

$laptops = db()->query(
    'SELECT ma_laptop, ten_laptop, hang_san_xuat, hinh_anh
     FROM laptop
     ORDER BY ma_laptop'
)->fetchAll();

$colors = [
    'ASUS' => ['#1d4ed8', '#60a5fa'],
    'Lenovo' => ['#991b1b', '#ef4444'],
    'Dell' => ['#1d4ed8', '#38bdf8'],
    'Acer' => ['#166534', '#84cc16'],
    'Apple' => ['#374151', '#d1d5db'],
    'LG' => ['#9d174d', '#f472b6'],
    'MSI' => ['#7f1d1d', '#f87171'],
    'HP' => ['#1e3a8a', '#38bdf8'],
    'Gigabyte' => ['#f97316', '#fbbf24'],
];

$update = db()->prepare('UPDATE laptop SET hinh_anh = ? WHERE ma_laptop = ?');

foreach ($laptops as $laptop) {
    $brand = $laptop['hang_san_xuat'];
    [$dark, $light] = $colors[$brand] ?? ['#155e75', '#67e8f9'];
    $title = htmlspecialchars($laptop['ten_laptop'], ENT_XML1, 'UTF-8');
    $brandText = htmlspecialchars($brand, ENT_XML1, 'UTF-8');

    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="900" height="600" viewBox="0 0 900 600">
  <rect width="900" height="600" rx="24" fill="#eef4f2"/>
  <circle cx="710" cy="170" r="230" fill="#d9e7e3"/>
  <g transform="translate(105 105)">
    <rect x="62" y="12" width="580" height="360" rx="24" fill="#1f2937" stroke="#94a3b8" stroke-width="10"/>
    <rect x="82" y="32" width="540" height="320" rx="12" fill="url(#screen)"/>
    <path d="M35 392h634l82 58H-47z" fill="#bcc9c6" stroke="#8fa19d" stroke-width="8"/>
    <path d="M251 392h202l22 58H229z" fill="#d8e1df"/>
  </g>
  <defs>
    <linearGradient id="screen" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="$dark"/>
      <stop offset="1" stop-color="$light"/>
    </linearGradient>
  </defs>
  <text x="450" y="525" text-anchor="middle" fill="#17383c" font-family="Arial, sans-serif" font-size="38" font-weight="700">$title</text>
  <text x="450" y="565" text-anchor="middle" fill="#4f6867" font-family="Arial, sans-serif" font-size="20" letter-spacing="5">$brandText · LAPTOP SHOP</text>
</svg>
SVG;

    $baseName = pathinfo($laptop['hinh_anh'], PATHINFO_FILENAME);
    $baseName = $baseName ?: 'laptop-' . $laptop['ma_laptop'];
    $fileName = $baseName . '.svg';
    file_put_contents($outputDir . DIRECTORY_SEPARATOR . $fileName, $svg);
    $update->execute([$fileName, $laptop['ma_laptop']]);
}

echo 'Generated ' . count($laptops) . " laptop images.\n";
