<?php
/**
 * E-Struk Elektronik — tampilan struk digital modern dan siap cetak (Print / Save PDF).
 * Dapat diakses oleh Admin, Kasir, dan Pelanggan pemilik pesanan.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/order_service.php';
require_once __DIR__ . '/includes/product_service.php';

$user = require_login();
$pdo = get_db();

$idPesanan = (int) ($_GET['id'] ?? 0);
$restrictUser = ($user['role'] === 'pelanggan') ? (int) $user['id_user'] : null;
$order = fetch_order_detail($pdo, $idPesanan, $restrictUser);

if ($order === null) {
    set_flash('danger', 'E-Struk tidak ditemukan atau bukan milik akun Anda.');
    redirect_to(role_home_path((string) $user['role']));
}

$backPath = match ($user['role']) {
    'admin' => 'admin/pesanan_detail.php?id=' . $idPesanan,
    'kasir' => 'kasir/pesanan_detail.php?id=' . $idPesanan,
    default => 'pelanggan/pesanan_detail.php?id=' . $idPesanan,
};

$subtotalProduk = (float) ($order['subtotal_produk'] ?? 0);
if ($subtotalProduk <= 0) {
    $subtotalProduk = (float) $order['total_harga'] + (float) ($order['diskon'] ?? 0);
}
$diskon = (float) ($order['diskon'] ?? 0);
$kodeVoucher = (string) ($order['kode_voucher'] ?? '');
$metode = (string) ($order['metode_pembayaran'] ?? 'Bayar di Kasir');
$statusBayar = (string) ($order['status_pembayaran'] ?? 'Belum Lunas');
$catatanBayar = (string) ($order['catatan_pembayaran'] ?? '');

$pageTitle = 'E-Struk #' . $idPesanan;
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header no-print">
    <div>
        <h1>E-Struk Pesanan</h1>
        <p class="page-subtitle">Struk digital resmi Shiro Coffee. Gunakan tombol cetak untuk mencetak atau menyimpan PDF.</p>
    </div>
    <div class="inline-form">
        <a class="btn btn-secondary" href="<?= e(app_url($backPath)) ?>">&larr; Kembali ke Detail</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">&#128424; Cetak / Simpan PDF</button>
    </div>
</div>

<div class="estruk-wrapper">
    <div class="estruk-paper">
        <div class="estruk-head">
            <div class="estruk-logo">&#9749;</div>
            <h2>SHIRO COFFEE</h2>
            <p>Pastel Brew Bar &middot; Coffee Shop</p>
            <div class="estruk-code">#STRK-<?= str_pad((string) $idPesanan, 5, '0', STR_PAD_LEFT) ?></div>
        </div>

        <div class="estruk-divider"></div>

        <div class="estruk-meta">
            <div><span>Tanggal</span><strong><?= e(date('d M Y, H:i', strtotime((string) $order['tanggal_pesan']))) ?></strong></div>
            <div><span>Pelanggan</span><strong><?= e($order['nama_pelanggan']) ?></strong></div>
            <div><span>No. HP</span><strong><?= e($order['no_hp']) ?></strong></div>
            <div><span>Status Pesanan</span><span class="badge <?= e(status_badge_class((string) $order['status_pesanan'])) ?>"><?= e($order['status_pesanan']) ?></span></div>
            <div><span>Pembayaran</span><strong><?= e($metode) ?></strong></div>
            <div><span>Status Bayar</span><span class="badge <?= e(payment_badge_class($statusBayar)) ?>"><?= e($statusBayar) ?></span></div>
            <?php if ($catatanBayar !== ''): ?>
                <div><span>Info Bayar</span><small><?= e($catatanBayar) ?></small></div>
            <?php endif; ?>
        </div>

        <div class="estruk-divider"></div>

        <div class="estruk-items">
            <?php foreach ($order['items'] as $item): ?>
                <div class="estruk-item-row">
                    <div>
                        <strong><?= e($item['nama_produk']) ?></strong>
                        <small><?= (int) $item['jumlah'] ?> &times; <?= e(format_rupiah($item['harga_satuan'])) ?></small>
                    </div>
                    <strong><?= e(format_rupiah($item['subtotal'])) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="estruk-divider"></div>

        <div class="estruk-totals">
            <div><span>Subtotal</span><span><?= e(format_rupiah($subtotalProduk)) ?></span></div>
            <?php if ($diskon > 0): ?>
                <div style="color:var(--success);">
                    <span>Voucher <?= $kodeVoucher !== '' ? '(' . e($kodeVoucher) . ')' : '' ?></span>
                    <span>- <?= e(format_rupiah($diskon)) ?></span>
                </div>
            <?php endif; ?>
            <div class="estruk-grand">
                <span>TOTAL BAYAR</span>
                <span><?= e(format_rupiah($order['total_harga'])) ?></span>
            </div>
        </div>

        <div class="estruk-divider"></div>

        <div class="estruk-foot">
            <p>&#10024; Terima kasih telah ngopi di <strong>Shiro Coffee</strong>!</p>
            <small>Simpan E-Struk ini sebagai bukti pemesanan yang sah.</small>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
