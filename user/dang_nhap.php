<?php
require_once __DIR__ . '/../includes/auth.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);

if (is_customer()) {
    redirect($next);
}

const MAX_FAIL = 5;     // số lần nhập sai tối đa
const LOCK_SECONDS = 30; // thời gian chờ sau khi nhập sai quá nhiều

$error = '';
$ten = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ten = trim($_POST['ten_dang_nhap'] ?? '');
    $mk  = $_POST['mat_khau'] ?? '';

    $fail = $_SESSION['login_fail'] ?? ['n' => 0, 't' => 0];
    $wait = LOCK_SECONDS - (time() - $fail['t']);

    if ($fail['n'] >= MAX_FAIL && $wait > 0) {
        $error = "Bạn đã nhập sai quá nhiều lần. Hãy thử lại sau $wait giây.";
    } else {
        if ($fail['n'] >= MAX_FAIL) {
            $fail = ['n' => 0, 't' => 0];
        }
        $st = db()->prepare(
            'SELECT ten_dang_nhap, mat_khau, ho_ten, vai_tro FROM thanh_vien WHERE ten_dang_nhap = ?'
        );
        $st->execute([$ten]);
        $row = $st->fetch();

        // Luôn chạy password_verify để thời gian phản hồi không lộ tài khoản có tồn tại hay không
        $hash = $row['mat_khau'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $ok = password_verify($mk, $hash) && $row;

        if ($ok && $row['vai_tro'] === 'quan_tri') {
            $error = 'Đây là tài khoản quản trị. Hãy đăng nhập tại trang quản trị.';
        } elseif ($ok) {
            unset($_SESSION['login_fail']);
            if (password_needs_rehash($row['mat_khau'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE thanh_vien SET mat_khau = ? WHERE ten_dang_nhap = ?')
                    ->execute([password_hash($mk, PASSWORD_DEFAULT), $row['ten_dang_nhap']]);
            }
            login_customer($row);
            redirect($next);
        } else {
            $fail['n']++;
            $fail['t'] = time();
            $_SESSION['login_fail'] = $fail;
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}

$title = 'Đăng nhập';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <aside class="auth-side">
    <h1>Chào mừng<br>quay lại</h1>
    <p>Đăng nhập để xem giỏ hàng, theo dõi đơn đã đặt và chat với cửa hàng.</p>
  </aside>

  <form class="auth-form" method="post" novalidate>
    <h2>Đăng nhập</h2>
    <?php if ($error): ?><div class="msg err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <div class="row">
      <label for="tdn">Tên đăng nhập</label>
      <input id="tdn" name="ten_dang_nhap" required autofocus autocomplete="username" value="<?= e($ten) ?>">
    </div>
    <div class="row">
      <label for="mk">Mật khẩu</label>
      <input id="mk" name="mat_khau" type="password" required autocomplete="current-password">
    </div>

    <button class="btn block">Đăng nhập</button>
    <p class="alt">Chưa có tài khoản? <a href="dang_ky.php">Đăng ký thành viên</a></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
