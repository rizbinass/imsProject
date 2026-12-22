<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();
$canEdit = guard_master_write('pages/lokasi.php');

$pdo = db();
$formMode = null;
$formValues = [];
$formError = '';
$formId = 0;

if (is_post()) {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $back = (string) ($_POST['back'] ?? '');
    $back = ($back !== '' && str_starts_with($back, url('pages/lokasi.php'))) ? $back : url('pages/lokasi.php');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
        $err = '';
        if ($kode === '') {
            $err = 'Kode rak (contoh: A1) wajib diisi.';
        }
        $existing = null;
        if ($err === '' && $id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM lokasi_gudang WHERE id_lokasi = ? LIMIT 1');
            $stmt->execute([$id]);
            $existing = $stmt->fetch() ?: null;
            if (!$existing) {
                redirect($back);
            }
        }
        if ($err === '') {
            $nama = 'Rak ' . $kode;
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM lokasi_gudang WHERE LOWER(nama_lokasi) = LOWER(?) AND id_lokasi <> ?');
            $stmt->execute([$nama, $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $err = 'Kode rak sudah dipakai.';
            }
        }
        if ($err === '') {
            $nama = 'Rak ' . $kode;
            $redirectTo = $back;
            if ($existing) {
                $oldName = (string) $existing['nama_lokasi'];
                $stmt = $pdo->prepare('UPDATE lokasi_gudang SET nama_lokasi = ? WHERE id_lokasi = ?');
                $stmt->execute([$nama, $id]);
                if ($oldName !== $nama) {
                    $parts = parse_url($redirectTo);
                    $query = [];
                    if (isset($parts['query'])) {
                        parse_str($parts['query'], $query);
                    }
                    $selected = isset($query['rak']) && $query['rak'] !== '' ? (string) $query['rak'] : 'Rak B2';
                    if ($selected === $oldName) {
                        $query['rak'] = $nama;
                    }
                    $redirectTo = url('pages/lokasi.php') . ($query ? '?' . http_build_query($query) : '');
                }
            } else {
                $stmt = $pdo->prepare('INSERT INTO lokasi_gudang (nama_lokasi) VALUES (?)');
                $stmt->execute([$nama]);
            }
            flash('Lokasi disimpan');
            redirect($redirectTo);
        }
        $formMode = $id > 0 ? 'edit' : 'add';
        $formId = $id;
        $formValues = ['kode' => $kode];
        $formError = $err;
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM barang WHERE id_lokasi = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('Lokasi masih dipakai oleh barang', true);
        } else {
            $stmt = $pdo->prepare('DELETE FROM lokasi_gudang WHERE id_lokasi = ?');
            $stmt->execute([$id]);
            flash('Lokasi dihapus');
        }
        redirect($back);
    }
}

if ($formMode === null) {
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM lokasi_gudang WHERE id_lokasi = ? LIMIT 1');
        $stmt->execute([(int) $_GET['edit']]);
        $item = $stmt->fetch();
        if (!$item) {
            redirect(url('pages/lokasi.php'));
        }
        $formMode = 'edit';
        $formId = (int) $item['id_lokasi'];
        $formValues = ['kode' => lokasi_kode($item['nama_lokasi'])];
    } elseif (isset($_GET['add'])) {
        $formMode = 'add';
        $formValues = ['kode' => ''];
    }
}

$all = $pdo->query('SELECT * FROM lokasi_gudang ORDER BY id_lokasi ASC')->fetchAll();
$counts = $pdo->query('SELECT id_lokasi, COUNT(*) FROM barang GROUP BY id_lokasi')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ($all as &$l) {
    $l['kode'] = lokasi_kode($l['nama_lokasi']);
    $l['jumlah'] = (int) ($counts[$l['id_lokasi']] ?? 0);
}
unset($l);

$q = trim((string) ($_GET['q'] ?? ''));
$filtered = array_values(array_filter($all, static function (array $l) use ($q): bool {
    if ($q === '') {
        return true;
    }
    return stripos($l['kode'], $q) !== false || stripos($l['nama_lokasi'], $q) !== false;
}));
usort($filtered, static fn (array $a, array $b): int => strcasecmp($a['kode'], $b['kode']));

$per = 3;
$total = count($filtered);
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;
$rows = array_slice($filtered, $offset, $per);

$rakParam = trim((string) ($_GET['rak'] ?? ''));
$rakDipilih = $rakParam !== '' ? $rakParam : 'Rak B2';
$stmt = $pdo->prepare(
    'SELECT b.nama_barang
     FROM barang b JOIN lokasi_gudang l ON l.id_lokasi = b.id_lokasi
     WHERE l.nama_lokasi = ? ORDER BY b.id_barang ASC'
);
$stmt->execute([$rakDipilih]);
$rakBarang = $stmt->fetchAll(PDO::FETCH_COLUMN);
$rakinfo = $rakDipilih . ' terpilih: ' . ($rakBarang ? implode(', ', $rakBarang) : 'belum ada barang') . '.';

