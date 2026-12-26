<?php
/**
 * Halaman utama aplikasi — mengarahkan ke halaman sesuai role atau ke login.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user !== null) {
    redirect_to(role_home_path((string) $user['role']));
}

redirect_to('login.php');
