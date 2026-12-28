# 💈 O'Barber Studio — Website Barbershop & Online Booking

Website O'Barber Studio merupakan platform digital untuk bisnis barbershop yang menyediakan informasi layanan, profil barber, galeri, serta sistem pemesanan jadwal potong rambut secara online.

Website ini dilengkapi dengan sistem autentikasi pengguna, dashboard pelanggan, dashboard administrator, manajemen jadwal barber, dan sistem pembayaran untuk mempermudah proses reservasi dan pengelolaan operasional barbershop.

## ✨ Fitur Utama

### 1. Halaman Website
- **Beranda:** Menampilkan informasi utama, layanan unggulan, barber, dan testimoni.
- **Tentang Kami:** Informasi profil, sejarah, visi, dan misi barbershop.
- **Layanan:** Menampilkan daftar layanan, deskripsi, harga, dan durasi.
- **Barber:** Menampilkan profil, keahlian, dan jadwal barber.
- **Galeri:** Menampilkan foto tempat dan hasil potongan rambut.
- **Kontak:** Menampilkan alamat, WhatsApp, Instagram, jam operasional, dan Google Maps.

### 2. Sistem Akun Pengguna

**Pelanggan:**
- Registrasi akun.
- Login dan logout.
- Mengelola profil.
- Melakukan booking.
- Memilih layanan dan barber.
- Memilih tanggal serta jam tersedia.
- Melihat status booking.
- Melihat riwayat pemesanan.
- Melakukan pembatalan booking sebelum jadwal.
- Mengunggah bukti pembayaran.

**Administrator:**
- Login ke dashboard admin.
- Mengelola data pelanggan.
- Mengelola data barber.
- Mengelola layanan dan harga.
- Mengatur jadwal barber.
- Mengelola pemesanan.
- Mengonfirmasi atau menolak booking.
- Memverifikasi pembayaran.
- Melihat laporan transaksi.

### 3. Sistem Booking Online

Sistem booking memungkinkan pelanggan melakukan reservasi secara online melalui beberapa tahapan:

1. Pelanggan melakukan login.
2. Memilih layanan yang diinginkan.
3. Memilih barber.
4. Memilih tanggal dan jam yang tersedia.
5. Memilih metode pembayaran.
6. Mengirim permintaan booking.
7. Admin memeriksa dan mengonfirmasi pemesanan.
8. Pelanggan dapat melihat status booking melalui dashboard.

Sistem juga dilengkapi dengan pengecekan ketersediaan jadwal untuk mencegah pemesanan pada slot barber yang bertabrakan.

### 4. Sistem Pembayaran

Website menyediakan beberapa metode pembayaran:

- Pembayaran tunai di tempat.
- Transfer bank.
- QRIS.

Untuk pembayaran online, pelanggan dapat mengunggah bukti pembayaran yang kemudian diperiksa dan diverifikasi oleh administrator.

Status pembayaran meliputi:
- Belum Dibayar.
- Menunggu Verifikasi.
- Lunas.
- Ditolak.
- Dikembalikan.

Pembayaran transfer dan QRIS menggunakan mekanisme verifikasi manual oleh admin, bukan pemrosesan otomatis melalui payment gateway.

### 5. Dashboard Administrator

Dashboard administrator digunakan untuk mengelola seluruh aktivitas website.

Fitur dashboard:
- Statistik pelanggan dan booking.
- Data booking terbaru.
- Manajemen pelanggan.
- Manajemen barber.
- Manajemen jadwal.
- Manajemen layanan dan harga.
- Verifikasi pembayaran.
- Laporan transaksi.
- Pengaturan informasi website.
- Pengelolaan galeri dan testimoni.

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP Native | Backend website |
| MySQL | Database |
| HTML5 | Struktur halaman |
| CSS3 | Styling website |
| JavaScript | Interaksi website |
| Bootstrap 5 | Framework CSS responsif |
| Bootstrap Icons | Ikon antarmuka |
| PDO | Koneksi dan pengelolaan database |
| XAMPP | Server lokal |

