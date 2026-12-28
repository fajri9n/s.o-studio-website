# S.O Barbershop & Tattoo — Website Barbershop & Tattoo Studio + Sistem Booking Online

Website elegan bertema **Obsidian & Liquid Chrome** berbasis **PHP Native**, **MySQL (PDO)**, **Bootstrap 5**, dan **JavaScript** untuk layanan **Barbershop & Tattoo Studio**, lengkap dengan sistem reservasi anti double-booking, pembayaran manual (Tunai, Transfer Bank, QRIS + unggah bukti), dashboard pelanggan, dan dashboard admin.

---

## Fitur Utama

### Halaman Publik
- **Beranda (`index.php`)**: Hero section, dual-craft showcase (Barbershop & Tattoo), informasi studio, layanan unggulan, tim Barber & Tattoo Artist, dan testimoni pelanggan.
- **Tentang Kami (`about.php`)**: Profil studio, filosofi & sejarah, visi, serta standar sterilitas.
- **Layanan (`services.php`)**: Daftar layanan Barbershop & Tattoo lengkap dengan filter kategori, deskripsi, harga, dan durasi.
- **Barber & Artist (`barbers.php`)**: Profil Barber & Tattoo Artist, keahlian, pengalaman, dan jadwal kerja mingguan.
- **Galeri (`gallery.php`)**: Filter foto suasana studio, hasil haircut, dan karya tattoo.
- **Kontak (`contact.php`)**: Alamat, WhatsApp, Instagram, jam operasional, dan Google Maps.

### Sistem Akun & Keamanan
- Registrasi Pelanggan (`auth/register.php`) dan **Lupa Password** (`auth/forgot_password.php`).
- Login multi-role (`auth/login.php`) untuk **Super Admin**, **Admin**, dan **Pelanggan**.
- Password dienkripsi dengan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Proteksi CSRF token di semua form mutasi data, PDO prepared statements, validasi upload gambar (`finfo` + `getimagesize`), serta pemisahan hak akses role (`customer` vs `admin` vs `super_admin`).

### Sistem Booking & Pembayaran
- Pelanggan memilih **Layanan → Barber / Tattoo Artist → Tanggal → Jam Tersedia (real-time via AJAX)** → **Metode Pembayaran**.
- Mencegah bentrok jadwal/double booking menggunakan **database transaction + `SELECT ... FOR UPDATE`**.
- Booking baru berstatus **Menunggu** dan dapat dibatalkan sebelum waktu jadwal (slot otomatis tersedia kembali).
- Mendukung 3 metode pembayaran: **Tunai**, **Transfer Bank**, dan **QRIS** (gambar QRIS studio + unggah bukti pembayaran).

### Dashboard Admin 2 Role (`admin/`)
- **Super Admin**: Akses penuh ke seluruh modul — Dashboard, Data Booking (Terima/Tolak/Selesai/Batalkan), Data Pelanggan, Barber & Artist, Jadwal Tim, Layanan & Harga, Galeri Foto, Verifikasi Pembayaran, Laporan Transaksi (CSV/Cetak), Kelola Akun Admin (`admin/admins.php`), dan Pengaturan Website (`admin/settings.php`).
- **Admin**: Akses terbatas khusus operasional — hanya dapat **mengubah harga**, **menambah/mengubah layanan** (`admin/services.php`), **membatalkan booking** (`admin/bookings.php`), dan **menambahkan foto di galeri** (`admin/gallery.php`).

---

## Persyaratan Sistem
- **XAMPP untuk Windows** (dengan **PHP 8.0+** dan **MySQL / MariaDB**).
- Browser modern (Chrome, Edge, Firefox, atau browser Android/iOS).

---

## Cara Instalasi & Menjalankan di XAMPP (Windows)

1. **Letakkan Folder Project**
   Pastikan folder project berada di dalam direktori `htdocs` XAMPP, misalnya:
   ```
   C:\xampp\htdocs\web_o.barbershop\
   ```

2. **Jalankan Apache & MySQL**
   - Buka **XAMPP Control Panel**.
   - Klik **Start** pada **Apache** dan **MySQL**.

3. **Import Database (`barbershop_db`)**
   - Buka browser dan kunjungi `http://localhost/phpmyadmin`.
   - Klik tab **Import** (atau buat database baru bernama `barbershop_db` terlebih dahulu lalu pilih database tersebut).
   - Klik **Choose File** dan pilih file:
     ```
     C:\xampp\htdocs\web_o.barbershop\database\database.sql
     ```
   - Klik **Import / Go** di bagian bawah halaman.

4. **Konfigurasi Database Lokal (Jika Diperlukan)**
   Pengaturan default XAMPP sudah disiapkan:
   - Host: `localhost`
   - Database: `barbershop_db`
   - User: `root`
   - Password: *(kosong)*

   Jika konfigurasi MySQL berbeda, buat file `config/database.local.php` (file ini tidak akan ikut Git) dan isi:
   ```php
   <?php
   return [
       'host' => 'localhost',
       'name' => 'barbershop_db',
       'user' => 'root',
       'pass' => '',
   ];
   ```

5. **Jalankan Website**
   Buka browser dan akses:
   ```
   http://localhost/web_o.barbershop/
   ```

## Konfigurasi Database Hosting

1. Buat database MySQL dan user database melalui panel hosting, lalu berikan user tersebut akses ke database.
2. Import `database/database.sql` ke database hosting.
3. Di server, buat `config/database.local.php` dengan kredensial dari panel hosting:
   ```php
   <?php
   return [
       'host' => 'localhost', // Gunakan alamat database dari panel hosting jika berbeda.
       'name' => 'NAMA_DATABASE_HOSTING',
       'user' => 'USER_DATABASE_HOSTING',
       'pass' => 'PASSWORD_DATABASE_HOSTING',
   ];
   ```
4. Pastikan `config/database.local.php` berada di server dan tidak dimasukkan ke repository. Jika hosting menyediakan environment variables, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `DB_CHARSET` juga dapat digunakan; nilainya akan diprioritaskan daripada file lokal.

---

## Akun Bawaan (Seed Data)

Setelah meng-import `database/database.sql`, Anda dapat langsung mencoba login dengan akun berikut:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin** | `superadmin@sobarber.id` | `superadmin123` |
| **Admin** | `admin@sobarber.id` | `admin123` |
| **Pelanggan** | `budi@example.com` | `pelanggan123` |

> **Saran Keamanan:** Segera ubah password akun bawaan setelah login pertama kali.

---

## Struktur Folder

```text
web_o.barbershop/
├── admin/                  # Halaman dashboard & CRUD admin
├── assets/
│   ├── css/                # Stylesheet kustom (style.css)
│   ├── images/             # Foto studio, barber, haircut, QRIS & folder uploads/
│   └── js/                 # Script frontend (main.js)
├── auth/                   # Login, register, logout
├── config/                 # Koneksi PDO, helper aplikasi, booking engine, upload
├── database/               # File database.sql siap import
├── includes/               # Komponen reusable (header, navbar, footer, sidebar)
├── user/                   # Dashboard pelanggan, booking, pembayaran, profil
├── index.php               # Halaman Beranda
├── about.php               # Halaman Tentang Kami
├── services.php            # Halaman Layanan
├── barbers.php             # Halaman Barber
├── gallery.php             # Halaman Galeri
└── contact.php             # Halaman Kontak
```
