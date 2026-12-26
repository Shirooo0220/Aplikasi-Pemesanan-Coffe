# E-Order Coffee

Aplikasi Pemesanan Produk Kopi Berbasis Web untuk UMKM Coffee Shop, dibangun sesuai **PRD E-Order Coffee Versi 1.1** menggunakan HTML5, CSS3, JavaScript (Vanilla/DOM), PHP Native (PDO), dan MySQL.

## Cara Menjalankan di XAMPP

1. Pastikan folder project berada di `C:\xampp\htdocs\Aplikasi Pemesanan Coffe`.
2. Jalankan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat atau langsung impor file `database.sql` yang akan membuat database `db_eorder_coffee`, 4 tabel (`users`, `produk`, `pesanan`, `detail_pesanan`), akun demo, dan menu kopi awal.
4. Akses aplikasi di browser:
   `http://localhost/Aplikasi%20Pemesanan%20Coffe/`

## Akun Bawaan (Seed `database.sql`)

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| Kasir | `kasir` | `kasir123` |
| Pelanggan | `pelanggan` | `pelanggan123` |

## Struktur Hak Akses

- **Admin**: Dashboard statistik, CRUD Data Produk, seluruh Riwayat & Detail Pesanan, ubah status (`Pending`, `Diproses`, `Selesai`), hapus pesanan (mengembalikan stok otomatis), kelola akun Admin & Kasir, Profil Akun.
- **Kasir**: Dashboard pesanan hari ini, Katalog Produk, Pemesanan Produk & Keranjang Pemesanan (input nama & no. HP pelanggan, kalkulasi otomatis), seluruh Riwayat & Detail Pesanan, ubah status, hapus pesanan (mengembalikan stok otomatis), Profil Akun.
- **Pelanggan**: Registrasi mandiri & Login, Beranda Pelanggan, Katalog Kopi, Keranjang Pemesanan (kalkulasi otomatis), Checkout, Riwayat & Detail Pesanan milik sendiri, Profil Akun.
