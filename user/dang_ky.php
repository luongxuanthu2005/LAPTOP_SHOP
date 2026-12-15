<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_customer()) {
    redirect('index.php');
}

$err = [];
$v = [
    'ten_dang_nhap' => '', 'ho_ten' => '', 'gioi_tinh' => '', 'ngay_sinh' => '',
    'so_dien_thoai' => '', 'dia_chi' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) {
        $v[$k] = trim($_POST[$k] ?? '');
    }
    $mk  = $_POST['mat_khau'] ?? '';
    $mk2 = $_POST['nhap_lai'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $v['ten_dang_nhap'])) {
        $err['ten_dang_nhap'] = 'Tên đăng nhập gồm 4 đến 30 ký tự: chữ không dấu, số, dấu gạch dưới hoặc dấu chấm.';
    }
    if (mb_strlen($v['ho_ten']) < 2 || mb_strlen($v['ho_ten']) > 100) {
        $err['ho_ten'] = 'Hãy nhập họ tên (2 đến 100 ký tự).';
    }
    if (strlen($mk) < 6) {
        $err['mat_khau'] = 'Mật khẩu cần ít nhất 6 ký tự.';
    } elseif (strlen($mk) > 72) {
        $err['mat_khau'] = 'Mật khẩu không được dài quá 72 ký tự.';
    }
    if ($mk !== $mk2) {
        $err['nhap_lai'] = 'Mật khẩu nhập lại không khớp.';
    }
    if (!in_array($v['gioi_tinh'], ['Nam', 'Nữ', 'Khác'], true)) {
        $err['gioi_tinh'] = 'Hãy chọn giới tính.';
    }
    if ($v['ngay_sinh'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $v['ngay_sinh']);
        if (!$d || $d->format('Y-m-d') !== $v['ngay_sinh'] || $d > new DateTime('today')) {
            $err['ngay_sinh'] = 'Ngày sinh không hợp lệ.';
        }
    }
    if ($v['so_dien_thoai'] !== '' && !preg_match('/^0\d{9,10}$/', $v['so_dien_thoai'])) {
        $err['so_dien_thoai'] = 'Số điện thoại gồm 10 hoặc 11 chữ số, bắt đầu bằng 0.';
    }
    if (mb_strlen($v['dia_chi']) > 255) {
        $err['dia_chi'] = 'Địa chỉ quá dài (tối đa 255 ký tự).';
    }

    if (!$err) {
        try {
            $st = db()->prepare('SELECT 1 FROM thanh_vien WHERE ten_dang_nhap = ?');
            $st->execute([$v['ten_dang_nhap']]);
            if ($st->fetchColumn()) {
                $err['ten_dang_nhap'] = 'Tên đăng nhập này đã có người dùng. Hãy chọn tên khác.';
            } else {
                db()->prepare(
                    "INSERT INTO thanh_vien
                     (ten_dang_nhap, mat_khau, ho_ten, gioi_tinh, ngay_sinh, so_dien_thoai, dia_chi, vai_tro)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'khach_hang')"
                )->execute([
                    $v['ten_dang_nhap'],
                    password_hash($mk, PASSWORD_DEFAULT),
                    $v['ho_ten'],
                    $v['gioi_tinh'],
                    $v['ngay_sinh'] !== '' ? $v['ngay_sinh'] : null,
                    $v['so_dien_thoai'] !== '' ? $v['so_dien_thoai'] : null,
                    $v['dia_chi'] !== '' ? $v['dia_chi'] : null,
                ]);
                login_customer([
                    'ten_dang_nhap' => $v['ten_dang_nhap'],
                    'ho_ten'        => $v['ho_ten'],
                    'vai_tro'       => 'khach_hang',
                ]);
                flash('Đăng ký thành công. Chào mừng bạn đến với Laptop Shop!');
                redirect('index.php');
            }
        } catch (PDOException $ex) {
            $err['chung'] = db_error($ex, [1062 => 'Tên đăng nhập này đã có người dùng.']);
        }
    }
}

$f = fn(string $k) => e($v[$k]);
$fe = fn(string $k) => isset($err[$k]) ? '<div class="field-err" role="alert">' . e($err[$k]) . '</div>' : '';

$title = 'Đăng ký';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <aside class="auth-side">
    <h1>Tạo tài khoản<br>Laptop Shop</h1>
    <p>Chỉ thành viên mới đặt mua được laptop. Sau khi đăng ký, bạn có thể:</p>
    <ul>
      <li>Chọn laptop và tạo giỏ hàng</li>
      <li>Sửa hoặc hủy giỏ hàng khi cửa hàng chưa duyệt</li>
      <li>Theo dõi trạng thái các đơn đã đặt</li>
      <li>Chat trực tiếp với cửa hàng để được tư vấn</li>
    </ul>
  </aside>

  <form class="auth-form" method="post" novalidate>
    <h2>Đăng ký thành viên</h2>
    <?php if (!empty($err['chung'])): ?><div class="msg err" role="alert"><?= e($err['chung']) ?></div><?php endif; ?>
    <?= csrf_field() ?>

    <div class="row">
      <label for="tdn">Tên đăng nhập</label>
      <input id="tdn" name="ten_dang_nhap" required maxlength="30" autocomplete="username" value="<?= $f('ten_dang_nhap') ?>">
      <?= $fe('ten_dang_nhap') ?>
    </div>

    <div class="two">
      <div class="row">
        <label for="mk">Mật khẩu</label>
        <input id="mk" name="mat_khau" type="password" required minlength="6" autocomplete="new-password">
        <?= $fe('mat_khau') ?>
      </div>
      <div class="row">
        <label for="mk2">Nhập lại mật khẩu</label>
        <input id="mk2" name="nhap_lai" type="password" required autocomplete="new-password">
        <?= $fe('nhap_lai') ?>
      </div>
    </div>

    <div class="row">
      <label for="ht">Họ và tên</label>
      <input id="ht" name="ho_ten" required maxlength="100" autocomplete="name" value="<?= $f('ho_ten') ?>">
      <?= $fe('ho_ten') ?>
    </div>

    <div class="two">
      <div class="row">
        <label for="gt">Giới tính</label>
        <select id="gt" name="gioi_tinh" required>
          <option value="">Chọn giới tính</option>
          <?php foreach (['Nam', 'Nữ', 'Khác'] as $g): ?>
            <option value="<?= $g ?>" <?= $v['gioi_tinh'] === $g ? 'selected' : '' ?>><?= $g ?></option>
          <?php endforeach; ?>
        </select>
        <?= $fe('gioi_tinh') ?>
      </div>
      <div class="row">
        <label for="ns">Ngày sinh (không bắt buộc)</label>
        <input id="ns" name="ngay_sinh" type="date" max="<?= date('Y-m-d') ?>" value="<?= $f('ngay_sinh') ?>">
        <?= $fe('ngay_sinh') ?>
      </div>
    </div>

    <div class="row">
      <label for="sdt">Số điện thoại (không bắt buộc)</label>
      <input id="sdt" name="so_dien_thoai" inputmode="tel" maxlength="11" autocomplete="tel" value="<?= $f('so_dien_thoai') ?>">
      <?= $fe('so_dien_thoai') ?>
    </div>

    <div class="row">
      <label for="dc">Địa chỉ giao hàng (không bắt buộc)</label>
      <input id="dc" name="dia_chi" maxlength="255" autocomplete="street-address" value="<?= $f('dia_chi') ?>">
      <?= $fe('dia_chi') ?>
    </div>

    <button class="btn block">Đăng ký</button>
    <p class="alt">Đã có tài khoản? <a href="dang_nhap.php">Đăng nhập</a></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
