<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();
$canEdit = guard_master_write('pages/supplier.php');

$pdo = db();
$formMode = null;
$formValues = [];
$formError = '';
$formId = 0;

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    $back = ($back !== '' && str_starts_with($back, url('pages/supplier.php'))) ? $back : url('pages/supplier.php');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $d = [
            'nama' => trim((string) ($_POST['nama'] ?? '')),
            'kontak' => trim((string) ($_POST['kontak'] ?? '')),
            'telepon' => trim((string) ($_POST['telepon'] ?? '')),
            'alamat' => trim((string) ($_POST['alamat'] ?? '')),
        ];
        $err = '';
        $labels = ['nama' => 'Nama Supplier', 'kontak' => 'Kontak', 'telepon' => 'Telepon', 'alamat' => 'Lokasi'];
        foreach ($labels as $key => $label) {
            if ($d[$key] === '') {
                $err = $label . ' wajib diisi.';
                break;
            }
        }
        if ($err === '') {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE supplier SET nama_supplier = ?, kontak = ?, telepon = ?, alamat = ? WHERE id_supplier = ?'
                );
                $stmt->execute([$d['nama'], $d['kontak'], $d['telepon'], $d['alamat'], $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO supplier (nama_supplier, kontak, telepon, alamat) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$d['nama'], $d['kontak'], $d['telepon'], $d['alamat']]);
            }
            flash('Supplier disimpan');
            redirect($back);
        }
        $formMode = $id > 0 ? 'edit' : 'add';
        $formId = $id;
        $formValues = $d;
        $formError = $err;
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE transaksi SET id_supplier = NULL WHERE id_supplier = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM supplier WHERE id_supplier = ?')->execute([$id]);
        $pdo->commit();
        flash('Supplier dihapus');
        redirect($back);
    }
}

if ($formMode === null) {
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM supplier WHERE id_supplier = ? LIMIT 1');
        $stmt->execute([(int) $_GET['edit']]);
        $item = $stmt->fetch();
        if (!$item) {
            redirect(url('pages/supplier.php'));
        }
        $formMode = 'edit';
        $formId = (int) $item['id_supplier'];
        $formValues = [
            'nama' => $item['nama_supplier'],
            'kontak' => $item['kontak'],
            'telepon' => $item['telepon'],
            'alamat' => $item['alamat'],
        ];
    } elseif (isset($_GET['add'])) {
        $formMode = 'add';
        $formValues = ['nama' => '', 'kontak' => '', 'telepon' => '', 'alamat' => ''];
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE LOWER(nama_supplier) LIKE LOWER(?)';
    $params[] = '%' . $q . '%';
}
$stmt = $pdo->prepare("SELECT COUNT(*) FROM supplier $where");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$per = 3;
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare("SELECT * FROM supplier $where ORDER BY id_supplier ASC LIMIT $per OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Data Supplier';
$active = 'supplier';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <div class="flex flex-wrap gap-4 items-center -mt-2">
    <form method="get" action="<?= e(url('pages/supplier.php')) ?>" data-autosubmit class="flex flex-1">
      <?= search_box('q', 'Cari supplier') ?>
    </form>
    <?php if ($canEdit): ?>
    <a href="<?= e(page_url_with(['add' => 1], ['edit'])) ?>" class="btn btn-primary btn-sm !py-2.5">Tambah Supplier</a>
    <?php endif; ?>
  </div>
  <div class="mt-9 bg-[#EFF2F5] rounded-lg">
    <div class="table-wrap">
      <div id="tb">
        <?php $cols = 'grid-cols-[1.4fr_1fr_1.3fr_1fr_.9fr]'; ?>
        <div class="thead grid <?= $cols ?> px-4 py-3 text-[16px]"><span>Nama Supplier</span><span>Kontak</span><span>Telepon</span><span>Lokasi</span><?php if ($canEdit): ?><span class="text-center">Aksi</span><?php else: ?><span></span><?php endif; ?></div>
        <?php if (!$rows): ?>
          <p class="p-6 text-center text-gray-500 text-sm">Supplier tidak ditemukan.</p>
        <?php endif; ?>
        <?php foreach ($rows as $s): ?>
          <div class="trow grid <?= $cols ?> px-4 py-5 items-center text-[16px]">
            <span><?= e($s['nama_supplier']) ?></span>
            <span><?= e($s['kontak']) ?></span>
            <span><?= e($s['telepon']) ?></span>
            <span><?= e($s['alamat']) ?></span>
            <?php if ($canEdit): ?>
            <span class="flex gap-1 justify-center">
              <a href="<?= e(page_url_with(['edit' => (int) $s['id_supplier']], ['add'])) ?>" class="btn btn-primary btn-sm">Ubah</a>
              <form method="post" action="<?= e(url('pages/supplier.php')) ?>" style="display:inline" data-confirm="Hapus supplier ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="id" value="<?= (int) $s['id_supplier'] ?>" />
                <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
                <button class="btn-trash" aria-label="Hapus"><?= ico('trash') ?></button>
              </form>
            </span>
            <?php else: ?>
            <span></span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="px-4 pb-4">
          <div class="flex items-center justify-between mt-4 text-[15px] text-gray-400">
            <span>Menampilkan <?= $total ? $offset + 1 : 0 ?> sampai <?= $offset + count($rows) ?> dari <?= $total ?> Supplier</span>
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
    <form class="modal" method="post" action="<?= e(url('pages/supplier.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $formId ?>" />
      <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
      <h2 class="text-lg font-semibold mb-4"><?= $formMode === 'edit' ? 'Ubah Supplier' : 'Tambah Supplier' ?></h2>
      <label class="block mb-3 text-[13px] text-gray-600">Nama Supplier<input name="nama" type="text" value="<?= e($formValues['nama'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Kontak<input name="kontak" type="text" value="<?= e($formValues['kontak'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Telepon<input name="telepon" type="text" value="<?= e($formValues['telepon'] ?? '') ?>" class="field mt-1" /></label>
      <label class="block mb-3 text-[13px] text-gray-600">Lokasi<input name="alamat" type="text" value="<?= e($formValues['alamat'] ?? '') ?>" class="field mt-1" /></label>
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
