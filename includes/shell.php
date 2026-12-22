<?php
declare(strict_types=1);

$u = current_user();
$appSettings = settings();
$hasAlert = false;
if ($appSettings['notif']) {
    $hasAlert = (int) db()->query('SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum')->fetchColumn() > 0;
}

$menu = [
    ['pages/dashboard.php', 'dashboard', 'Dashboard'],
    ['pages/barang.php', 'barang', 'Data Barang'],
    ['pages/kategori.php', 'kategori', 'Kategori Barang'],
    ['pages/supplier.php', 'supplier', 'Data Supplier'],
    ['pages/masuk.php', 'masuk', 'Barang Masuk'],
    ['pages/keluar.php', 'keluar', 'Barang Keluar'],
    ['pages/riwayat.php', 'riwayat', 'Riwayat Transaksi'],
    ['pages/laporan.php', 'laporan', 'Laporan Inventaris'],
    ['pages/pengguna.php', 'pengguna', 'Manajemen Pengguna'],
    ['pages/pengaturan.php', 'pengaturan', 'Pengaturan'],
    ['pages/lokasi.php', 'gudang', 'Lokasi Gudang'],
];
$activeKey = $active ?? '';
$sidebarAvatar = !empty($u['foto'])
    ? '<img src="' . e($u['foto']) . '" alt="" class="rounded-full object-cover bg-white" style="width:36px;height:36px" />'
    : logo(36);
?>
<div class="shell flex min-h-screen">
  <aside class="no-print sidebar w-[228px] shrink-0 bg-side border-r border-gray-700 flex flex-col sticky top-0 h-screen px-[22px] py-6">
    <div class="flex justify-center mb-8"><?= logo(52) ?></div>
    <nav class="flex flex-col gap-[7px] overflow-y-auto">
      <?php foreach ($menu as [$href, $key, $label]): ?>
        <?php if ($key === 'pengguna' && $u['role'] !== 'admin') { continue; } ?>
        <?php if (in_array($key, ['masuk', 'keluar'], true) && !can('transaksi.write')) { continue; } ?>
        <a href="<?= e(url($href)) ?>" class="nav-item <?= $key === $activeKey ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="mt-auto pt-6">
      <div class="bg-brand-900 text-white rounded-xl px-3 py-2.5 flex items-center gap-2.5">
        <span id="sb-av" class="shrink-0"><?= $sidebarAvatar ?></span>
        <div class="min-w-0">
          <div id="sb-name" class="text-[15px] leading-tight truncate"><?= e($u['nama_pengguna']) ?></div>
          <div class="text-[11px] text-white/70"><?= e(role_label($u['role'])) ?></div>
        </div>
      </div>
    </div>
  </aside>
  <main class="flex-1 min-w-0">
    <header class="no-print bg-ink text-white h-[72px] px-[30px] flex items-center justify-between">
      <h1 class="text-[22px] font-semibold"><?= e($title ?? 'Halaman') ?></h1>
      <div class="flex items-center gap-3">
        <a href="<?= e(url('pages/notifikasi.php')) ?>" aria-label="Notifikasi" class="relative text-white"><?= ico('bell') ?><?= $hasAlert ? '<span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-danger-700"></span>' : '' ?></a>
        <a href="<?= e(url('logout.php')) ?>" title="Keluar" aria-label="Keluar" class="btn bg-danger-100 text-danger-700 border border-danger-700 w-8 h-7"><?= ico('logout') ?></a>
      </div>
    </header>
    <section id="page" class="p-[30px] intro">
