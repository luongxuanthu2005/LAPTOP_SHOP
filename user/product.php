<?php
require_once __DIR__ . '/../includes/auth.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$laptop = null;
if ($id) {
    $st = db()->prepare(
        'SELECT l.*, lo.ten_loai
         FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
         WHERE l.ma_laptop = ?'
    );
    $st->execute([$id]);
    $laptop = $st->fetch() ?: null;
}

if (!$laptop) {
    http_response_code(404);
} else {
    $related = db()->prepare(
        'SELECT l.ma_laptop, l.ten_laptop, l.hang_san_xuat, l.cpu, l.ram,
                l.hinh_anh, l.gia_ban, l.so_luong, lo.ten_loai
         FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
         WHERE l.ma_loai = ? AND l.ma_laptop != ?
         ORDER BY l.ma_laptop DESC
         LIMIT 3'
    );
    $related->execute([$laptop['ma_loai'], $laptop['ma_laptop']]);
    $relatedLaptops = $related->fetchAll();
}
$title = $laptop ? $laptop['ten_laptop'] : 'Không tìm thấy sản phẩm';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$laptop): ?>
  <section class="empty-catalog not-found">
    <span aria-hidden="true">404</span>
    <h1>Không tìm thấy laptop</h1>
    <p>Sản phẩm có thể đã bị gỡ hoặc đường dẫn không chính xác.</p>
    <a class="btn" href="index.php">Quay lại danh sách laptop</a>
  </section>
<?php else:
    $imagePath = !empty($laptop['hinh_anh'])
        ? __DIR__ . '/../assets/images/' . basename($laptop['hinh_anh'])
        : '';
    $hasImage = $imagePath !== '' && is_file($imagePath);
?>
  <nav class="breadcrumbs" aria-label="Đường dẫn">
    <a href="index.php">Trang chủ</a><span aria-hidden="true">/</span>
    <a href="index.php?loai=<?= e($laptop['ma_loai']) ?>"><?= e($laptop['ten_loai']) ?></a><span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($laptop['ten_laptop']) ?></span>
  </nav>
  <article class="detail-layout">
    <div class="detail-visual <?= $hasImage ? 'has-image' : '' ?>">
      <?php if ($hasImage): ?>
        <img src="../assets/images/<?= e(basename($laptop['hinh_anh'])) ?>" alt="<?= e($laptop['ten_laptop']) ?>">
      <?php else: ?>
        <span class="image-mark" aria-hidden="true">LS<span>®</span></span>
        <span class="image-caption" aria-hidden="true"><?= e($laptop['hang_san_xuat']) ?> · LAPTOP</span>
      <?php endif; ?>
      <span class="category-chip"><?= e($laptop['ten_loai']) ?></span>
    </div>
    <div class="detail-summary">
      <span class="eyebrow"><?= e($laptop['hang_san_xuat']) ?> · LAPTOP CHÍNH HÃNG</span>
      <h1><?= e($laptop['ten_laptop']) ?></h1>
      <p class="detail-lead"><?= e($laptop['mo_ta'] ?: 'Laptop chính hãng, thông tin cấu hình được cung cấp bởi cửa hàng.') ?></p>
      <div class="detail-price"><?= money($laptop['gia_ban']) ?></div>
      <div class="detail-stock <?= (int) $laptop['so_luong'] > 0 ? 'available' : '' ?>">
        <span aria-hidden="true"><?= (int) $laptop['so_luong'] > 0 ? '●' : '○' ?></span>
        <?= (int) $laptop['so_luong'] > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?>
        <?php if ((int) $laptop['so_luong'] > 0): ?><span class="stock-quantity">· <?= (int) $laptop['so_luong'] ?> sản phẩm</span><?php endif; ?>
      </div>
      <div class="detail-actions">
        <a class="btn" href="dang_ky.php">Đăng ký thành viên</a>
        <a class="btn ghost" href="index.php">Tiếp tục xem laptop</a>
      </div>
      <p class="detail-note">Cần thêm thông tin? <a href="dang_nhap.php">Đăng nhập</a> hoặc tạo tài khoản để liên hệ cửa hàng.</p>
    </div>
  </article>
  <section class="spec-section">
    <span class="eyebrow">THÔNG TIN SẢN PHẨM</span>
    <h2>Cấu hình chi tiết</h2>
    <dl class="spec-list">
      <?php foreach ([
          'Thương hiệu' => $laptop['hang_san_xuat'],
          'Danh mục' => $laptop['ten_loai'],
          'Bộ vi xử lý' => $laptop['cpu'],
          'Bộ nhớ RAM' => $laptop['ram'],
          'Ổ cứng' => $laptop['o_cung'],
          'Đồ họa' => $laptop['card_do_hoa'],
          'Màn hình' => $laptop['man_hinh'],
          'Bảo hành' => (int) $laptop['bao_hanh'] . ' tháng',
      ] as $label => $value): ?>
        <?php if ($value !== null && $value !== ''): ?>
          <div class="spec-row"><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </dl>
  </section>
  <?php if (!empty($relatedLaptops)): ?>
    <section class="related-section" aria-labelledby="related-title">
      <div class="catalog-heading">
        <div>
          <span class="eyebrow">CÓ THỂ BẠN THÍCH</span>
          <h2 id="related-title">Sản phẩm cùng danh mục</h2>
        </div>
      </div>
      <div class="product-grid related-grid">
        <?php foreach ($relatedLaptops as $item):
            $imagePath = !empty($item['hinh_anh'])
                ? __DIR__ . '/../assets/images/' . basename($item['hinh_anh'])
                : '';
            $hasRelatedImage = $imagePath !== '' && is_file($imagePath);
        ?>
          <article class="product-card">
            <a class="product-image <?= $hasRelatedImage ? 'has-image' : '' ?>" href="product.php?id=<?= (int) $item['ma_laptop'] ?>" aria-label="Xem <?= e($item['ten_laptop']) ?>">
              <?php if ($hasRelatedImage): ?>
                <img src="../assets/images/<?= e(basename($item['hinh_anh'])) ?>" alt="<?= e($item['ten_laptop']) ?>" loading="lazy">
              <?php else: ?>
                <span class="image-mark" aria-hidden="true">LS<span>®</span></span>
                <span class="image-caption" aria-hidden="true"><?= e($item['hang_san_xuat']) ?> · LAPTOP</span>
              <?php endif; ?>
              <span class="category-chip"><?= e($item['ten_loai']) ?></span>
            </a>
            <div class="product-info">
              <div class="product-brand"><?= e($item['hang_san_xuat']) ?></div>
              <h3><a href="product.php?id=<?= (int) $item['ma_laptop'] ?>"><?= e($item['ten_laptop']) ?></a></h3>
              <p class="product-spec"><?= e(implode(' · ', array_filter([$item['cpu'], $item['ram']]))) ?></p>
              <div class="product-bottom">
                <strong class="product-price"><?= money($item['gia_ban']) ?></strong>
                <span class="stock <?= (int) $item['so_luong'] > 0 ? 'available' : '' ?>">
                  <?= (int) $item['so_luong'] > 0 ? 'Còn hàng' : 'Tạm hết' ?>
                </span>
              </div>
              <a class="product-link" href="product.php?id=<?= (int) $item['ma_laptop'] ?>">Xem chi tiết <span aria-hidden="true">↗</span></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
