<?php
/**
 * Halaman Registrasi Mandiri Pelanggan.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$existingUser = current_user();
if ($existingUser !== null) {
    redirect_to(role_home_path((string) $existingUser['role']));
}

$error = '';
$form = [
    'nama' => '',
    'username' => '',
    'no_hp' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $form['username'] = trim((string) ($_POST['username'] ?? ''));
    $form['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['password_confirm'] ?? '');

    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } elseif ($form['nama'] === '' || $form['username'] === '' || $form['no_hp'] === '' || $password === '') {
        $error = 'Seluruh field wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $form['username'])) {
        $error = 'Username harus 3-50 karakter (huruf, angka, titik, garis bawah, atau strip).';
    } elseif (!is_valid_phone($form['no_hp'])) {
        $error = 'Nomor HP harus berisi 8 hingga 20 digit angka.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $pdo = get_db();
            $check = $pdo->prepare('SELECT id_user FROM users WHERE username = ? LIMIT 1');
            $check->execute([$form['username']]);
            if ($check->fetch()) {
                $error = 'Username sudah terdaftar. Silakan gunakan username lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (nama, username, password, no_hp, role, tanggal_daftar)
                     VALUES (?, ?, ?, ?, ?, NOW())'
                );
                $stmt->execute([$form['nama'], $form['username'], $hash, $form['no_hp'], 'pelanggan']);
                set_flash('success', 'Registrasi berhasil! Silakan login menggunakan akun Anda.');
                redirect_to('login.php');
            }
        } catch (Throwable $e) {
            $error = get_db_error_hint($e);
        }
    }
}

$pageTitle = 'Registrasi Pelanggan';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-single">
    <div class="auth-form-pane">
        <div class="auth-header" style="text-align:center;">
            <div class="auth-badge">&#129379;</div>
            <h1>Registrasi Pelanggan</h1>
            <p>Buat akun untuk memesan produk kopi secara online</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('register.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" class="form-control" required maxlength="100"
                       value="<?= e($form['nama']) ?>" placeholder="Contoh: Andi Wijaya">
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required maxlength="50"
                       value="<?= e($form['username']) ?>" placeholder="Minimal 3 karakter, tanpa spasi">
            </div>
            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" required maxlength="20"
                       value="<?= e($form['no_hp']) ?>" placeholder="Contoh: 081234567890">
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required minlength="6"
                           placeholder="Min. 6 karakter">
                </div>
                <div class="form-group">
                    <label for="password_confirm">Konfirmasi Password</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="6"
                           placeholder="Ulangi password">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Daftar Akun</button>
        </form>

        <p style="text-align:center; margin:16px 0 0; font-size:13.5px;">
            Sudah memiliki akun?
            <a href="<?= e(app_url('login.php')) ?>"><strong>Login di sini</strong></a>
        </p>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
