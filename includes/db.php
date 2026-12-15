<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

function dotenv_values(): array
{
    static $vars = null;
    if ($vars !== null) {
        return $vars;
    }
    $vars = [];
    $file = dirname(__DIR__) . '/.env';
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (strlen($value) > 1 && (
                ($value[0] === '"' && str_ends_with($value, '"')) ||
                ($value[0] === "'" && str_ends_with($value, "'"))
            )) {
                $value = substr($value, 1, -1);
            }
            $vars[$key] = $value;
        }
    }
    return $vars;
}

function env_or(string $key, string $default): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? '';
    }
    if ($value === '' || $value === null) {
        $value = dotenv_values()[$key] ?? '';
    }
    return ($value === '' || $value === null) ? $default : (string) $value;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env_or('DB_HOST', '127.0.0.1');
    $port = env_or('DB_PORT', '3306');
    $name = env_or('DB_NAME', 'stokpedia');
    $user = env_or('DB_USER', 'root');
    $pass = env_or('DB_PASSWORD', '');

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    $ca = env_or('DB_SSL_CA', '');
    if ($ca !== '') {
        $options[PDO::MYSQL_ATTR_SSL_CA] = is_file($ca) ? $ca : dirname(__DIR__) . '/' . $ca;
    }

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $pass,
        $options
    );
    migrate($pdo);
    return $pdo;
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function migrate(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `pengaturan` (
            `id_pengaturan` int(11) NOT NULL AUTO_INCREMENT,
            `nama_pengaturan` varchar(100) DEFAULT NULL,
            `nilai` text DEFAULT NULL,
            `keterangan` text DEFAULT NULL,
            PRIMARY KEY (`id_pengaturan`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $version = 0;
    try {
        $stmt = $pdo->prepare("SELECT `nilai` FROM `pengaturan` WHERE `nama_pengaturan` = 'schema_version' LIMIT 1");
        $stmt->execute();
        $version = (int) ($stmt->fetchColumn() ?: 0);
    } catch (Throwable) {
        $version = 0;
    }
    if ($version >= 1) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `kategori` (
            `id_kategori` int(11) NOT NULL AUTO_INCREMENT,
            `nama_kategori` varchar(100) DEFAULT NULL,
            `deskripsi` text DEFAULT NULL,
            PRIMARY KEY (`id_kategori`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `lokasi_gudang` (
            `id_lokasi` int(11) NOT NULL AUTO_INCREMENT,
            `nama_lokasi` varchar(100) DEFAULT NULL,
            `deskripsi` text DEFAULT NULL,
            PRIMARY KEY (`id_lokasi`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `barang` (
            `id_barang` int(11) NOT NULL AUTO_INCREMENT,
            `kode` varchar(20) DEFAULT NULL,
            `id_kategori` int(11) DEFAULT NULL,
            `id_lokasi` int(11) DEFAULT NULL,
            `nama_barang` varchar(100) DEFAULT NULL,
            `satuan` varchar(20) DEFAULT NULL,
            `stok` int(11) DEFAULT NULL,
            `stok_minimum` int(11) DEFAULT NULL,
            `harga` decimal(10,2) DEFAULT NULL,
            PRIMARY KEY (`id_barang`),
            UNIQUE KEY `uniq_barang_kode` (`kode`),
            KEY `fk_barang_kategori` (`id_kategori`),
            KEY `fk_barang_lokasi` (`id_lokasi`),
            CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`),
            CONSTRAINT `fk_barang_lokasi` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi_gudang` (`id_lokasi`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `supplier` (
            `id_supplier` int(11) NOT NULL AUTO_INCREMENT,
            `nama_supplier` varchar(100) DEFAULT NULL,
            `kontak` varchar(100) DEFAULT NULL,
            `telepon` varchar(100) DEFAULT NULL,
            `alamat` text DEFAULT NULL,
            PRIMARY KEY (`id_supplier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `pengguna` (
            `id_pengguna` int(11) NOT NULL AUTO_INCREMENT,
            `nama_pengguna` varchar(100) DEFAULT NULL,
            `email` varchar(100) DEFAULT NULL,
            `username` varchar(50) DEFAULT NULL,
            `password` varchar(255) DEFAULT NULL,
            `role` enum(\'admin\',\'petugas\',\'pimpinan\') DEFAULT NULL,
            `status` tinyint(1) DEFAULT 1,
            `foto` longtext DEFAULT NULL,
            `terakhir_login` datetime DEFAULT NULL,
            PRIMARY KEY (`id_pengguna`),
            UNIQUE KEY `uniq_pengguna_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `transaksi` (
            `id_transaksi` int(11) NOT NULL AUTO_INCREMENT,
            `id_barang` int(11) DEFAULT NULL,
            `id_pengguna` int(11) DEFAULT NULL,
            `id_supplier` int(11) DEFAULT NULL,
            `jenis_transaksi` enum(\'masuk\',\'keluar\') DEFAULT NULL,
            `jumlah` int(11) DEFAULT NULL,
            `tanggal_transaksi` datetime DEFAULT NULL,
            `keterangan` text DEFAULT NULL,
            PRIMARY KEY (`id_transaksi`),
            KEY `fk_transaksi_barang` (`id_barang`),
            KEY `fk_transaksi_pengguna` (`id_pengguna`),
            KEY `fk_transaksi_supplier` (`id_supplier`),
            CONSTRAINT `fk_transaksi_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`),
            CONSTRAINT `fk_transaksi_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
            CONSTRAINT `fk_transaksi_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    if (!column_exists($pdo, 'barang', 'kode')) {
        $pdo->exec("ALTER TABLE `barang` ADD COLUMN `kode` varchar(20) DEFAULT NULL AFTER `id_barang`");
        $pdo->exec("UPDATE `barang` SET `kode` = CONCAT('BRG-', LPAD(`id_barang`, 3, '0')) WHERE `kode` IS NULL OR `kode` = ''");
    }
    if (!column_exists($pdo, 'supplier', 'telepon')) {
        $pdo->exec("ALTER TABLE `supplier` ADD COLUMN `telepon` varchar(100) DEFAULT NULL AFTER `kontak`");
    }
    if (!column_exists($pdo, 'pengguna', 'foto')) {
        $pdo->exec("ALTER TABLE `pengguna` ADD COLUMN `foto` longtext DEFAULT NULL AFTER `status`");
    }

    $defaults = [
        ['stok_minimum', '10', 'Batas stok minimum bawaan'],
        ['notifikasi', '1', 'Aktifkan notifikasi stok minimum'],
    ];
    foreach ($defaults as [$name, $value, $desc]) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM `pengaturan` WHERE `nama_pengaturan` = ?');
        $stmt->execute([$name]);
        if ((int) $stmt->fetchColumn() === 0) {
            $stmt = $pdo->prepare('INSERT INTO `pengaturan` (`nama_pengaturan`, `nilai`, `keterangan`) VALUES (?, ?, ?)');
            $stmt->execute([$name, $value, $desc]);
        }
    }

    $users = (int) $pdo->query('SELECT COUNT(*) FROM `pengguna`')->fetchColumn();
    $barang = (int) $pdo->query('SELECT COUNT(*) FROM `barang`')->fetchColumn();
    if ($users === 0 && $barang === 0) {
        seed_database($pdo);
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `pengaturan` WHERE `nama_pengaturan` = 'schema_version'");
    $stmt->execute();
    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO `pengaturan` (`nama_pengaturan`, `nilai`, `keterangan`) VALUES ('schema_version', '1', 'Versi skema database')");
    } else {
        $pdo->exec("UPDATE `pengaturan` SET `nilai` = '1' WHERE `nama_pengaturan` = 'schema_version'");
    }
}

function seed_database(PDO $pdo): void
{
    $catIds = [];
    foreach (['ATK', 'Elektronik', 'Perabot', 'Kebersihan'] as $nama) {
        $stmt = $pdo->prepare('SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = ? LIMIT 1');
        $stmt->execute([$nama]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            $stmt = $pdo->prepare('INSERT INTO `kategori` (`nama_kategori`) VALUES (?)');
            $stmt->execute([$nama]);
            $id = $pdo->lastInsertId();
        }
        $catIds[$nama] = (int) $id;
    }

    $lokIds = [];
    foreach (['C1', 'C2', 'C3', 'C4', 'A1', 'A2', 'A3', 'A4', 'B1', 'B2', 'B3', 'B4'] as $kode) {
        $nama = 'Rak ' . $kode;
        $stmt = $pdo->prepare('SELECT `id_lokasi` FROM `lokasi_gudang` WHERE `nama_lokasi` = ? LIMIT 1');
        $stmt->execute([$nama]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            $stmt = $pdo->prepare('INSERT INTO `lokasi_gudang` (`nama_lokasi`) VALUES (?)');
            $stmt->execute([$nama]);
            $id = $pdo->lastInsertId();
        }
        $lokIds[$nama] = (int) $id;
    }

    $userIds = [];
    $seedUsers = [
        ['Admin Utama', 'admin', 'admin123', 'admin'],
        ['Petugas Gudang', 'petugas', 'petugas123', 'petugas'],
        ['Pimpinan', 'pimpinan', 'pimpinan123', 'pimpinan'],
    ];
    foreach ($seedUsers as [$nama, $username, $password, $role]) {
        $stmt = $pdo->prepare('SELECT `id_pengguna` FROM `pengguna` WHERE `username` = ? LIMIT 1');
        $stmt->execute([$username]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            $stmt = $pdo->prepare(
                'INSERT INTO `pengguna` (`nama_pengguna`, `email`, `username`, `password`, `role`, `status`)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$nama, '', $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            $id = $pdo->lastInsertId();
        }
        $userIds[$username] = (int) $id;
    }

    $barangIds = [];
    $seedBarang = [
        ['BRG-001', 'Kertas A4 80 gsm', 'ATK', 'Rak A1', 120, 24],
        ['BRG-002', 'Pulpen Hitam', 'ATK', 'Rak A1', 18, 24],
        ['BRG-003', 'Mouse Wireless', 'Elektronik', 'Rak B1', 35, 10],
        ['BRG-004', 'Kabel HDMI 2 m', 'Elektronik', 'Rak B2', 0, 12],
        ['BRG-005', 'Tinta Printer Hitam', 'Elektronik', 'Rak B3', 6, 10],
        ['BRG-006', 'Map Folder', 'ATK', 'Rak A3', 64, 20],
        ['BRG-007', 'Keyboard Wireless', 'Elektronik', 'Rak B1', 22, 8],
    ];
    foreach ($seedBarang as [$kode, $nama, $kategori, $lokasi, $stok, $min]) {
        $stmt = $pdo->prepare('SELECT `id_barang` FROM `barang` WHERE `kode` = ? LIMIT 1');
        $stmt->execute([$kode]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            $stmt = $pdo->prepare(
                'INSERT INTO `barang` (`kode`, `id_kategori`, `id_lokasi`, `nama_barang`, `stok`, `stok_minimum`)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$kode, $catIds[$kategori], $lokIds[$lokasi], $nama, $stok, $min]);
            $id = $pdo->lastInsertId();
        }
        $barangIds[$nama] = (int) $id;
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM `supplier`')->fetchColumn() === 0) {
        $seedSupplier = [
            ['PT Sumber Jaya', 'Udin', '0812-1111-2222', 'Jakarta'],
            ['PT Jaya Jakarta', 'Cerine', '0812-1234-5678', 'Bekasi'],
            ['UD Berkah Ajadi', 'Agus', '0812-0000-2154', 'Bogor'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO `supplier` (`nama_supplier`, `kontak`, `telepon`, `alamat`) VALUES (?, ?, ?, ?)'
        );
        foreach ($seedSupplier as $row) {
            $stmt->execute($row);
        }
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM `transaksi`')->fetchColumn() === 0) {
        $petugasId = $userIds['petugas'] ?? null;
        $seedTransaksi = [
            ['2026-11-18 10:42:00', 'Kertas A4 80 gsm', 'masuk', 50, 'Pembelian Bulanan'],
            ['2026-11-18 09:15:00', 'Pulpen Hitam', 'keluar', 12, 'Dipakai kantor'],
            ['2026-11-17 16:03:00', 'Mouse Wireless', 'keluar', 3, 'Divisi IT'],
            ['2026-11-17 11:20:00', 'Map Folder', 'masuk', 20, 'Restok'],
            ['2026-11-16 14:05:00', 'Keyboard Wireless', 'keluar', 7, 'Divisi IT'],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO `transaksi` (`id_barang`, `id_pengguna`, `jenis_transaksi`, `jumlah`, `tanggal_transaksi`, `keterangan`)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($seedTransaksi as [$tgl, $barang, $jenis, $jumlah, $ket]) {
            if (!isset($barangIds[$barang])) {
                continue;
            }
            $stmt->execute([$barangIds[$barang], $petugasId, $jenis, $jumlah, $tgl, $ket]);
        }
    }
}
