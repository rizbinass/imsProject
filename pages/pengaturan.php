<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$me = current_user();

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($nama === '') {
            flash('Nama wajib diisi', true);
            redirect(url('pages/pengaturan.php'));
        }
        if ($email !== '' && !preg_match('/^\S+@\S+\.\S+$/', $email)) {
            flash('Format email tidak valid', true);
            redirect(url('pages/pengaturan.php'));
        }
        $foto = null;
        if (isset($_FILES['foto']) && is_array($_FILES['foto']) && (int) ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int) $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                flash('Gagal mengunggah foto', true);
                redirect(url('pages/pengaturan.php'));
            }
            $tmp = (string) $_FILES['foto']['tmp_name'];
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!str_starts_with($mime, 'image/')) {
                flash('File harus berupa gambar', true);
                redirect(url('pages/pengaturan.php'));
            }
            if ((int) $_FILES['foto']['size'] > 300 * 1024) {
                flash('Ukuran foto maksimal 300 KB', true);
                redirect(url('pages/pengaturan.php'));
            }
            $raw = file_get_contents($tmp);
            if ($raw === false) {
                flash('Gagal mengunggah foto', true);
                redirect(url('pages/pengaturan.php'));
            }
            $foto = 'data:' . $mime . ';base64,' . base64_encode($raw);
        }
        if ($foto !== null) {
            $stmt = $pdo->prepare('UPDATE `pengguna` SET `nama_pengguna` = ?, `email` = ?, `foto` = ? WHERE `id_pengguna` = ?');
            $stmt->execute([$nama, $email, $foto, (int) $me['id_pengguna']]);
        } else {
            $stmt = $pdo->prepare('UPDATE `pengguna` SET `nama_pengguna` = ?, `email` = ? WHERE `id_pengguna` = ?');
            $stmt->execute([$nama, $email, (int) $me['id_pengguna']]);
        }
        flash('Profil disimpan');
        redirect(url('pages/pengaturan.php'));
    }

    if ($action === 'password') {
        $lama = (string) ($_POST['lama'] ?? '');
        $baru = (string) ($_POST['baru'] ?? '');
        $err = '';
        if ($lama === '' || $baru === '') {
            $err = 'Isi password lama dan password baru';
        } elseif (!password_verify($lama, (string) $me['password'])) {
            $err = 'Password lama salah';
        } elseif (strlen($baru) < 6) {
            $err = 'Password baru minimal 6 karakter';
        } elseif ($baru === $lama) {
            $err = 'Password baru harus berbeda';
        }
        if ($err !== '') {
            flash($err, true);
            redirect(url('pages/pengaturan.php'));
        }
        $stmt = $pdo->prepare('UPDATE `pengguna` SET `password` = ? WHERE `id_pengguna` = ?');
        $stmt->execute([password_hash($baru, PASSWORD_DEFAULT), (int) $me['id_pengguna']]);
        flash('Password berhasil diubah');
        redirect(url('pages/pengaturan.php'));
    }

    if ($action === 'settings') {
        if ($me['role'] !== 'admin') {
            flash('Pengaturan aplikasi hanya untuk Administrator', true);
            redirect(url('pages/pengaturan.php'));
        }
        $sm = trim((string) ($_POST['sm'] ?? ''));
        if (!preg_match('/^\d+$/', $sm)) {
            flash('Batas minimum harus angka 0 atau lebih', true);
            redirect(url('pages/pengaturan.php'));
        }
        $notif = ((string) ($_POST['notif'] ?? '1')) === '1' ? '1' : '0';
        setting_save('stok_minimum', $sm);
        setting_save('notifikasi', $notif);
        flash('Pengaturan disimpan');
        redirect(url('pages/pengaturan.php'));
    }

    redirect(url('pages/pengaturan.php'));
}

$appSettings = settings();
$title = 'Pengaturan';
$active = 'pengaturan';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
$lb = 'block text-[13px] text-gray-900 mb-1';
?>
  <div class="grid-2 grid grid-cols-[1.65fr_1fr] gap-8 max-[1100px]:grid-cols-1 -mt-2 items-start">
    <form id="fp" method="post" action="<?= e(url('pages/pengaturan.php')) ?>" enctype="multipart/form-data" class="bg-card rounded-lg p-4" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="profile" />
      <h2 class="text-[17px] mb-2">Profile</h2>
      <label class="<?= $lb ?>" for="pn">Nama</label><input id="pn" name="nama" class="field mb-3" value="<?= e($me['nama_pengguna']) ?>" />
      <label class="<?= $lb ?>" for="pe">Email</label><input id="pe" name="email" type="email" class="field mb-3" value="<?= e($me['email']) ?>" />
      <div class="border border-gray-300 rounded-md bg-white px-3 py-2 mb-3"><input id="pf" name="foto" type="file" accept="image/*" class="text-[13px] file:mr-3 file:rounded file:border file:border-gray-500 file:bg-gray-200 file:px-2 file:py-0.5 file:text-[13px]" /></div>
      <button class="btn btn-primary btn-sm">Simpan Profil</button>
    </form>
    <form id="fpw" method="post" action="<?= e(url('pages/pengaturan.php')) ?>" class="bg-white rounded-lg p-4" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password" />
      <h2 class="text-[17px] mb-2">Ubah Password</h2>
      <label class="<?= $lb ?>" for="pl">Password lama</label><input id="pl" name="lama" type="password" class="field mb-3 !border-gray-800" autocomplete="current-password" />
      <label class="<?= $lb ?>" for="pb">Password baru</label><input id="pb" name="baru" type="password" class="field mb-3 !border-gray-800" autocomplete="new-password" />
      <button class="btn btn-primary btn-sm">Ubah Password</button>
    </form>
  </div>
  <form id="fs" method="post" action="<?= e(url('pages/pengaturan.php')) ?>" class="bg-white rounded-lg p-4 mt-12" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="settings" />
    <div class="text-[14px] font-bold mb-1">Pengaturan aplikasi</div>
    <label class="block text-[13px] text-gray-600 mb-1" for="sm">Batas stok minimum bawaan</label>
    <input id="sm" name="sm" type="number" min="0" class="field mb-3" value="<?= (int) $appSettings['min'] ?>" />
    <input type="hidden" id="snotif" name="notif" value="<?= $appSettings['notif'] ? '1' : '0' ?>" />
    <button type="button" id="sn" role="checkbox" aria-checked="<?= $appSettings['notif'] ? 'true' : 'false' ?>" class="flex items-center gap-2 text-[13px] text-brand-700 mb-4"><?= ico($appSettings['notif'] ? 'check' : 'uncheck') ?><span>Aktifkan notifikasi stok minimum</span></button>
    <button class="btn btn-primary btn-sm">Simpan Pengaturan</button>
  </form>
<?php
require __DIR__ . '/../includes/footer.php';
