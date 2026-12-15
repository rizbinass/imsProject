<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$d1 = trim((string) ($_GET['ld1'] ?? ''));
$d2 = trim((string) ($_GET['ld2'] ?? ''));
$kat = trim((string) ($_GET['lk'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1)) {
    $d1 = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2)) {
    $d2 = '';
}

$d1Eff = $d1;
$d2Eff = $d2;
$rangeError = false;
if ($d1 !== '' && $d2 !== '' && $d1 > $d2) {
    $rangeError = true;
    $d1Eff = '';
    $d2Eff = '';
}

$kategoris = $pdo->query('SELECT `nama_kategori` FROM `kategori` ORDER BY `id_kategori` ASC')->fetchAll(PDO::FETCH_COLUMN);

$whereKat = '';
$paramsKat = [];
if ($kat !== '') {
    $whereKat = 'WHERE k.`nama_kategori` = ?';
    $paramsKat[] = $kat;
}

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(b.`stok`), 0)
     FROM `barang` b LEFT JOIN `kategori` k ON k.`id_kategori` = b.`id_kategori`
     $whereKat"
);
$stmt->execute($paramsKat);
$totalStok = (int) $stmt->fetchColumn();

$tipisWhere = $whereKat !== '' ? $whereKat . ' AND b.`stok` <= b.`stok_minimum`' : 'WHERE b.`stok` <= b.`stok_minimum`';
$stmt = $pdo->prepare(
    "SELECT b.`nama_barang`, b.`stok`, b.`stok_minimum`
     FROM `barang` b LEFT JOIN `kategori` k ON k.`id_kategori` = b.`id_kategori`
     $tipisWhere
     ORDER BY b.`stok` ASC, b.`id_barang` ASC"
);
$stmt->execute($paramsKat);
$tipis = $stmt->fetchAll();

$whereTrx = [];
$paramsTrx = [];
if ($d1Eff !== '') {
    $whereTrx[] = 'DATE(t.`tanggal_transaksi`) >= ?';
    $paramsTrx[] = $d1Eff;
}
if ($d2Eff !== '') {
    $whereTrx[] = 'DATE(t.`tanggal_transaksi`) <= ?';
    $paramsTrx[] = $d2Eff;
}
if ($kat !== '') {
    $whereTrx[] = 'k.`nama_kategori` = ?';
    $paramsTrx[] = $kat;
}
$trxWhereSql = $whereTrx ? 'WHERE ' . implode(' AND ', $whereTrx) : '';
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM `transaksi` t
     JOIN `barang` b ON b.`id_barang` = t.`id_barang`
     LEFT JOIN `kategori` k ON k.`id_kategori` = b.`id_kategori`
     $trxWhereSql"
);
$stmt->execute($paramsTrx);
$trxCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT k.`nama_kategori`, COALESCE(SUM(b.`stok`), 0) AS stok
     FROM `kategori` k
     LEFT JOIN `barang` b ON b.`id_kategori` = k.`id_kategori`
     $whereKat
     GROUP BY k.`id_kategori`, k.`nama_kategori`
     ORDER BY k.`id_kategori` ASC"
);
$stmt->execute($paramsKat);
$perKat = $stmt->fetchAll();
$maxStok = 1;
foreach ($perKat as $pk) {
    $maxStok = max($maxStok, (int) $pk['stok']);
}

if (($_GET['export'] ?? '') === 'csv') {
    $rowsCsv = [
        ['Laporan Inventaris'],
        ['Kategori', $kat !== '' ? $kat : 'Semua'],
        ['Dari tanggal', $d1Eff !== '' ? $d1Eff : '-'],
        ['Sampai tanggal', $d2Eff !== '' ? $d2Eff : '-'],
        [],
        ['Total stok', $totalStok],
        ['Barang menipis', count($tipis)],
        ['Total transaksi', $trxCount],
        [],
        ['Stok per kategori'],
        ['Kategori', 'Stok'],
    ];
    foreach ($perKat as $pk) {
        $rowsCsv[] = [$pk['nama_kategori'], (int) $pk['stok']];
    }
    $rowsCsv[] = [];
    $rowsCsv[] = ['Barang menipis'];
    $rowsCsv[] = ['Barang', 'Stok', 'Minimum'];
    foreach ($tipis as $b) {
        $rowsCsv[] = [$b['nama_barang'], (int) $b['stok'], (int) $b['stok_minimum']];
    }
    $csv = "\xEF\xBB\xBF";
    $csv .= implode("\r\n", array_map(
        static fn (array $row): string => implode(',', array_map(
            static fn (mixed $cell): string => '"' . str_replace('"', '""', (string) $cell) . '"',
            $row
        )),
        $rowsCsv
    ));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-inventaris.csv"');
    echo $csv;
    exit;
}

if ($rangeError) {
    flash('Tanggal awal tidak boleh melewati tanggal akhir', true);
}

