<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$appSettings = settings();
$list = [];
if ($appSettings['notif']) {
    $list = $pdo->query(
        'SELECT b.*, l.nama_lokasi
         FROM barang b
         LEFT JOIN lokasi_gudang l ON l.id_lokasi = b.id_lokasi
         WHERE b.stok <= b.stok_minimum
         ORDER BY b.stok ASC, b.id_barang ASC'
    )->fetchAll();
}

$title = 'Notifikasi';
$active = '';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
?>
  <div id="nl" class="max-w-[930px] -mt-2">
    <?php if (!$appSettings['notif']): ?>
      <p class="py-10 text-center text-gray-500 text-[14px]">Notifikasi stok minimum dimatikan. Aktifkan lagi di halaman Pengaturan.</p>
    <?php elseif (!$list): ?>
      <p class="py-10 text-center text-gray-500 text-[14px]">Semua stok aman, tidak ada notifikasi.</p>
    <?php endif; ?>
    <?php foreach ($list as $b): ?>
      <?php $st = status_barang($b); ?>
      <div class="flex items-center gap-4 py-7 border-b border-gray-500">
        <span class="text-warn-700 shrink-0"><?= ico('warn') ?></span>
        <div class="flex-1 min-w-0 text-[13px] text-gray-600 leading-snug"><div><?= e($b['nama_barang']) ?></div><div>stok <?= (int) $b['stok'] ?> - Minimum <?= (int) $b['stok_minimum'] ?> - <?= e($b['nama_lokasi'] ?? '') ?></div></div>
        <span class="pill pill-<?= e(strtolower($st)) ?> !px-6"><?= e($st) ?></span>
        <?php if (can('transaksi.write')): ?>
        <a href="<?= e(url('pages/masuk.php') . '?barang=' . urlencode((string) $b['kode'])) ?>" class="btn btn-dark btn-sm mr-[8%] max-[900px]:mr-0">Isi Stok</a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php
require __DIR__ . '/../includes/footer.php';
