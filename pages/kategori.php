<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();
$canEdit = guard_master_write('pages/kategori.php');

$pdo = db();
$formMode = null;
$formValues = [];
$formError = '';
$formId = 0;

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    $back = ($back !== '' && str_starts_with($back, url('pages/kategori.php'))) ? $back : url('pages/kategori.php');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $err = '';
        if ($nama === '') {
            $err = 'Nama Kategori wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori <> ?');
            $stmt->execute([$nama, $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $err = 'Kategori sudah ada.';
            }
        }
        if ($err === '') {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?');
                $stmt->execute([$nama, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
                $stmt->execute([$nama]);
            }
            flash('Kategori disimpan');
            redirect($back);
        }
        $formMode = $id > 0 ? 'edit' : 'add';
        $formId = $id;
        $formValues = ['nama' => $nama];
        $formError = $err;
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE id_kategori = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('Kategori masih dipakai oleh barang', true);
        } else {
            $stmt = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?');
            $stmt->execute([$id]);
            flash('Kategori dihapus');
        }
        redirect($back);
    }
}

if ($formMode === null) {
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1');
        $stmt->execute([(int) $_GET['edit']]);
        $item = $stmt->fetch();
        if (!$item) {
            redirect(url('pages/kategori.php'));
        }
        $formMode = 'edit';
        $formId = (int) $item['id_kategori'];
        $formValues = ['nama' => $item['nama_kategori']];
    } elseif (isset($_GET['add'])) {
        $formMode = 'add';
        $formValues = ['nama' => ''];
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE LOWER(k.nama_kategori) LIKE LOWER(?)';
    $params[] = '%' . $q . '%';
}
$stmt = $pdo->prepare("SELECT COUNT(*) FROM kategori k $where");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$per = 5;
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare(
    "SELECT k.*, (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori) AS jumlah
     FROM kategori k $where ORDER BY k.id_kategori ASC LIMIT $per OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Kategori Barang';
$active = 'kategori';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <div class="flex flex-wrap gap-4 items-center -mt-2">
    <form method="get" action="<?= e(url('pages/kategori.php')) ?>" data-autosubmit class="flex flex-1">
      <?= search_box('q', 'Cari kategori') ?>
    </form>
    <?php if ($canEdit): ?>
    <a href="<?= e(page_url_with(['add' => 1], ['edit'])) ?>" class="btn btn-primary btn-sm !py-2.5">Tambah Kategori</a>
    <?php endif; ?>
  </div>
  <div class="mt-9 bg-[#EFF2F5] rounded-lg">
    <div class="table-wrap">
      <div id="tb">
        <?php $cols = 'grid-cols-[1.6fr_1.2fr_.8fr]'; ?>
        <div class="thead grid <?= $cols ?> px-4 py-3 text-[16px]"><span>Nama Kategori</span><span>Jumlah Barang</span><?php if ($canEdit): ?><span class="text-center">Aksi</span><?php else: ?><span></span><?php endif; ?></div>
        <?php if (!$rows): ?>
          <p class="p-6 text-center text-gray-500 text-sm">Kategori tidak ditemukan.</p>
        <?php endif; ?>
        <?php foreach ($rows as $k): ?>
          <div class="trow grid <?= $cols ?> px-4 py-5 items-center text-[16px]">
            <span><?= e($k['nama_kategori']) ?></span>
            <span><?= (int) $k['jumlah'] ?></span>
            <?php if ($canEdit): ?>
            <span class="flex gap-1 justify-center">
              <a href="<?= e(page_url_with(['edit' => (int) $k['id_kategori']], ['add'])) ?>" class="btn btn-primary btn-sm">Ubah</a>
              <form method="post" action="<?= e(url('pages/kategori.php')) ?>" style="display:inline" data-confirm="Hapus kategori ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="id" value="<?= (int) $k['id_kategori'] ?>" />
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
            <span>Menampilkan <?= $total ? $offset + 1 : 0 ?> sampai <?= $offset + count($rows) ?> dari <?= $total ?> Kategori</span>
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
    <form class="modal" method="post" action="<?= e(url('pages/kategori.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $formId ?>" />
      <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
      <h2 class="text-lg font-semibold mb-4"><?= $formMode === 'edit' ? 'Ubah Kategori' : 'Tambah Kategori' ?></h2>
      <label class="block mb-3 text-[13px] text-gray-600">Nama Kategori<input name="nama" type="text" value="<?= e($formValues['nama'] ?? '') ?>" class="field mt-1" /></label>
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
