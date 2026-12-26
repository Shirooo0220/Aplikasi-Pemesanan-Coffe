<?php
/**
 * Halaman Login Split-Card Modern untuk Admin, Kasir, dan Pelanggan.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$existingUser = current_user();
if ($existingUser !== null) {
    redirect_to(role_home_path((string) $existingUser['role']));
}

$error = '';
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameValue = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($usernameValue === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$usernameValue]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, (string) $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id_user' => (int) $user['id_user'],
                    'nama' => $user['nama'],
                    'username' => $user['username'],
                    'no_hp' => $user['no_hp'],
                    'role' => $user['role'],
                ];
                set_flash('success', 'Selamat datang, ' . $user['nama'] . '!');
                redirect_to(role_home_path((string) $user['role']));
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (Throwable $e) {
            $error = get_db_error_hint($e);
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-single">
    <div class="auth-form-pane">
        <div class="auth-header" style="text-align:center;">
            <div class="auth-badge">&#9749;</div>
            <h1>Masuk ke Shiro Coffee</h1>
            <p>Login untuk Admin, Kasir, maupun Pelanggan</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <div>
                    <?= e($error) ?>
                    <?php if (str_contains($error, 'setup') || str_contains($error, 'MySQL') || str_contains($error, 'Database')): ?>
                        <div style="margin-top:8px;">
                            <a class="btn btn-sm btn-secondary" href="<?= e(app_url('setup.php')) ?>">Buka Setup &amp; Cek Koneksi MySQL</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('login.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" required autofocus
                       value="<?= e($usernameValue) ?>" placeholder="Masukkan username">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required
                       placeholder="Masukkan password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login Sekarang</button>
        </form>

        <p style="text-align:center; margin:16px 0 0; font-size:13.5px;">
            Belum punya akun pelanggan?
            <a href="<?= e(app_url('register.php')) ?>"><strong>Daftar sekarang</strong></a>
        </p>

        <div class="demo-box">
            <strong>Isi Cepat Akun Bawaan:</strong>
            <div class="demo-pills">
                <button type="button" class="demo-pill-btn" data-username="admin" data-password="admin123">Admin (admin)</button>
                <button type="button" class="demo-pill-btn" data-username="kasir" data-password="kasir123">Kasir (kasir)</button>
                <button type="button" class="demo-pill-btn" data-username="pelanggan" data-password="pelanggan123">Pelanggan (pelanggan)</button>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
