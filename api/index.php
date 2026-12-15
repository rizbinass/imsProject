<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, PUT, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

const TABLES = [
    'barang'              => 'id_barang',
    'detail_stock_opname' => 'id_detail',
    'kategori'            => 'id_kategori',
    'lokasi_gudang'       => 'id_lokasi',
    'notifikasi'          => 'id_notifikasi',
    'pengaturan'          => 'id_pengaturan',
    'pengguna'            => 'id_pengguna',
    'penyesuaian_stok'    => 'id_penyesuaian',
    'stock_opname'        => 'id_stock_opname',
    'supplier'            => 'id_supplier',
    'transaksi'           => 'id_transaksi',
];

function json_out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function env_or(string $key, string $default): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? '';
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
        $options[PDO::MYSQL_ATTR_SSL_CA] = is_file($ca) ? $ca : __DIR__ . '/' . $ca;
    }

    return $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $pass,
        $options
    );
}

function ensure_state_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `app_state` (
            `id` TINYINT NOT NULL,
            `data` LONGTEXT NOT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

$path  = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$parts = array_values(array_filter(explode('/', $path), 'strlen'));

if (($parts[0] ?? '') === 'api') {
    array_shift($parts);
}

$table = $parts[0] ?? '';
$id    = $parts[1] ?? null;

try {
    if ($table === '' || $table === 'index.php') {
        db()->query('SELECT 1');
        json_out(['ok' => true, 'db' => 'connected', 'php' => PHP_VERSION]);
    }

    if ($table === 'state') {
        ensure_state_table(db());

        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['PUT', 'POST'], true)) {
            $raw = file_get_contents('php://input');
            if ($raw === false || $raw === '') {
                json_out(['error' => 'empty body'], 400);
            }
            if (strlen($raw) > 8 * 1024 * 1024) {
                json_out(['error' => 'payload too large'], 413);
            }
            $body = json_decode($raw, true);
            $data = is_array($body) ? ($body['data'] ?? null) : null;
            if (!is_array($data)) {
                json_out(['error' => 'data must be a JSON object'], 422);
            }
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                json_out(['error' => 'data cannot be encoded'], 422);
            }
            $stmt = db()->prepare(
                'INSERT INTO `app_state` (`id`, `data`, `updated_at`) VALUES (1, :data, NOW())
                 ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `updated_at` = NOW()'
            );
            $stmt->execute(['data' => $json]);
            json_out(['ok' => true, 'rev' => md5($json)]);
        }

        $stmt = db()->query('SELECT `data` FROM `app_state` WHERE `id` = 1');
        $row = $stmt->fetch();
        if ($row === false) {
            json_out(['rev' => null, 'data' => null]);
        }
        $json = (string) $row['data'];
        $rev = md5($json);
        if (isset($_GET['rev']) && hash_equals($rev, (string) $_GET['rev'])) {
            json_out(['rev' => $rev, 'unchanged' => true]);
        }
        json_out(['rev' => $rev, 'data' => json_decode($json, true)]);
    }

    if (!isset(TABLES[$table])) {
        json_out(['error' => 'unknown table', 'tables' => array_keys(TABLES)], 404);
    }

    $pk = TABLES[$table];

    if ($id !== null) {
        $stmt = db()->prepare("SELECT * FROM `$table` WHERE `$pk` = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        $row === false ? json_out(['error' => 'not found'], 404) : json_out($row);
    }

    $limit  = min(500, max(1, (int) ($_GET['limit'] ?? 100)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    $stmt = db()->prepare("SELECT * FROM `$table` ORDER BY `$pk` LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    json_out($stmt->fetchAll());
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_out(['error' => 'server error'], 500);
}
