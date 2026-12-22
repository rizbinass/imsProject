<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
guest_only();

$err = '';
$username = '';
if (is_post()) {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $err = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT * FROM pengguna WHERE LOWER(username) = LOWER(?) LIMIT 1');
        $stmt->execute([$username]);
        $akun = $stmt->fetch();
        if (!$akun || !password_verify($password, (string) $akun['password'])) {
            $err = 'Username atau password salah.';
        } elseif ((int) $akun['status'] !== 1) {
            $err = 'Akun nonaktif, hubungi Administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $akun['id_pengguna'];
            $stmt = db()->prepare('UPDATE pengguna SET terakhir_login = ? WHERE id_pengguna = ?');
            $stmt->execute([date('Y-m-d H:i:s'), (int) $akun['id_pengguna']]);
            redirect(url(home_page((string) $akun['role'])));
        }
    }
}

require __DIR__ . '/includes/head.php';
?>
<div class="min-h-screen flex items-center justify-center p-4">
  <form id="login" method="post" action="<?= e(url('login.php')) ?>" class="login-card bg-card rounded-[22px] w-[300px] px-[22px] pt-[24px] pb-[30px] shadow-[0_6px_20px_rgba(0,0,0,.08)]<?= $err ? ' shake' : '' ?>" novalidate>
    <?= csrf_field() ?>
    <div class="flex flex-col items-center text-center"><?= logo(44) ?><h1 class="text-[22px] font-bold text-gray-900 mt-1">STOKPEDIA</h1><p class="text-[11px] text-gray-600 mt-1">Sistem Manajemen Inventaris</p></div>
    <div class="mt-8 flex flex-col gap-5">
      <label class="auth-field"><?= ico('user') ?><input id="lu" name="username" value="<?= e($username) ?>" placeholder="Username" autocomplete="username" /></label>
      <div class="auth-field"><?= ico('lock') ?><input id="lp" name="password" type="password" placeholder="Password" autocomplete="current-password" /><button type="button" id="eye" data-eye-targets="#lp" aria-label="Tampilkan password" class="text-gray-500"><?= ico('eyeOff') ?></button></div>
    </div>
    <p id="lerr" class="text-danger-700 text-[11px] mt-3 min-h-[16px] text-center"><?= e($err) ?></p>
    <button class="btn btn-primary w-full h-9 mt-3 text-[13px] rounded-md">Login</button>
    <p class="text-center text-[11px] mt-3 text-gray-600">Tidak punya akun? <a href="<?= e(url('daftar.php')) ?>" class="font-bold text-gray-900">Buat</a></p>
  </form>
</div>
<?php
$withShell = false;
require __DIR__ . '/includes/footer.php';
