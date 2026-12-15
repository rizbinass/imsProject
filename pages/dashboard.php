<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$totalBarang = (int) $pdo->query('SELECT COUNT(*) FROM `barang`')->fetchColumn();
$totalStok = (int) $pdo->query('SELECT COALESCE(SUM(`stok`), 0) FROM `barang`')->fetchColumn();
$tipisCount = (int) $pdo->query('SELECT COUNT(*) FROM `barang` WHERE `stok` <= `stok_minimum`')->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM `transaksi` WHERE DATE(`tanggal_transaksi`) = ?');
$stmt->execute([date('Y-m-d')]);
$trxHariIni = (int) $stmt->fetchColumn();

$act = $pdo->query(
    'SELECT t.*, b.`nama_barang`, b.`kode`
     FROM `transaksi` t LEFT JOIN `barang` b ON b.`id_barang` = t.`id_barang`
     ORDER BY t.`tanggal_transaksi` DESC, t.`id_transaksi` DESC LIMIT 5'
)->fetchAll();
$paling = $pdo->query('SELECT * FROM `barang` ORDER BY `stok` ASC, `id_barang` ASC LIMIT 5')->fetchAll();

$title = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';

$stat = function (string $label, int $value, string $tag, string $cls): string {
    return '<div class="bg-card rounded-xl p-5"><div class="text-[15px] text-gray-600">' . e($label) . '</div>'
        . '<div class="text-[32px] font-medium leading-tight my-1" data-count="' . $value . '">' . fmt_num($value) . '</div>'
        . '<span class="pill !font-medium !text-[11px] !py-0 ' . e($cls) . '">' . e($tag) . '</span></div>';
};
$card = function (string $titleText, string $rows): string {
    return '<div class="bg-card rounded-2xl px-7 py-7"><h2 class="text-[22px] font-semibold mb-4">' . e($titleText) . '</h2>' . $rows . '</div>';
};
$rowCls = 'flex items-center border-b border-gray-800 py-3 text-[17px]';
?>
  <div class="grid-stat grid grid-cols-4 gap-9 max-[1100px]:gap-4">
    <?= $stat('Jenis barang', $totalBarang, 'Terdaftar', 'bg-[#E3ECF4] text-[#2F5E8E]') ?>
    <?= $stat('Total Stock', $totalStok, 'Semua Barang', 'bg-[#E3ECF4] text-[#2F5E8E]') ?>
    <?= $stat('Stock Menipis', $tipisCount, 'Restock', 'bg-warn-100 text-warn-700') ?>
    <?= $stat('Transaksi', $trxHariIni ?: count($act), $trxHariIni ? 'Hari ini' : 'Terbaru', 'bg-[#E3ECF4] text-[#2F5E8E]') ?>
  </div>
  <div class="bg-warn-100 text-warn-700 rounded-xl mt-7 px-7 py-4 flex items-center gap-4 justify-between">
    <div class="flex items-center gap-4"><?= ico('warn') ?><div><div class="font-semibold text-[15px]"><?= $tipisCount ?> barang perlu di isi ulang</div><div class="text-[13px]">stok sudah mencapai atau di bawah batas maksimum</div></div></div>
    <a href="<?= e(url('pages/barang.php')) ?>" class="btn btn-primary text-[15px] px-5 py-2 text-white">Data Barang</a>
  </div>
  <div class="grid-2 grid grid-cols-2 gap-9 mt-8 max-[1100px]:gap-4">
    <?= $card('Stok paling tipis', implode('', array_map(function (array $b) use ($rowCls): string {
        return '<div class="' . $rowCls . ' justify-between"><span>' . e($b['nama_barang']) . '</span><span class="pill !bg-warn-100 !text-warn-700 !text-[16px] !px-3 !py-0">' . (int) $b['stok'] . '</span></div>';
    }, $paling)) ?: '') ?>
    <?= $card('Aktivitas terbaru', implode('', array_map(function (array $t) use ($rowCls): string {
        $isMasuk = $t['jenis_transaksi'] === 'masuk';
        return '<div class="' . $rowCls . '"><span class="flex-1">' . e($t['nama_barang'] ?? '-') . '</span>'
            . '<span class="w-16 text-right mr-4">' . ($isMasuk ? '+' : '-') . (int) $t['jumlah'] . '</span>'
            . '<span class="pill w-[90px] text-center ' . ($isMasuk ? 'pill-white-ok' : 'pill-white-out') . '">' . ($isMasuk ? 'Masuk' : 'Keluar') . '</span></div>';
    }, $act)) ?: '') ?>
  </div>
<?php
require __DIR__ . '/../includes/footer.php';
