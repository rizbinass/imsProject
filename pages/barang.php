<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();
$canEdit = guard_master_write('pages/barang.php');

$pdo = db();
$appSettings = settings();

$formMode = null;
$formValues = [];
$formError = '';
$formId = 0;

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    $back = ($back !== '' && str_starts_with($back, url('pages/barang.php'))) ? $back : url('pages/barang.php');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $d = [
            'kode' => trim((string) ($_POST['kode'] ?? '')),
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'kategori' => trim((string) ($_POST['kategori'] ?? '')),
            'lokasi' => trim((string) ($_POST['lokasi'] ?? '')),
            'stok' => trim((string) ($_POST['stok'] ?? '')),
            'min' => trim((string) ($_POST['min'] ?? '')),
        ];
        $err = '';
        $labels = ['kode' => 'Kode', 'nama' => 'Nama Barang', 'kategori' => 'Kategori', 'lokasi' => 'Lokasi', 'stok' => 'Stok', 'min' => 'Stok Minimum'];
        foreach ($labels as $key => $label) {
            if ($d[$key] === '') {
                $err = $label . ' wajib diisi.';
                break;
            }
        }
        if ($err === '' && (!is_numeric($d['stok']) || !is_numeric($d['min']) || (int) $d['stok'] < 0 || (int) $d['min'] < 0)) {
            $err = 'Stok tidak boleh negatif.';
        }
        if ($err === '') {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE LOWER(kode) = LOWER(?) AND id_barang <> ?');
            $stmt->execute([$d['kode'], $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $err = 'Kode barang sudah dipakai.';
            }
        }
        if ($err === '') {
            $stmt = $pdo->prepare('SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1');
            $stmt->execute([$d['kategori']]);
            $idKategori = $stmt->fetchColumn();
            if ($idKategori === false) {
                $err = 'Kategori tidak ditemukan.';
            }
        }
        if ($err === '') {
            $stmt = $pdo->prepare(
                "SELECT id_lokasi FROM lokasi_gudang
                 WHERE LOWER(nama_lokasi) IN (LOWER(?), LOWER('Rak ' || ?::text)) LIMIT 1"
            );
            $stmt->execute([$d['lokasi'], $d['lokasi']]);
            $idLokasi = $stmt->fetchColumn();
            if ($idLokasi === false) {
                $stmt = $pdo->prepare('INSERT INTO lokasi_gudang (nama_lokasi) VALUES (?) RETURNING id_lokasi');
                $stmt->execute([$d['lokasi']]);
                $idLokasi = $stmt->fetchColumn();
            }
        }
        if ($err === '') {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE barang
                     SET kode = ?, id_kategori = ?, id_lokasi = ?, nama_barang = ?, stok = ?, stok_minimum = ?
                     WHERE id_barang = ?'
                );
                $stmt->execute([$d['kode'], $idKategori, $idLokasi, $d['nama'], (int) $d['stok'], (int) $d['min'], $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO barang (kode, id_kategori, id_lokasi, nama_barang, stok, stok_minimum)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$d['kode'], $idKategori, $idLokasi, $d['nama'], (int) $d['stok'], (int) $d['min']]);
            }
            flash('Barang disimpan');
            redirect($back);
        }
        $formMode = $id > 0 ? 'edit' : 'add';
        $formId = $id;
        $formValues = $d + ['id' => $id];
        $formError = $err;
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_barang = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('Barang tidak bisa dihapus karena memiliki riwayat transaksi', true);
        } else {
            $stmt = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
            $stmt->execute([$id]);
            flash('Barang dihapus');
        }
        redirect($back);
    }
}

if ($formMode === null) {
    if (isset($_GET['edit'])) {
        $id = (int) $_GET['edit'];
        $stmt = $pdo->prepare(
            'SELECT b.*, k.nama_kategori, l.nama_lokasi
             FROM barang b
             LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
             LEFT JOIN lokasi_gudang l ON l.id_lokasi = b.id_lokasi
             WHERE b.id_barang = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            redirect(url('pages/barang.php'));
        }
        $formMode = 'edit';
        $formId = $id;
        $formValues = [
            'id' => $id,
            'kode' => $item['kode'],
            'nama' => $item['nama_barang'],
            'kategori' => $item['nama_kategori'] ?? '',
            'lokasi' => $item['nama_lokasi'] ?? '',
            'stok' => (int) $item['stok'],
            'min' => (int) $item['stok_minimum'],
        ];
    } elseif (isset($_GET['add'])) {
        $formMode = 'add';
        $maxId = (int) $pdo->query('SELECT COALESCE(MAX(id_barang), 0) FROM barang')->fetchColumn();
        $formValues = [
            'kode' => 'BRG-' . str_pad((string) ($maxId + 1), 3, '0', STR_PAD_LEFT),
            'nama' => '',
            'kategori' => '',
            'lokasi' => '',
            'stok' => 0,
            'min' => $appSettings['min'],
        ];
    }
}

