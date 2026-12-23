<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();
require_admin();

$pdo = db();
$me = current_user();
$roles = ['Administrator', 'Pimpinan', 'Petugas'];
$statuses = ['Aktif', 'Nonaktif'];
$roleCls = [
    'Administrator' => 'bg-[#E3ECF4] text-[#2F5E8E]',
    'Petugas' => 'bg-[#DFE6EC] text-gray-800',
    'Pimpinan' => 'bg-warn-100 text-warn-700',
];

$formMode = null;
$formValues = [];
$formError = '';
$formId = 0;

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    $back = ($back !== '' && str_starts_with($back, url('pages/pengguna.php'))) ? $back : url('pages/pengguna.php');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $existing = null;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
            $stmt->execute([$id]);
            $existing = $stmt->fetch() ?: null;
            if (!$existing) {
                redirect($back);
            }
        }
        $d = [
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'peran' => trim((string) ($_POST['peran'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
        $err = '';
        $fields = [
            'nama' => 'Nama',
            'username' => 'Username',
            'peran' => 'Peran',
            'status' => 'Status',
        ];
        if (!$existing) {
            $fields['password'] = 'Password awal';
        }
        foreach ($fields as $key => $label) {
            if (trim((string) ($d[$key] ?? '')) === '') {
                $err = $label . ' wajib diisi.';
                break;
            }
        }
        if ($err === '' && (!in_array($d['peran'], $roles, true) || !in_array($d['status'], $statuses, true))) {
            $err = 'Data peran atau status tidak valid.';
        }
        if ($err === '') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM pengguna WHERE LOWER(username) = LOWER(?) AND id_pengguna <> ?');
            $stmt->execute([$d['username'], $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $err = 'Username sudah dipakai.';
            }
        }
        if ($err === '' && $existing && $existing['username'] === $me['username']
            && ($d['status'] === 'Nonaktif' || $d['peran'] !== 'Administrator')) {
            $err = 'Akun yang sedang dipakai harus tetap Aktif dan Administrator.';
        }
        if ($err === '' && !$existing && strlen($d['password']) < 6) {
            $err = 'Password awal minimal 6 karakter.';
        }
        if ($err === '' && $existing && $d['password'] !== '' && strlen($d['password']) < 6) {
            $err = 'Password baru minimal 6 karakter.';
        }
        if ($err === '') {
            $roleEnum = role_enum($d['peran']);
            $statusBit = $d['status'] === 'Aktif' ? 1 : 0;
            if ($existing) {
                $stmt = $pdo->prepare(
                    'UPDATE pengguna SET nama_pengguna = ?, username = ?, role = ?, status = ? WHERE id_pengguna = ?'
                );
                $stmt->execute([$d['nama'], $d['username'], $roleEnum, $statusBit, $id]);
                if ($d['password'] !== '') {
                    $stmt = $pdo->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?');
                    $stmt->execute([password_hash($d['password'], PASSWORD_DEFAULT), $id]);
                }
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO pengguna (nama_pengguna, email, username, password, role, status, foto)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $d['nama'],
                    '',
                    $d['username'],
                    password_hash($d['password'], PASSWORD_DEFAULT),
                    $roleEnum,
                    $statusBit,
                    '',
                ]);
            }
            flash('Pengguna disimpan');
            redirect($back);
        }
        $formMode = $existing ? 'edit' : 'add';
        $formId = $id;
        $formValues = $d;
        $formError = $err;
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            redirect($back);
        }
        if ($target['username'] === $me['username']) {
            flash('Akun yang sedang dipakai tidak bisa dihapus', true);
            redirect($back);
        }
        if ($target['role'] === 'admin') {
            $admins = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE role = 'admin'")->fetchColumn();
            if ($admins < 2) {
                flash('Harus ada minimal satu Administrator', true);
                redirect($back);
            }
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE transaksi SET id_pengguna = NULL WHERE id_pengguna = ?');
            $stmt->execute([$id]);
            $stmt = $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
            $stmt->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        flash('Pengguna dihapus');
        redirect($back);
    }
}

if ($formMode === null) {
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
        $stmt->execute([(int) $_GET['edit']]);
        $item = $stmt->fetch();
        if (!$item) {
            redirect(url('pages/pengguna.php'));
        }
        $formMode = 'edit';
        $formId = (int) $item['id_pengguna'];
        $formValues = [
            'nama' => $item['nama_pengguna'],
            'username' => $item['username'],
            'peran' => role_label($item['role']),
            'status' => (int) $item['status'] === 1 ? 'Aktif' : 'Nonaktif',
            'password' => '',
        ];
    } elseif (isset($_GET['add'])) {
        $formMode = 'add';
        $formValues = [
            'nama' => '',
            'username' => '',
            'peran' => 'Petugas',
            'status' => 'Aktif',
            'password' => '',
        ];
    }
}

