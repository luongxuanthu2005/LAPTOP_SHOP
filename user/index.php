<?php
// Trang chủ tạm. Khi có trang chủ thật, hãy thay nội dung file này.
require_once __DIR__ . '/../includes/auth.php';

$title = 'Trang chủ';
require __DIR__ . '/includes/header.php';
?>
<section class="panel" style="max-width:640px">
  <?php if ($cu): ?>
    <h1>Xin chào, <?= e($cu['ho_ten']) ?></h1>
    <p>Bạn đã đăng nhập bằng tài khoản <strong><?= e($cu['ten_dang_nhap']) ?></strong>.</p>
  <?php else: ?>
    <h1>Laptop Shop</h1>
    <p>Hãy đăng nhập hoặc đăng ký để mua laptop.</p>
    <p><a class="btn" href="dang_nhap.php">Đăng nhập</a> <a class="btn ghost" href="dang_ky.php">Đăng ký</a></p>
  <?php endif; ?>
  <p style="color:var(--muted)">Đây là trang chủ tạm, chờ phần giao diện danh sách laptop.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
