<?php
require_once __DIR__ . '/../includes/auth.php';

$pdo = db();
$categories = $pdo->query('SELECT ma_loai, ten_loai FROM loai_laptop ORDER BY ten_loai')->fetchAll();
$brands = $pdo->query('SELECT DISTINCT hang_san_xuat FROM laptop ORDER BY hang_san_xuat')->fetchAll(PDO::FETCH_COLUMN);

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['loai'] ?? '');
$brand = trim($_GET['hang'] ?? '');
$minPrice = trim($_GET['gia_tu'] ?? '');
$maxPrice = trim($_GET['gia_den'] ?? '');
$sort = $_GET['sap_xep'] ?? 'newest';
$sortOptions = [
    'newest' => 'l.ma_laptop DESC',
    'price_asc' => 'l.gia_ban ASC, l.ma_laptop DESC',
    'price_desc' => 'l.gia_ban DESC, l.ma_laptop DESC',
    'name' => 'l.ten_laptop ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}
if (!in_array($category, array_column($categories, 'ma_loai'), true)) {
    $category = '';
}
if (!in_array($brand, $brands, true)) {
    $brand = '';
}
if ($minPrice !== '' && !ctype_digit($minPrice)) {
    $minPrice = '';
}
if ($maxPrice !== '' && !ctype_digit($maxPrice)) {
    $maxPrice = '';
}

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(l.ten_laptop LIKE ? OR l.hang_san_xuat LIKE ? OR l.cpu LIKE ? OR l.card_do_hoa LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($category !== '') {
    $conditions[] = 'l.ma_loai = ?';
    $params[] = $category;
}
if ($brand !== '') {
    $conditions[] = 'l.hang_san_xuat = ?';
    $params[] = $brand;
}
if ($minPrice !== '') {
    $conditions[] = 'l.gia_ban >= ?';
    $params[] = (int) $minPrice;
}
if ($maxPrice !== '') {
    $conditions[] = 'l.gia_ban <= ?';
    $params[] = (int) $maxPrice;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$count = $pdo->prepare("SELECT COUNT(*) FROM laptop l$where");
$count->execute($params);
$total = (int) $count->fetchColumn();
$perPage = 9;
$pages = max(1, (int) ceil($total / $perPage));
$page = filter_input(INPUT_GET, 'trang', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = min($page ?: 1, $pages);
$offset = ($page - 1) * $perPage;

$st = $pdo->prepare(
    "SELECT l.ma_laptop, l.ten_laptop, l.hang_san_xuat, l.cpu, l.ram, l.hinh_anh,
            l.gia_ban, l.so_luong, lo.ten_loai
     FROM laptop l JOIN loai_laptop lo ON lo.ma_loai = l.ma_loai
     $where ORDER BY {$sortOptions[$sort]} LIMIT $perPage OFFSET $offset"
);
$st->execute($params);
$laptops = $st->fetchAll();

$title = 'Laptop chính hãng';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow">CỬA HÀNG LAPTOP · TRÀ VINH</span>
    <h1>Tìm chiếc laptop<br>hợp với bạn.</h1>
    <p>Khám phá laptop gaming, văn phòng và học tập với thông tin cấu hình rõ ràng.</p>
    <a class="btn hero-cta" href="#danh-sach">Khám phá sản phẩm <span aria-hidden="true">↓</span></a>
  </div>
  <div class="hero-art" aria-hidden="true">
    <div class="hero-device"><span></span><i></i></div>
    <div class="hero-orbit"></div>
    <span class="hero-tag">CHỌN ĐÚNG · DÙNG LÂU</span>
  </div>
</section>

<section class="catalog" id="danh-sach" aria-labelledby="catalog-title">
  <div class="catalog-heading">
    <div>
      <span class="eyebrow">BỘ SƯU TẬP</span>
      <h2 id="catalog-title">Laptop dành cho bạn</h2>
      <p class="catalog-count"><?= number_format($total) ?> sản phẩm phù hợp</p>
    </div>
  </div>

  <?php if ($q !== '' || $category !== '' || $brand !== '' || $minPrice !== '' || $maxPrice !== ''): ?>
    <div class="active-filters" aria-label="Bộ lọc đang áp dụng">
      <span>Đang lọc:</span>
      <?php if ($q !== ''): ?><span class="filter-tag">Từ khóa: <?= e($q) ?></span><?php endif; ?>
      <?php if ($category !== ''):
          $categoryName = '';
          foreach ($categories as $item) {
              if ($item['ma_loai'] === $category) {
                  $categoryName = $item['ten_loai'];
                  break;
              }
          }
      ?><span class="filter-tag">Danh mục: <?= e($categoryName) ?></span><?php endif; ?>
      <?php if ($brand !== ''): ?><span class="filter-tag">Hãng: <?= e($brand) ?></span><?php endif; ?>
      <?php if ($minPrice !== '' || $maxPrice !== ''):
          $priceRange = ($minPrice !== '' ? money((int) $minPrice) : '0 ₫') . ' - ' . ($maxPrice !== '' ? money((int) $maxPrice) : 'Không giới hạn');
      ?><span class="filter-tag">Giá: <?= e($priceRange) ?></span><?php endif; ?>
    </div>
  <?php endif; ?>

  <form class="filter-panel" method="get" action="index.php">
    <div class="filter-search">
      <label for="q">Tìm kiếm</label>
      <div class="search-control">
        <span aria-hidden="true">⌕</span>
        <input id="q" name="q" type="search" placeholder="Tên máy, hãng, CPU, card đồ họa..." value="<?= e($q) ?>">
      </div>
    </div>
    <div class="filter-field">
      <label for="loai">Danh mục</label>
      <select id="loai" name="loai">
        <option value="">Tất cả danh mục</option>
        <?php foreach ($categories as $item): ?>
          <option value="<?= e($item['ma_loai']) ?>" <?= $category === $item['ma_loai'] ? 'selected' : '' ?>><?= e($item['ten_loai']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-field">
      <label for="hang">Thương hiệu</label>
      <select id="hang" name="hang">
        <option value="">Tất cả thương hiệu</option>
        <?php foreach ($brands as $item): ?>
          <option value="<?= e($item) ?>" <?= $brand === $item ? 'selected' : '' ?>><?= e($item) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-price">
      <label for="gia_tu">Khoảng giá (₫)</label>
      <div class="price-inputs">
        <input id="gia_tu" name="gia_tu" type="number" min="0" step="1000000" placeholder="Từ" value="<?= e($minPrice) ?>">
        <span aria-hidden="true">–</span>
        <input name="gia_den" type="number" min="0" step="1000000" placeholder="Đến" aria-label="Giá tối đa" value="<?= e($maxPrice) ?>">
      </div>
    </div>
    <div class="filter-field sort-field">
      <label for="sap_xep">Sắp xếp</label>
      <select id="sap_xep" name="sap_xep">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới cập nhật</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A–Z</option>
      </select>
    </div>
    <div class="filter-actions">
      <button class="btn" type="submit">Áp dụng lọc</button>
      <a class="reset-link" href="index.php">Xóa bộ lọc</a>
    </div>
  </form>

  <?php if ($laptops): ?>
    <div class="product-grid">
      <?php foreach ($laptops as $laptop):
          $imagePath = !empty($laptop['hinh_anh'])
              ? __DIR__ . '/../assets/images/' . basename($laptop['hinh_anh'])
              : '';
          $hasImage = $imagePath !== '' && is_file($imagePath);
      ?>
        <article class="product-card">
          <a class="product-image <?= $hasImage ? 'has-image' : '' ?>" href="product.php?id=<?= (int) $laptop['ma_laptop'] ?>" aria-label="Xem <?= e($laptop['ten_laptop']) ?>">
            <?php if ($hasImage): ?>
              <img src="../assets/images/<?= e(basename($laptop['hinh_anh'])) ?>" alt="<?= e($laptop['ten_laptop']) ?>" loading="lazy">
            <?php else: ?>
              <span class="image-mark" aria-hidden="true">LS<span>®</span></span>
              <span class="image-caption" aria-hidden="true"><?= e($laptop['hang_san_xuat']) ?> · LAPTOP</span>
            <?php endif; ?>
            <span class="category-chip"><?= e($laptop['ten_loai']) ?></span>
          </a>
          <div class="product-info">
            <div class="product-brand"><?= e($laptop['hang_san_xuat']) ?></div>
            <h3><a href="product.php?id=<?= (int) $laptop['ma_laptop'] ?>"><?= e($laptop['ten_laptop']) ?></a></h3>
            <p class="product-spec"><?= e(implode(' · ', array_filter([$laptop['cpu'], $laptop['ram']]))) ?></p>
            <div class="product-bottom">
              <strong class="product-price"><?= money($laptop['gia_ban']) ?></strong>
              <span class="stock <?= (int) $laptop['so_luong'] > 0 ? 'available' : '' ?>">
                <?= (int) $laptop['so_luong'] > 0 ? 'Còn hàng' : 'Tạm hết' ?>
              </span>
            </div>
            <a class="product-link" href="product.php?id=<?= (int) $laptop['ma_laptop'] ?>">Xem chi tiết <span aria-hidden="true">↗</span></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-catalog">
      <span aria-hidden="true">⌕</span>
      <h3>Chưa tìm thấy sản phẩm phù hợp</h3>
      <p>Thử đổi từ khóa hoặc điều chỉnh bộ lọc giá, danh mục và thương hiệu.</p>
      <a class="btn ghost" href="index.php">Xem tất cả laptop</a>
    </div>
  <?php endif; ?>

  <?php if ($pages > 1):
      $query = $_GET;
  ?>
    <nav class="pagination" aria-label="Phân trang sản phẩm">
      <?php if ($page > 1):
          $query['trang'] = $page - 1;
      ?>
        <a href="?<?= e(http_build_query($query)) ?>" aria-label="Trang trước">←</a>
      <?php endif; ?>
      <?php for ($number = 1; $number <= $pages; $number++):
          $query['trang'] = $number;
      ?>
        <a href="?<?= e(http_build_query($query)) ?>" class="<?= $number === $page ? 'current' : '' ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php endfor; ?>
      <?php if ($page < $pages):
          $query['trang'] = $page + 1;
      ?>
        <a href="?<?= e(http_build_query($query)) ?>" aria-label="Trang tiếp theo">→</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