$q = trim((string) ($_GET['uq'] ?? ''));
$p = trim((string) ($_GET['up'] ?? ''));
if (!in_array($p, $roles, true)) {
    $p = '';
}
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(LOWER(nama_pengguna) LIKE LOWER(?) OR LOWER(username) LIKE LOWER(?))';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($p !== '') {
    $where[] = 'role = ?';
    $params[] = role_enum($p);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $pdo->prepare("SELECT COUNT(*) FROM pengguna $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$per = 5;
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;
$stmt = $pdo->prepare("SELECT * FROM pengguna $whereSql ORDER BY id_pengguna ASC LIMIT $per OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Manajemen Pengguna';
$active = 'pengguna';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <form method="get" action="<?= e(url('pages/pengguna.php')) ?>" data-autosubmit class="bg-white rounded-md p-3 max-w-[960px] flex flex-wrap gap-6 items-end -mt-2">
    <div class="flex-1 min-w-[220px]"><label class="block text-[13px] text-gray-900 mb-1" for="uq">Cari Pengguna</label><input id="uq" name="uq" value="<?= e($q) ?>" class="field" placeholder="Nama atau username" /></div>
    <div class="flex-1 min-w-[220px]"><label class="block text-[13px] text-gray-900 mb-1" for="up">Peran</label><select id="up" name="up" class="field"><option value="">Semua</option><?php foreach ($roles as $r): ?><option <?= $p === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
    <a id="uadd" href="<?= e(page_url_with(['add' => 1], ['edit'])) ?>" class="btn btn-primary btn-sm !py-2.5">Tambah Pengguna</a>
  </form>
  <div class="bg-[#EFF2F5] rounded-lg mt-5 max-w-[960px]">
    <div class="table-wrap">
      <div id="tb">
        <?php $cols = 'grid-cols-[1.3fr_1fr_1.2fr_1fr_1fr]'; ?>
        <div class="thead grid <?= $cols ?> px-4 py-3 text-[16px]"><span>Nama</span><span>Username</span><span>Peran</span><span>Status</span><span class="text-center">Aksi</span></div>
        <?php if (!$rows): ?>
          <p class="p-6 text-center text-gray-500 text-sm">Pengguna tidak ditemukan.</p>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <?php
          $rl = role_label($row['role']);
          $aktif = (int) $row['status'] === 1;
          ?>
          <div class="trow grid <?= $cols ?> px-4 py-5 items-center text-[16px]">
            <span><?= e($row['nama_pengguna']) ?></span>
            <span><?= e($row['username']) ?></span>
            <span><span class="pill pill-sq <?= e($roleCls[$rl] ?? '') ?>"><?= e($rl) ?></span></span>
            <span><span class="pill pill-sq <?= $aktif ? 'pill-aman' : 'pill-habis' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></span>
            <span class="flex gap-1 justify-center">
              <a href="<?= e(page_url_with(['edit' => (int) $row['id_pengguna']], ['add'])) ?>" class="btn btn-primary btn-sm">Ubah</a>
              <form method="post" action="<?= e(url('pages/pengguna.php')) ?>" style="display:inline" data-confirm="Hapus pengguna ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="id" value="<?= (int) $row['id_pengguna'] ?>" />
                <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
                <button class="btn-trash" aria-label="Hapus"><?= ico('trash') ?></button>
              </form>
            </span>
          </div>
        <?php endforeach; ?>
        <div class="px-4 pb-4">
          <div class="flex items-center justify-between mt-4 text-[15px] text-gray-400">
            <span>Menampilkan <?= $total ? $offset + 1 : 0 ?> sampai <?= $offset + count($rows) ?> dari <?= $total ?> Pengguna</span>
            <span class="flex gap-2">
              <?php if ($page <= 1): ?>
                <span class="btn btn-outline btn-sm !bg-transparent" style="opacity:.5">Sebelumnya</span>
              <?php else: ?>
                <a href="<?= e(page_url_with(['page' => $page - 1], ['add', 'edit'])) ?>" class="btn btn-outline btn-sm !bg-transparent">Sebelumnya</a>
              <?php endif; ?>
              <?php if ($page >= $pages): ?>
                <span class="btn btn-primary btn-sm" style="opacity:.5">Berikutnya</span>
              <?php else: ?>
                <a href="<?= e(page_url_with(['page' => $page + 1], ['add', 'edit'])) ?>" class="btn btn-primary btn-sm">Berikutnya</a>
              <?php endif; ?>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php if ($formMode !== null): ?>
  <div class="overlay">
    <form class="modal" method="post" action="<?= e(url('pages/pengguna.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $formId ?>" />
      <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
      <h2 class="text-lg font-semibold mb-4"><?= $formMode === 'edit' ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
      <label class="block mb-3 text-[13px] text-gray-600">Nama<input name="nama" type="text" value="<?= e($formValues['nama'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Username<input name="username" type="text" value="<?= e($formValues['username'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Peran
        <select name="peran" class="field mt-1">
          <?php foreach ($roles as $r): ?>
            <option <?= ($formValues['peran'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block mb-3 text-[13px] text-gray-600">Status
        <select name="status" class="field mt-1">
          <?php foreach ($statuses as $st): ?>
            <option <?= ($formValues['status'] ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if ($formMode === 'add'): ?>
        <label class="block mb-3 text-[13px] text-gray-600">Password awal<input name="password" type="password" value="<?= e($formValues['password'] ?? '') ?>" autocomplete="new-password" class="field mt-1" /></label>
      <?php else: ?>
        <label class="block mb-3 text-[13px] text-gray-600">Password baru <span class="text-gray-400">(kosongkan jika tidak diganti)</span><input name="password" type="password" value="" autocomplete="new-password" placeholder="Minimal 6 karakter" class="field mt-1" /></label>
      <?php endif; ?>
      <p class="err text-danger-700 text-[12px] min-h-[16px]"><?= e($formError) ?></p>
      <div class="flex justify-end gap-2 mt-2">
        <a href="<?= e(page_url_with([], ['add', 'edit'])) ?>" class="btn btn-soft btn-md cancel">Batal</a>
        <button class="btn btn-primary btn-md">Simpan</button>
      </div>
    </form>
  </div>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/footer.php';