## 📂 Struktur Folder

```text
web_o.barbershop/
│
├── admin/
│   ├── index.php
│   ├── bookings.php
│   ├── barbers.php
│   ├── customers.php
│   ├── payments.php
│   ├── reports.php
│   ├── schedules.php
│   ├── services.php
│   └── settings.php
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│       └── uploads/
│
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── booking_helper.php
│   └── upload.php
│
├── database/
│   └── database.sql
│
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   ├── sidebar_admin.php
│   └── sidebar_user.php
│
├── user/
│   ├── dashboard.php
│   ├── booking.php
│   ├── bookings.php
│   ├── payment.php
│   ├── profile.php
│   └── ajax_slots.php
│
├── index.php
├── about.php
├── services.php
├── barbers.php
├── gallery.php
├── contact.php
└── README.md
```

## ⚙️ Persyaratan Sistem

Sebelum menjalankan website, pastikan perangkat sudah memiliki:

- Windows.
- XAMPP.
- PHP versi 8.0 atau lebih baru.
- MySQL atau MariaDB.
- Browser modern seperti Google Chrome atau Microsoft Edge.
- Code Editor seperti Visual Studio Code.

## 🚀 Cara Instalasi

### 1. Persiapkan Project

Salin atau ekstrak folder project ke dalam direktori:

```text
C:\xampp\htdocs\
```

### 2. Jalankan XAMPP

Buka XAMPP Control Panel, kemudian aktifkan:

- Apache
- MySQL

### 3. Buat Database

1. Buka browser.
2. Akses `http://localhost/phpmyadmin`.
3. Buat database bernama `barbershop_db`.
4. Pilih database tersebut.
5. Klik menu Import.
6. Pilih file `database/database.sql`.
7. Klik Import atau Go.

### 4. Konfigurasi Database

Buka file:

```text
config/database.php
```

Sesuaikan konfigurasi database jika diperlukan.

Konfigurasi default XAMPP:

```php
Host     : localhost
Database : barbershop_db
Username : root
Password : 
```

### 5. Jalankan Website

Buka browser dan akses:

```text
http://localhost/web_o.barbershop/
```

Website siap dijalankan melalui server lokal.

## 🔐 Akun Login Demo

Gunakan akun berikut untuk mencoba website setelah database berhasil diimpor.

| Role | Email | Password |
|---|---|---|
| Admin | admin@obarber.id | admin123 |
| Pelanggan | budi@example.com | pelanggan123 |

**Catatan:** Akun tersebut merupakan akun demo. Ganti password bawaan sebelum website digunakan secara publik.

## 🔒 Keamanan Website

Beberapa mekanisme keamanan yang diterapkan:

- Password menggunakan `password_hash()`.
- Verifikasi password menggunakan `password_verify()`.
- Database menggunakan PDO prepared statements.
- Validasi hak akses berdasarkan role.
- Proteksi CSRF token.
- Validasi file upload.
- Pengelolaan session pengguna.
- Pencegahan bentrok jadwal booking menggunakan transaksi database.

## 📱 Responsivitas

Website dirancang menggunakan pendekatan responsive design agar dapat digunakan melalui berbagai perangkat:

- Smartphone Android.
- iPhone.
- Tablet.
- Laptop.
- Desktop.

Tampilan dibuat dengan konsep premium modern menggunakan kombinasi warna hitam, charcoal, dan aksen gold.

## 🎯 Tujuan Pengembangan

Website O'Barber Studio dikembangkan untuk:

1. Mempermudah pelanggan melakukan reservasi secara online.
2. Mempermudah pengelolaan jadwal barber.
3. Mempermudah administrator mengelola pemesanan.
4. Menyediakan informasi layanan dan harga secara digital.
5. Membantu proses administrasi dan pencatatan transaksi barbershop.

## 👨‍💻 Developer

**Developed by: Ahmad Fadhil Anwar**

Project: Website Barbershop & Online Booking System

Technology: PHP Native, MySQL, Bootstrap 5, JavaScript

---

© 2026 O'Barber Studio. All Rights Reserved.