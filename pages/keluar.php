<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login();

$pdo = db();
$u = current_user();
$jenisLabel = 'Keluar';
$jenisDb = 'keluar';
$formAction = url('pages/keluar.php');
$formError = '';
$selectedKode = trim((string) ($_GET['barang'] ?? ''));
$jumlah = '';
$keterangan = '';

if (is_post()) {
    csrf_check();
    $selectedKode = trim((string) ($_POST['barang'] ?? ''));
    $jumlah = trim((string) ($_POST['jumlah'] ?? ''));
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));
    $stmt = $pdo->prepare('SELECT * FROM `barang` WHERE `kode` = ? LIMIT 1');
    $stmt->execute([$selectedKode]);
    $barang = $stmt->fetch();
    $n = (int) $jumlah;
    if (!$barang || !preg_match('/^\d+$/', $jumlah) || $n <= 0) {
        $formError = 'Jumlah tidak valid atau stok tidak cukup.';
    }
    if ($formError === '') {
        if ($jenisDb === 'keluar' && $n > (int) $barang['stok']) {
            $formError = 'Jumlah tidak valid atau stok tidak cukup.';
        }
    }
    if ($formError === '') {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE `barang` SET `stok` = `stok` + ? WHERE `id_barang` = ?'
            );
            $stmt->execute([$jenisDb === 'masuk' ? $n : -$n, (int) $barang['id_barang']]);
            $stmt = $pdo->prepare(
                'INSERT INTO `transaksi` (`id_barang`, `id_pengguna`, `jenis_transaksi`, `jumlah`, `tanggal_transaksi`, `keterangan`)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $barang['id_barang'],
                (int) $u['id_pengguna'],
                $jenisDb,
                $n,
                date('Y-m-d H:i:s'),
                $keterangan !== '' ? $keterangan : '-',
            ]);
            $pdo->commit();
            flash('Barang ' . strtolower($jenisLabel) . ' tersimpan');
            redirect($formAction . '?barang=' . urlencode($selectedKode));
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

$barangs = $pdo->query('SELECT * FROM `barang` ORDER BY `id_barang` ASC')->fetchAll();
$kodeValid = false;
foreach ($barangs as $b) {
    if ((string) $b['kode'] === $selectedKode) {
        $kodeValid = true;
        break;
    }
}
if (!$kodeValid) {
    $selectedKode = $barangs ? (string) $barangs[0]['kode'] : '';
}
$lastTransaksi = $pdo->query(
    'SELECT t.*, b.`nama_barang` FROM `transaksi` t
     LEFT JOIN `barang` b ON b.`id_barang` = t.`id_barang`
     ORDER BY t.`tanggal_transaksi` DESC, t.`id_transaksi` DESC LIMIT 3'
)->fetchAll();

$title = 'Barang Keluar';
$active = 'keluar';
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/shell.php';
require __DIR__ . '/../includes/transaksi_form.php';
require __DIR__ . '/../includes/footer.php';