$kategoris = $pdo->query('SELECT * FROM kategori ORDER BY id_kategori ASC')->fetchAll();
$q = trim((string) ($_GET['q'] ?? ''));
$kat = trim((string) ($_GET['kat'] ?? ''));

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(b.nama_barang ILIKE ? OR b.kode ILIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($kat !== '') {
    $where[] = 'k.nama_kategori = ?';
    $params[] = $kat;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM barang b LEFT JOIN kategori k ON k.id_kategori = b.id_kategori $whereSql"
);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$per = 6;
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare(
    "SELECT b.*, k.nama_kategori, l.nama_lokasi
     FROM barang b
     LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
     LEFT JOIN lokasi_gudang l ON l.id_lokasi = b.id_lokasi
     $whereSql
     ORDER BY b.id_barang ASC
     LIMIT $per OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Data Barang';
$active = 'barang';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <div class="flex flex-wrap gap-4 items-center">
    <form method="get" action="<?= e(url('pages/barang.php')) ?>" data-autosubmit class="flex flex-wrap gap-4 items-center flex-1">
      <?= search_box('q', 'Cari barang atau kode barang') ?>
      <select id="kat" name="kat" class="field !w-auto !bg-brand-700 !text-white !border-0 !rounded-md !py-2 !px-4 text-[12px]">
        <option value="">Pilih Kategori</option>
        <?php foreach ($kategoris as $k): ?>
          <option value="<?= e($k['nama_kategori']) ?>" <?= $kat === $k['nama_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <?php if ($canEdit): ?>
    <a href="<?= e(page_url_with(['add' => 1], ['edit', 'export'])) ?>" class="btn btn-primary btn-sm !py-2.5">Tambah Barang</a>
    <?php endif; ?>
  </div>
  <div class="bg-[#EFF2F5] rounded-xl mt-9 overflow-hidden">
    <div class="table-wrap">
      <div id="tb">
        <?php $cols = 'grid-cols-[100px_1.6fr_1fr_90px_70px_110px_130px]'; ?>
        <div class="thead grid <?= $cols ?> gap-2 px-4 py-2 text-[15px]"><span>Kode</span><span>Nama Barang</span><span>Kategori</span><span>Lokasi</span><span>Stok</span><span>Status</span><?php if ($canEdit): ?><span class="text-center">Aksi</span><?php else: ?><span></span><?php endif; ?></div>
        <?php if (!$rows): ?>
          <p class="p-6 text-center text-gray-500 text-sm">Barang tidak ditemukan.</p>
        <?php endif; ?>
        <?php foreach ($rows as $b): ?>
          <?php $st = status_barang($b); ?>
          <div class="trow grid <?= $cols ?> gap-2 px-4 py-3.5 items-center text-[15px]">
            <span><?= e($b['kode']) ?></span>
            <span><?= e($b['nama_barang']) ?></span>
            <span><?= e($b['nama_kategori'] ?? '') ?></span>
            <span><?= e($b['nama_lokasi'] ?? '') ?></span>
            <span><?= (int) $b['stok'] ?></span>
            <span><span class="pill pill-sq pill-<?= strtolower($st) ?>"><?= e($st) ?></span></span>
            <?php if ($canEdit): ?>
            <span class="flex gap-2 justify-center">
              <a href="<?= e(page_url_with(['edit' => (int) $b['id_barang']], ['add', 'export'])) ?>" class="btn btn-primary btn-sm">Ubah</a>
              <form method="post" action="<?= e(url('pages/barang.php')) ?>" style="display:inline" data-confirm="Hapus barang ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="id" value="<?= (int) $b['id_barang'] ?>" />
                <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit', 'export'])) ?>" />
                <button class="btn-trash" aria-label="Hapus"><?= ico('trash') ?></button>
              </form>
            </span>
            <?php else: ?>
            <span></span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="flex items-center justify-between p-4 text-[14px] text-gray-400">
          <span>Menampilkan <?= $total ? $offset + 1 : 0 ?> sampai <?= $offset + count($rows) ?> dari <?= $total ?> barang</span>
          <span class="flex gap-2">
            <?php if ($page <= 1): ?>
              <span class="btn btn-outline btn-sm" style="opacity:.5">Sebelumnya</span>
            <?php else: ?>
              <a href="<?= e(page_url_with(['page' => $page - 1], ['add', 'edit', 'export'])) ?>" class="btn btn-outline btn-sm">Sebelumnya</a>
            <?php endif; ?>
            <?php if ($page >= $pages): ?>
              <span class="btn btn-primary btn-sm" style="opacity:.5">Berikutnya</span>
            <?php else: ?>
              <a href="<?= e(page_url_with(['page' => $page + 1], ['add', 'edit', 'export'])) ?>" class="btn btn-primary btn-sm">Berikutnya</a>
            <?php endif; ?>
          </span>
        </div>
      </div>
    </div>
  </div>

<?php if ($formMode !== null): ?>
  <div class="overlay">
    <form class="modal" method="post" action="<?= e(url('pages/barang.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $formId ?>" />
      <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit', 'export'])) ?>" />
      <h2 class="text-lg font-semibold mb-4"><?= $formMode === 'edit' ? 'Ubah Barang' : 'Tambah Barang' ?></h2>
      <label class="block mb-3 text-[13px] text-gray-600">Kode<input name="kode" type="text" value="<?= e($formValues['kode'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Nama Barang<input name="nama" type="text" value="<?= e($formValues['nama'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Kategori
        <select name="kategori" class="field mt-1">
          <?php foreach ($kategoris as $k): ?>
            <option <?= ($formValues['kategori'] ?? '') === $k['nama_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block mb-3 text-[13px] text-gray-600">Lokasi<input name="lokasi" type="text" value="<?= e($formValues['lokasi'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Stok<input name="stok" type="number" value="<?= e($formValues['stok'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Stok Minimum<input name="min" type="number" value="<?= e($formValues['min'] ?? '') ?>" class="field mt-1" /></label>
      <p class="err text-danger-700 text-[12px] min-h-[16px]"><?= e($formError) ?></p>
      <div class="flex justify-end gap-2 mt-2">
        <a href="<?= e(page_url_with([], ['add', 'edit', 'export'])) ?>" class="btn btn-soft btn-md cancel">Batal</a>
        <button class="btn btn-primary btn-md">Simpan</button>
      </div>
    </form>
  </div>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/footer.php';