$title = 'Lokasi Gudang';
$active = 'gudang';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <div class="bg-card rounded-lg p-4 max-w-[860px] -mt-2">
    <h2 class="text-[16px] font-semibold mb-2">Cari lokasi</h2>
    <div class="flex gap-6 items-center">
      <form method="get" action="<?= e(url('pages/lokasi.php')) ?>" data-autosubmit class="flex-1 flex items-center gap-3 bg-[#EEF0EB] rounded-md px-3 h-9 text-[12px] text-gray-600">
        <?= ico('search') ?>
        <input type="hidden" name="rak" value="<?= e($rakDipilih) ?>" />
        <input id="q" name="q" value="<?= e($q) ?>" class="flex-1 bg-transparent outline-none" placeholder="Kode atau nama lokasi" />
      </form>
      <?php if ($canEdit): ?>
      <a id="add" href="<?= e(page_url_with(['add' => 1], ['edit'])) ?>" class="btn btn-primary btn-sm !py-2.5">Tambah Lokasi</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="grid-2 grid grid-cols-[.85fr_1fr] gap-6 mt-7 max-[1100px]:grid-cols-1 items-start">
    <div class="bg-[#EFF2F5] rounded-lg pb-4">
      <div class="table-wrap">
        <div id="tb">
          <?php $cols = 'grid-cols-[.8fr_1fr_1.1fr]'; ?>
          <div class="thead grid <?= $cols ?> px-4 py-3 text-[16px]"><span>Kode Rak</span><span>Jenis Barang</span><?php if ($canEdit): ?><span>Aksi</span><?php else: ?><span></span><?php endif; ?></div>
          <?php if (!$rows): ?>
            <p class="p-6 text-center text-gray-500 text-sm">Lokasi tidak ditemukan.</p>
          <?php endif; ?>
          <?php foreach ($rows as $l): ?>
            <div class="trow grid <?= $cols ?> px-4 py-5 items-center text-[16px]">
              <span><?= e($l['kode']) ?></span>
              <span><?= (int) $l['jumlah'] ?></span>
              <?php if ($canEdit): ?>
              <span class="flex gap-1 justify-start">
                <a href="<?= e(page_url_with(['edit' => (int) $l['id_lokasi']], ['add'])) ?>" class="btn btn-primary btn-sm">Ubah</a>
                <form method="post" action="<?= e(url('pages/lokasi.php')) ?>" style="display:inline" data-confirm="Hapus lokasi ini?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $l['id_lokasi'] ?>" />
                  <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
                  <button class="btn-trash" aria-label="Hapus"><?= ico('trash') ?></button>
                </form>
              </span>
              <?php else: ?>
              <span></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <div class="px-4">
            <div class="flex items-center justify-between mt-4 text-[15px] text-gray-400">
              <span></span>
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
    <div class="bg-card rounded-lg p-5">
      <h2 class="text-[20px] font-semibold mb-3">Denah gudang</h2>
      <div id="denah" class="grid grid-cols-4 gap-3">
        <?php foreach ($all as $l): ?>
          <a href="<?= e(page_url_with(['rak' => $l['nama_lokasi']], ['add', 'edit'])) ?>" class="rak rounded-xl py-6 text-[16px] font-semibold transition text-center <?= $l['nama_lokasi'] === $rakDipilih ? 'bg-slate2-500 text-white' : 'bg-[#EEF0EB] text-gray-600 hover:bg-brand-100' ?>"><?= e($l['nama_lokasi']) ?></a>
        <?php endforeach; ?>
      </div>
      <p id="rakinfo" class="mt-3 text-[15px] font-semibold text-gray-600"><?= e($rakinfo) ?></p>
    </div>
  </div>

<?php if ($formMode !== null): ?>
  <div class="overlay">
    <form class="modal" method="post" action="<?= e(url('pages/lokasi.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $formId ?>" />
      <input type="hidden" name="back" value="<?= e(page_url_with([], ['add', 'edit'])) ?>" />
      <h2 class="text-lg font-semibold mb-4"><?= $formMode === 'edit' ? 'Ubah Lokasi' : 'Tambah Lokasi' ?></h2>
      <label class="block mb-3 text-[13px] text-gray-600">Kode rak (contoh: A1)<input name="kode" type="text" value="<?= e($formValues['kode'] ?? '') ?>" class="field mt-1" /></label>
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
