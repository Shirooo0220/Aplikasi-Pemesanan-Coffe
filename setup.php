<?php
/**
 * Halaman Setup & Diagnostik Koneksi MySQL — Shiro Coffee.
 * Membantu mengecek status MySQL (port 3306/3307), menyimpan konfigurasi lokal,
 * serta membuat database db_eorder_coffee dan data awal secara otomatis.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$statusMessage = '';
$statusType = 'info';
$detectedHint = '';

$host = DB_HOST;
$port = DB_PORT;
$dbName = DB_NAME;
$dbUser = DB_USER;
$dbPass = DB_PASS;

/**
 * Menguji koneksi ke server MySQL (tanpa memilih database dulu).
 *
 * @return array{ok: bool, pdo?: PDO, error?: string}
 */
function test_mysql_server(string $host, string $port, string $user, string $pass): array
{
    try {
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 3,
        ]);
        return ['ok' => true, 'pdo' => $pdo];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $statusType = 'danger';
        $statusMessage = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $host = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $port = trim((string) ($_POST['db_port'] ?? '3306'));
        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($_POST['db_name'] ?? 'db_eorder_coffee')) ?: 'db_eorder_coffee';
        $dbUser = trim((string) ($_POST['db_user'] ?? 'root'));
        $dbPass = (string) ($_POST['db_pass'] ?? '');
        $action = (string) ($_POST['action'] ?? 'test_and_setup');

        $serverTest = test_mysql_server($host, $port, $dbUser, $dbPass);
        if (!$serverTest['ok']) {
            $statusType = 'danger';
            $statusMessage = 'Gagal terhubung ke server MySQL (' . $host . ':' . $port . '): ' . $serverTest['error'];
        } else {
            /** @var PDO $serverPdo */
            $serverPdo = $serverTest['pdo'];

            // Simpan konfigurasi ke config/db_local.php agar dipakai seluruh aplikasi
            $localPhp = "<?php\nreturn " . var_export([
                'host' => $host,
                'port' => $port,
                'name' => $dbName,
                'user' => $dbUser,
                'pass' => $dbPass,
            ], true) . ";\n";
            file_put_contents(__DIR__ . '/config/db_local.php', $localPhp);

            if ($action === 'save_only') {
                $statusType = 'success';
                $statusMessage = 'Koneksi ke server MySQL berhasil dan konfigurasi disimpan.';
            } else {
                try {
                    $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $serverPdo->exec("USE `$dbName`");

                    $sqlFile = __DIR__ . '/database.sql';
                    $sqlRaw = is_file($sqlFile) ? (string) file_get_contents($sqlFile) : '';

                    // Eksekusi hanya statement DDL jika tabel belum ada, dan seed jika masih kosong
                    $serverPdo->exec("
                        CREATE TABLE IF NOT EXISTS `users` (
                          `id_user` INT NOT NULL AUTO_INCREMENT,
                          `nama` VARCHAR(100) NOT NULL,
                          `username` VARCHAR(50) NOT NULL,
                          `password` VARCHAR(255) NOT NULL,
                          `no_hp` VARCHAR(20) NOT NULL,
                          `role` ENUM('admin', 'kasir', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
                          `tanggal_daftar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                          PRIMARY KEY (`id_user`),
                          UNIQUE KEY `uq_users_username` (`username`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                    $serverPdo->exec("
                        CREATE TABLE IF NOT EXISTS `produk` (
                          `id_produk` INT NOT NULL AUTO_INCREMENT,
                          `nama_produk` VARCHAR(100) NOT NULL,
                          `harga` DECIMAL(12, 2) NOT NULL,
                          `stok` INT NOT NULL DEFAULT 0,
                          `gambar` VARCHAR(255) NOT NULL DEFAULT '',
                          PRIMARY KEY (`id_produk`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                    $serverPdo->exec("
                        CREATE TABLE IF NOT EXISTS `pesanan` (
                          `id_pesanan` INT NOT NULL AUTO_INCREMENT,
                          `id_user` INT NOT NULL,
                          `nama_pelanggan` VARCHAR(100) NOT NULL,
                          `no_hp` VARCHAR(20) NOT NULL,
                          `total_harga` DECIMAL(12, 2) NOT NULL,
                          `status_pesanan` ENUM('Pending', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Pending',
                          `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                          PRIMARY KEY (`id_pesanan`),
                          KEY `idx_pesanan_user` (`id_user`),
                          KEY `idx_pesanan_status` (`status_pesanan`),
                          CONSTRAINT `fk_pesanan_user`
                            FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
                            ON UPDATE CASCADE
                            ON DELETE RESTRICT
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");
                    $serverPdo->exec("
                        CREATE TABLE IF NOT EXISTS `detail_pesanan` (
                          `id_detail` INT NOT NULL AUTO_INCREMENT,
                          `id_pesanan` INT NOT NULL,
                          `id_produk` INT NOT NULL,
                          `harga_satuan` DECIMAL(12, 2) NOT NULL,
                          `jumlah` INT NOT NULL,
                          `subtotal` DECIMAL(12, 2) NOT NULL,
                          PRIMARY KEY (`id_detail`),
                          KEY `idx_detail_pesanan` (`id_pesanan`),
                          KEY `idx_detail_produk` (`id_produk`),
                          CONSTRAINT `fk_detail_pesanan`
                            FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
                            ON UPDATE CASCADE
                            ON DELETE CASCADE,
                          CONSTRAINT `fk_detail_produk`
                            FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`)
                            ON UPDATE CASCADE
                            ON DELETE RESTRICT
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                    ");

                    $userCount = (int) $serverPdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                    if ($userCount === 0) {
                        $insUser = $serverPdo->prepare(
                            'INSERT INTO users (nama, username, password, no_hp, role) VALUES (?, ?, ?, ?, ?)'
                        );
                        $insUser->execute(['Administrator Kedai', 'admin', password_hash('admin123', PASSWORD_DEFAULT), '081234567890', 'admin']);
                        $insUser->execute(['Kasir Utama', 'kasir', password_hash('kasir123', PASSWORD_DEFAULT), '081298765432', 'kasir']);
                        $insUser->execute(['Budi Santoso', 'pelanggan', password_hash('pelanggan123', PASSWORD_DEFAULT), '081355556666', 'pelanggan']);
                    }

                    $prodCount = (int) $serverPdo->query('SELECT COUNT(*) FROM produk')->fetchColumn();
                    if ($prodCount === 0) {
                        $insProd = $serverPdo->prepare(
                            'INSERT INTO produk (nama_produk, harga, stok, gambar) VALUES (?, ?, ?, ?)'
                        );
                        $seeds = [
                            ['Espresso Single Shot', 15000, 35, 'assets/img/espresso.jpg'],
                            ['Iced Americano', 20000, 40, 'assets/img/americano.jpg'],
                            ['Hot Cappuccino', 25000, 30, 'assets/img/cappuccino.jpg'],
                            ['Caffe Latte', 26000, 28, 'assets/img/caffe-latte.jpg'],
                            ['Kopi Susu Gula Aren', 22000, 50, 'assets/img/kopi-susu-gula-aren.svg'],
                            ['Caramel Macchiato', 29000, 20, 'assets/img/caramel-macchiato.jpg'],
                            ['Iced Cafe Mocha', 28000, 25, 'assets/img/mocha.jpg'],
                            ['Signature Matcha Latte', 27000, 0, 'assets/img/matcha-latte.jpg'],
                        ];
                        foreach ($seeds as $s) {
                            $insProd->execute($s);
                        }
                    }

                    $statusType = 'success';
                    $statusMessage = 'Koneksi berhasil! Database "' . $dbName . '", 4 tabel, dan data awal sudah siap digunakan.';
                } catch (Throwable $e) {
                    $statusType = 'danger';
                    $statusMessage = 'Terhubung ke MySQL, tetapi gagal menyiapkan database: ' . $e->getMessage();
                }
            }
        }
    }
} else {
    try {
        get_db();
        $statusType = 'success';
        $statusMessage = 'Koneksi ke database "' . DB_NAME . '" di ' . DB_HOST . ':' . DB_PORT . ' berjalan normal.';
    } catch (Throwable $e) {
        $statusType = 'warning';
        $statusMessage = get_db_error_hint($e);
        $detectedHint = $e->getMessage();
    }
}

$pageTitle = 'Setup & Cek Koneksi MySQL';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Setup &amp; Diagnostik MySQL</h1>
        <p class="page-subtitle">Uji koneksi XAMPP MySQL dan buat database <code>db_eorder_coffee</code> secara otomatis.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(app_url('login.php')) ?>">Ke Halaman Login &rarr;</a>
</div>

<div class="alert alert-<?= e($statusType) ?>">
    <strong>Status:</strong> <?= e($statusMessage) ?>
    <?php if ($detectedHint !== ''): ?>
        <div style="margin-top:6px;"><small>Detail teknis: <code><?= e($detectedHint) ?></code></small></div>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title">Pengaturan Koneksi MySQL</h2>
        <form method="post" action="<?= e(app_url('setup.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="grid-2">
                <div class="form-group">
                    <label for="db_host">Host MySQL</label>
                    <input type="text" id="db_host" name="db_host" class="form-control" required value="<?= e($host) ?>">
                </div>
                <div class="form-group">
                    <label for="db_port">Port MySQL</label>
                    <input type="text" id="db_port" name="db_port" class="form-control" required value="<?= e($port) ?>" placeholder="3306 atau 3307">
                </div>
            </div>
            <div class="form-group">
                <label for="db_name">Nama Database</label>
                <input type="text" id="db_name" name="db_name" class="form-control" required value="<?= e($dbName) ?>">
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label for="db_user">Username MySQL</label>
                    <input type="text" id="db_user" name="db_user" class="form-control" required value="<?= e($dbUser) ?>">
                </div>
                <div class="form-group">
                    <label for="db_pass">Password MySQL</label>
                    <input type="password" id="db_pass" name="db_pass" class="form-control" value="<?= e($dbPass) ?>" placeholder="Kosongkan untuk XAMPP default">
                </div>
            </div>
            <div class="inline-form">
                <button type="submit" name="action" value="test_and_setup" class="btn btn-primary">
                    Hubungkan &amp; Buat Database Otomatis
                </button>
                <button type="submit" name="action" value="save_only" class="btn btn-secondary">
                    Tes &amp; Simpan Pengaturan Saja
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title">Panduan Jika Gagal Terhubung MySQL</h2>
        <ol style="padding-left:18px; margin:0; display:grid; gap:10px;">
            <li><strong>Cek XAMPP Control Panel:</strong> Pastikan baris <strong>MySQL</strong> berstatus hijau (Running) dan memiliki nomor port (umumnya <code>3306</code>).</li>
            <li><strong>Port selain 3306:</strong> Jika di XAMPP tertulis port <code>3307</code> atau <code>3308</code>, ubah kolom <em>Port MySQL</em> di samping lalu klik <em>Hubungkan &amp; Buat Database Otomatis</em>.</li>
            <li><strong>Database belum diimpor:</strong> Jika MySQL sudah menyala tetapi muncul pesan <em>Unknown database 'db_eorder_coffee'</em>, cukup klik tombol <em>Hubungkan &amp; Buat Database Otomatis</em> di samping.</li>
            <li><strong>Jika MySQL di XAMPP gagal Start (error port/shutdown unexpectedly):</strong> Klik <em>Config &rarr; my.ini</em> di XAMPP atau periksa apakah ada layanan MySQL lain yang memakai port 3306.</li>
        </ol>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
