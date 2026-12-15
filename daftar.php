<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
guest_only();

$err = '';
$nama = '';
$username = '';
if (is_post()) {
    csrf_check();
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $konfirmasi = (string) ($_POST['konfirmasi'] ?? '');

    if ($nama === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $err = 'Semua kolom wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $err = 'Username 4-20 karakter: huruf, angka, atau _ (tanpa spasi).';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM `pengguna` WHERE LOWER(`username`) = LOWER(?)');
        $stmt->execute([$username]);
        if ((int) $stmt->fetchColumn() > 0) {
            $err = 'Username sudah dipakai.';
        } elseif (strlen($password) < 6) {
            $err = 'Password minimal 6 karakter.';
        } elseif ($password !== $konfirmasi) {
            $err = 'Konfirmasi password tidak sama.';
        } else {
            $stmt = db()->prepare(
                'INSERT INTO `pengguna` (`nama_pengguna`, `email`, `username`, `password`, `role`, `status`)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$nama, '', $username, password_hash($password, PASSWORD_DEFAULT), 'petugas']);
            flash('Akun berhasil dibuat, silakan login');
            redirect(url('login.php'));
        }
    }
}

require __DIR__ . '/includes/head.php';
?>
<div class="min-h-screen flex items-center justify-center p-4">
  <form id="daftar" method="post" action="<?= e(url('daftar.php')) ?>" class="login-card bg-card rounded-[22px] w-[320px] px-[22px] pt-[24px] pb-[30px] shadow-[0_6px_20px_rgba(0,0,0,.08)]<?= $err ? ' shake' : '' ?>" novalidate>
    <?= csrf_field() ?>
    <div class="flex flex-col items-center text-center"><?= logo(44) ?><h1 class="text-[22px] font-bold text-gray-900 mt-1">Buat Akun</h1><p class="text-[11px] text-gray-600 mt-1">Daftar untuk memakai STOKPEDIA</p></div>
    <div class="mt-6 flex flex-col gap-4">
      <label class="auth-field"><?= ico('user') ?><input id="dn" name="nama" value="<?= e($nama) ?>" placeholder="Nama lengkap" autocomplete="name" /></label>
      <label class="auth-field"><?= ico('user') ?><input id="du" name="username" value="<?= e($username) ?>" placeholder="Username" autocomplete="username" /></label>
      <div class="auth-field"><?= ico('lock') ?><input id="dp" name="password" type="password" placeholder="Password (min. 6 karakter)" autocomplete="new-password" /><button type="button" id="eye" data-eye-targets="#dp,#dk" aria-label="Tampilkan password" class="text-gray-500"><?= ico('eyeOff') ?></button></div>
      <div class="auth-field"><?= ico('lock') ?><input id="dk" name="konfirmasi" type="password" placeholder="Konfirmasi password" autocomplete="new-password" /></div>
    </div>
    <p id="derr" class="text-danger-700 text-[11px] mt-3 min-h-[16px] text-center"><?= e($err) ?></p>
    <button class="btn btn-primary w-full h-9 mt-3 text-[13px] rounded-md">Daftar</button>
    <p class="text-center text-[11px] mt-3 text-gray-600">Sudah punya akun? <a href="<?= e(url('login.php')) ?>" class="font-bold text-gray-900">Masuk</a></p>
  </form>
</div>
<?php
$withShell = false;
require __DIR__ . '/includes/footer.php';