$title = 'Laporan Inventaris';
$active = 'laporan';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
$lbl = 'block text-[17px] text-gray-600 mb-1.5';
$dark = '!border-2 !border-gray-800 !py-2.5 !rounded-md';
$cols = 'grid-cols-[1.6fr_.6fr_.6fr]';
$stat = static function (string $label, int $value, string $tag, string $cls): string {
    return '<div class="bg-brand-900 text-white rounded-[10px] px-5 py-4">'
        . '<div class="text-[16px] text-white/75">' . e($label) . '</div>'
        . '<div class="text-[32px] font-medium leading-tight my-1" data-count="' . $value . '">' . fmt_num($value) . '</div>'
        . '<span class="pill !font-medium !text-[11px] !py-0 ' . e($cls) . '">' . e($tag) . '</span></div>';
};
?>
  <form method="get" action="<?= e(url('pages/laporan.php')) ?>" class="no-print bg-[#EFF2F5] rounded-xl p-4 flex flex-wrap items-end gap-6 -mt-2">
    <div class="flex-1 min-w-[170px]"><label class="<?= $lbl ?>" for="ld1">Dari Tanggal</label><input id="ld1" name="ld1" type="date" value="<?= e($d1) ?>" class="field <?= $dark ?>" /></div>
    <div class="flex-1 min-w-[170px]"><label class="<?= $lbl ?>" for="ld2">Sampai Tanggal</label><input id="ld2" name="ld2" type="date" value="<?= e($d2) ?>" class="field <?= $dark ?>" /></div>
    <div class="flex-1 min-w-[170px]"><label class="<?= $lbl ?>" for="lk">Kategori</label><select id="lk" name="lk" class="field <?= $dark ?>"><option value="">Semua</option><?php foreach ($kategoris as $kn): ?><option value="<?= e($kn) ?>" <?= $kat === $kn ? 'selected' : '' ?>><?= e($kn) ?></option><?php endforeach; ?></select></div>
    <button id="ltampil" class="btn btn-primary btn-md !py-3">Tampilkan</button>
    <a id="lekspor" href="<?= e(page_url_with(['export' => 1])) ?>" class="btn btn-outline btn-md !py-3 !border-2">Ekspor / Cetak</a>
  </form>
  <div id="lbody" class="mt-8">
    <div class="grid-stat grid grid-cols-3 gap-9 max-[1100px]:gap-4">
      <?= $stat('Total stok', $totalStok, 'Semua barang', 'bg-[#E3ECF4] text-[#2F5E8E]') ?>
      <?= $stat('Barang menipis', count($tipis), 'Perlu diisi ulang', 'bg-warn-100 text-warn-700') ?>
      <?= $stat('Total transaksi', $trxCount, 'Sesuai filter', 'bg-[#E3ECF4] text-[#2F5E8E]') ?>
    </div>
    <div class="grid-2 grid grid-cols-2 gap-9 mt-8 max-[1100px]:gap-4">
      <div class="bg-[#EFF2F5] rounded-xl p-5">
        <h2 class="text-[19px] font-semibold mb-3">Stok per kategori</h2>
        <?php if (!$perKat): ?>
          <p class="text-sm text-gray-500">Tidak ada data.</p>
        <?php endif; ?>
        <?php foreach ($perKat as $pk): ?>
          <?php $w = (int) round(((int) $pk['stok'] / $maxStok) * 100); ?>
          <div class="flex items-center gap-4 py-2 text-[16px] font-semibold text-gray-600"><span class="w-[110px]"><?= e($pk['nama_kategori']) ?></span><div class="flex-1 h-1.5 rounded-full bg-[#C3CED8]"><div class="bar h-full rounded-full bg-brand-700" style="width:0" data-w="<?= $w ?>"></div></div><span class="w-14 text-right"><?= fmt_num((int) $pk['stok']) ?></span></div>
        <?php endforeach; ?>
      </div>
      <div class="bg-[#EFF2F5] rounded-xl p-5">
        <h2 class="text-[19px] font-semibold mb-3">Barang menipis</h2>
        <div class="thead !rounded-none !bg-[#D4E8E4] !text-brand-900 grid <?= $cols ?> px-3 py-2 text-[15px]"><span>Barang</span><span class="text-center">Stok</span><span class="text-right pr-3">Minimum</span></div>
        <?php if (!$tipis): ?>
          <p class="p-3 text-sm text-gray-500">Tidak ada barang menipis.</p>
        <?php endif; ?>
        <?php foreach ($tipis as $b): ?>
          <div class="grid <?= $cols ?> px-3 py-2 text-[15px] font-semibold text-gray-600"><span><?= e($b['nama_barang']) ?></span><span class="text-center"><?= (int) $b['stok'] ?></span><span class="text-right pr-3"><?= (int) $b['stok_minimum'] ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

<?php if (($_GET['export'] ?? '') === '1'): ?>
  <div class="overlay no-print" data-overlay-url="<?= e(page_url_with([], ['export'])) ?>">
    <div class="modal text-center">
      <h2 class="text-lg font-semibold mb-1">Ekspor / Cetak Laporan</h2>
      <p class="text-[13px] text-gray-500 mb-5">Pilih cara menyimpan laporan ini.</p>
      <div class="flex gap-3 justify-center">
        <a href="<?= e(page_url_with(['export' => 'csv'])) ?>" download="laporan-inventaris.csv" class="btn btn-primary btn-md" data-export-csv>Ekspor CSV</a>
        <button type="button" class="btn btn-outline btn-md" data-print>Cetak</button>
      </div>
      <a href="<?= e(page_url_with([], ['export'])) ?>" class="inline-block mt-4 text-[13px] text-gray-500 underline">Batal</a>
    </div>
  </div>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/footer.php';
