<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$d1 = trim((string) ($_GET['fd'] ?? ''));
$d2 = trim((string) ($_GET['fs'] ?? ''));
$j = trim((string) ($_GET['fj'] ?? ''));
$q = trim((string) ($_GET['fq'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1)) {
    $d1 = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2)) {
    $d2 = '';
}
if (!in_array($j, ['Masuk', 'Keluar'], true)) {
    $j = '';
}

$where = [];
$params = [];
if ($j !== '') {
    $where[] = 't.`jenis_transaksi` = ?';
    $params[] = strtolower($j);
}
if ($d1 !== '') {
    $where[] = 'DATE(t.`tanggal_transaksi`) >= ?';
    $params[] = $d1;
}
if ($d2 !== '') {
    $where[] = 'DATE(t.`tanggal_transaksi`) <= ?';
    $params[] = $d2;
}
if ($q !== '') {
    $where[] = 'LOWER(b.`nama_barang`) LIKE LOWER(?)';
    $params[] = '%' . $q . '%';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$baseFrom = 'FROM `transaksi` t
    LEFT JOIN `barang` b ON b.`id_barang` = t.`id_barang`
    LEFT JOIN `pengguna` p ON p.`id_pengguna` = t.`id_pengguna`';

$stmt = $pdo->prepare("SELECT COUNT(*) $baseFrom $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$per = 5;
$pages = max(1, (int) ceil($total / $per));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * $per;

$stmt = $pdo->prepare(
    "SELECT t.*, b.`nama_barang`, p.`nama_pengguna`
     $baseFrom $whereSql
     ORDER BY t.`tanggal_transaksi` DESC, t.`id_transaksi` DESC
     LIMIT $per OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$title = 'Riwayat Transaksi';
$active = 'riwayat';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <form method="get" action="<?= e(url('pages/riwayat.php')) ?>" data-autosubmit class="bg-card rounded-lg p-3 grid grid-cols-4 gap-6 max-[1100px]:grid-cols-2 -mt-2">
    <div><label class="block text-[16px] text-gray-900 mb-1.5" for="fd">Dari Tanggal</label><input id="fd" name="fd" type="date" value="<?= e($d1) ?>" class="field !py-3" /></div>
    <div><label class="block text-[16px] text-gray-900 mb-1.5" for="fs">Sampai Tanggal</label><input id="fs" name="fs" type="date" value="<?= e($d2) ?>" class="field !py-3" /></div>
    <div><label class="block text-[16px] text-gray-900 mb-1.5" for="fj">Status</label><select id="fj" name="fj" class="field !py-3"><option value="">Semua</option><option <?= $j === 'Masuk' ? 'selected' : '' ?>>Masuk</option><option <?= $j === 'Keluar' ? 'selected' : '' ?>>Keluar</option></select></div>
    <div><label class="block text-[16px] text-gray-900 mb-1.5" for="fq">Cari Barang</label><input id="fq" name="fq" value="<?= e($q) ?>" class="field !py-3" placeholder="Nama barang" /></div>
  </form>
  <div class="bg-[#EFF2F5] rounded-lg mt-5">
    <div class="table-wrap">
      <div id="tb">
        <?php $cols = 'grid-cols-[1.1fr_1.3fr_.8fr_1fr_1fr_1.2fr]'; ?>
        <div class="thead grid <?= $cols ?> px-4 py-3 text-[16px]"><span>Tanggal</span><span>Barang</span><span>Jumlah</span><span>Petugas</span><span>Status</span><span>Keterangan</span></div>
        <?php if (!$rows): ?>
          <p class="p-6 text-center text-gray-500 text-sm">Transaksi tidak ditemukan.</p>
        <?php endif; ?>
        <?php foreach ($rows as $t): ?>
          <?php
          $isMasuk = $t['jenis_transaksi'] === 'masuk';
          $parts = explode(' ', fmt_tgl($t['tanggal_transaksi']));
          ?>
          <div class="trow grid <?= $cols ?> px-4 py-4 items-center text-[16px]">
            <span><?= e($parts[0] ?? '') ?><br><?= e($parts[1] ?? '') ?></span>
            <span class="pr-2"><?= e($t['nama_barang'] ?? '-') ?></span>
            <span><?= (int) $t['jumlah'] ?></span>
            <span><?= e($t['nama_pengguna'] ?? '-') ?></span>
            <span><span class="pill pill-sq pill-<?= $isMasuk ? 'masuk' : 'keluar' ?>"><?= $isMasuk ? 'Masuk' : 'Keluar' ?></span></span>
            <span><?= e($t['keterangan']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="px-4 pb-4">
          <div class="flex items-center justify-between mt-4 text-[15px] text-gray-400">
            <span>Menampilkan <?= $total ? $offset + 1 : 0 ?> sampai <?= $offset + count($rows) ?> dari <?= $total ?> transaksi</span>
            <span class="flex gap-2">
              <?php if ($page <= 1): ?>
                <span class="btn btn-outline btn-sm !bg-transparent" style="opacity:.5">Sebelumnya</span>
              <?php else: ?>
                <a href="<?= e(page_url_with(['page' => $page - 1])) ?>" class="btn btn-outline btn-sm !bg-transparent">Sebelumnya</a>
              <?php endif; ?>
              <?php if ($page >= $pages): ?>
                <span class="btn btn-primary btn-sm" style="opacity:.5">Berikutnya</span>
              <?php else: ?>
                <a href="<?= e(page_url_with(['page' => $page + 1])) ?>" class="btn btn-primary btn-sm">Berikutnya</a>
              <?php endif; ?>
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php
require __DIR__ . '/../includes/footer.php';
