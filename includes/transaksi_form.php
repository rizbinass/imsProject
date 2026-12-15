<?php
declare(strict_types=1);

$curBarang = null;
foreach ($barangs as $b) {
    if ((string) $b['kode'] === (string) $selectedKode) {
        $curBarang = $b;
        break;
    }
}
$previewStok = $curBarang ? (int) $curBarang['stok'] : 0;
$previewMin = $curBarang ? (int) $curBarang['stok_minimum'] : 0;
$previewAfter = $previewStok;
if ($previewAfter <= 0) {
    $previewText = 'Habis';
    $previewCls = 'bg-danger-100 text-danger-700';
} elseif ($previewAfter <= $previewMin) {
    $previewText = 'Di bawah minimum (' . $previewMin . ')';
    $previewCls = 'bg-warn-100 text-warn-700';
} else {
    $previewText = 'Di atas minimum (' . $previewMin . ')';
    $previewCls = 'bg-[#D6EBE3] text-[#3A7A55]';
}
?>
  <div class="grid grid-cols-[1fr_334px] gap-8 max-[1100px]:grid-cols-1 items-start -mt-2">
    <form id="ft" method="post" action="<?= e($formAction) ?>" data-jenis="<?= e($jenisDb) ?>" class="bg-slate2-100 rounded-xl p-[18px]" novalidate>
      <?= csrf_field() ?>
      <h2 class="text-[22px] font-semibold mb-5 mt-1">Form Barang <?= e($jenisLabel) ?></h2>
      <label class="block text-[17px] font-semibold mb-1.5">Barang</label>
      <select id="br" name="barang" class="field !bg-[#F5F5F3] mb-4">
        <?php foreach ($barangs as $b): ?>
          <option value="<?= e($b['kode']) ?>" data-stok="<?= (int) $b['stok'] ?>" data-min="<?= (int) $b['stok_minimum'] ?>" <?= (string) $b['kode'] === (string) $selectedKode ? 'selected' : '' ?>><?= e($b['nama_barang']) ?> (<?= e($b['kode']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <label class="block text-[17px] font-semibold mb-1.5">Jumlah</label>
      <input id="jm" name="jumlah" type="number" min="1" value="<?= e($jumlah) ?>" class="field mb-4" placeholder="0" />
      <label class="block text-[17px] font-semibold mb-1.5">Keterangan</label>
      <textarea id="kt" name="keterangan" rows="5" class="field mb-4 resize-none"><?= e($keterangan) ?></textarea>
      <div id="er" class="<?= $formError === '' ? 'hidden' : '' ?> bg-danger-100 text-[#A33A3A] border border-gray-300 rounded-md px-4 py-2 text-[16px] font-semibold mb-4">Jumlah tidak valid atau stok tidak cukup.</div>
      <button class="btn btn-primary text-[20px] px-4 py-2 rounded-md">Simpan Barang <?= e($jenisLabel) ?></button>
    </form>
    <div class="flex flex-col gap-5">
      <div class="bg-slate2-100 rounded-xl p-3.5">
        <h2 class="text-[22px] font-semibold mb-3">Pratinjau Stok</h2>
        <div class="flex items-end justify-between px-1">
          <div><div class="text-gray-500 text-[15px]">Stok saat ini</div><div id="p1" class="text-[32px] font-bold"><?= $previewStok ?></div></div>
          <span class="text-[40px] leading-[1.6] text-gray-800">&#10230;</span>
          <div><div class="text-gray-500 text-[15px]">Setelah transaksi</div><div id="p2" class="text-[32px] font-bold"><?= $previewAfter ?></div></div>
        </div>
        <div id="ps" class="inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold <?= e($previewCls) ?>"><?= e($previewText) ?></div>
      </div>
      <div class="bg-slate2-100 rounded-xl p-3.5">
        <h2 class="text-[22px] font-semibold mb-2">Transaksi terakhir</h2>
        <div id="last">
          <?php foreach ($lastTransaksi as $t): ?>
            <?php $isMasuk = $t['jenis_transaksi'] === 'masuk'; ?>
            <div class="flex justify-between py-1 text-[16px] font-semibold text-gray-600"><span><?= e($t['nama_barang'] ?? '-') ?></span><span><?= $isMasuk ? '+' : '-' ?><?= (int) $t['jumlah'] ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
