<?php
require_once __DIR__ . '/../../includes/auth.php';
$cu = current_user();
$flash = flash();
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Laptop Shop') ?> · Laptop Shop</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&display=swap">
<link rel="stylesheet" href="../assets/css/user.css">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="top">
  <a class="logo" href="index.php">Laptop Shop</a>
  <nav aria-label="Tài khoản">
    <a class="nav-link" href="index.php#danh-sach">Sản phẩm</a>
    <?php if ($cu): ?>
      <span>Xin chào, <strong><?= e($cu['ho_ten']) ?></strong></span>
      <a href="dang_xuat.php">Đăng xuất</a>
    <?php else: ?>
      <a href="dang_nhap.php">Đăng nhập</a>
      <a class="pill" href="dang_ky.php">Đăng ký</a>
    <?php endif; ?>
  </nav>
</header>
<main class="page">
<?php if ($flash): ?><div class="msg <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
