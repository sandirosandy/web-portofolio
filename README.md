# Personal Portfolio Website (PHP Native + SQLite)

Sebuah website personal portfolio profesional, modern, minimalis, dan responsif yang dibangun menggunakan **PHP Native 8+** dan **SQLite 3 (PDO)** tanpa framework eksternal seperti Laravel. Dilengkapi dengan antarmuka publik yang elegan dan Panel Administrasi (CMS) lengkap untuk mengelola karya, kategori, keahlian, riwayat karir/pendidikan, berkas CV, profil, dan pesan masuk.

---

## 🌟 Fitur Utama

### Frontend Showcase
* **Desain Minimalis & Elegan**: Mengutamakan tipografi kuat, palet warna *off-white, dark charcoal, and subtle navy*, serta whitespace yang optimal.
* **Sticky Smart Navbar**: Navbar transparan di posisi atas dan otomatis beralih dengan efek glassmorphism saat scroll, lengkap dengan mobile drawer menu dan tombol **Download CV**.
* **Hero Section Dinamis**: Menampilkan nama, headline spesialisasi, deskripsi singkat, status ketersediaan, serta avatar profil langsung dari database.
* **About Me**: Informasi profil komprehensif, fakta singkat, dan tautan kontak.
* **Portfolio & Studi Kasus**:
  * Filter kategori dinamis (berasal dari tabel SQLite).
  * Kartu karya responsif (3 kolom desktop, 2 tablet, 1 mobile) dengan hover animasi halus.
  * Halaman detail studi kasus SEO-friendly (`portfolio-detail.php?slug=...`) dengan narasi masalah, solusi, fitur, badge teknologi, hasil/dampak, serta tautan Live Demo & GitHub.
  * **Interactive Lightbox Gallery** untuk melihat tangkapan layar proyek resolusi penuh dengan navigasi keyboard.
* **Skills & Kemampuan**: Dikelompokkan rapi ke dalam kategori dengan badge tingkat kemahiran.
* **Timeline Pengalaman & Edukasi**: Menampilkan riwayat karir, pendidikan formal, dan keorganisasian.
* **Formulir Kontak**: Dilindungi CSRF, validasi ganda client-side & server-side, dan langsung tersimpan ke SQLite.
* **Footer & Media Sosial**: Tautan profil sosial dinamis dan hak cipta terpusat.

### Admin Panel (CMS)
* **Autentikasi Aman**: Login berbasis PHP Session, `password_hash()` bcrypt, proteksi session fixation (`session_regenerate_id`), dan CSRF protection.
* **Dashboard Metrik**: Ringkasan jumlah portfolio, kategori, skills, serta counter pesan belum dibaca.
* **CRUD Portfolio**: Buat, lihat, edit, dan hapus proyek lengkap dengan pengunggah cover thumbnail, multi-image gallery, serta generator slug otomatis.
* **CRUD Kategori**: Manajemen kategori dengan pengamanan dependensi relasional (mencegah penghapusan kategori yang masih digunakan).
* **CRUD Skills & Experience**: Pengelolaan keahlian dan riwayat timeline.
* **Manajemen Pesan**: Baca pesan kontak, tandai status terbaca/belum, dan hapus pesan.
* **Pengaturan Profil & CV**: Edit bio, perbarui avatar profil, dan unggah berkas CV format PDF.
* **Pengaturan Keamanan**: Ganti username, email, dan perbarui kata sandi dengan verifikasi kata sandi lama.

---

## 🛠️ Persyaratan Sistem (Requirements)

1. **PHP 8.0+** (atau PHP 7.4+)
2. **Ekstensi PHP**:
   * `pdo_sqlite`
   * `sqlite3`
   * `fileinfo`
   * `mbstring`

> **Catatan Penting**: Website ini **100% menggunakan SQLite**. Anda **TIDAK memerlukan** MySQL server, MariaDB, XAMPP MySQL, ataupun phpMyAdmin.

---

## 🚀 Cara Menjalankan Website (Quickstart)

### 1. Inisialisasi Database
Jalankan perintah berikut di terminal/command prompt pada direktori proyek untuk membuat tabel dan mengisi data awal (*seed data*):

```bash
php database/init.php
```

### 2. Jalankan PHP Built-in Server
Jalankan server lokal bawaan PHP:

```bash
php -S localhost:8000
```

*(Jika ekstensi SQLite belum aktif di php.ini global Anda, Anda dapat menjalankannya dengan flag direktif:)*
```bash
php -d extension=pdo_sqlite -d extension=sqlite3 -S localhost:8000
```

### 3. Buka Website di Browser
* **Frontend Website**: [http://localhost:8000](http://localhost:8000)
* **Admin Panel Login**: [http://localhost:8000/admin/login.php](http://localhost:8000/admin/login.php)

---

## 🔐 Kredensial Administrator Default

| Keterangan | Nilai |
| :--- | :--- |
| **URL Login** | `/admin/login.php` |
| **Username** | `admin` |
| **Password** | `admin123` |

> ⚠️ *Disarankan untuk segera mengganti kata sandi setelah login pertama melalui menu **Settings** di Admin Panel.*

---

## 📁 Struktur Direktori (Folder Structure)

```
d:/Sans/
│
├── index.php                 # Halaman utama publik (Hero, About, Portfolio, Skills, Timeline, Contact)
├── portfolio.php             # Arsip lengkap seluruh project dengan filter kategori
├── portfolio-detail.php      # Halaman studi kasus detail project & lightbox galeri
├── contact.php               # Endpoint pemroses pengiriman form kontak
├── download-cv.php           # Endpoint pengunduh berkas CV resmi
├── 404.php                   # Halaman custom error 404
│
├── config/
│   ├── config.php            # Konfigurasi aplikasi, path, dan autoloader
│   └── database.php          # Koneksi singleton PDO SQLite & foreign key pragma
│
├── database/
│   ├── portfolio.sqlite      # Berkas database SQLite
│   ├── schema.sql            # Schema DDL tabel dan indeks SQLite
│   └── init.php              # Skrip inisialisasi dan seed data otomatis
│
├── includes/
│   ├── header.php            # Head HTML, SEO OpenGraph, typography
│   ├── navbar.php            # Sticky header navigation & mobile drawer
│   ├── footer.php            # Footer situs & link sosial media
│   ├── functions.php         # Helper fungsi (sanitasi, upload handler, format tanggal, flash alert)
│   ├── auth.php              # Helper otentikasi admin & proteksi session
│   └── csrf.php              # Utilitas token dan verifikasi CSRF
│
├── assets/
│   ├── css/
│   │   ├── style.css         # Desain sistem frontend modern & minimalis
│   │   └── admin.css         # Desain sistem dashboard administrator
│   ├── js/
│   │   ├── script.js         # Interaktivitas frontend (filter, lightbox, scroll spy)
│   │   └── admin.js          # Skrip admin (auto-slug, preview upload, konfirmasi delete)
│   └── uploads/
│       ├── portfolio/        # Gambar thumbnail & galeri project
│       ├── profile/          # Foto profil / avatar
│       └── cv/               # Berkas CV format PDF
│
├── admin/
│   ├── login.php             # Halaman login administrator
│   ├── logout.php            # Proses keluar admin
│   ├── index.php             # Dashboard ringkasan & metrik
│   ├── portfolio.php         # Tabel daftar portfolio
│   ├── portfolio-add.php     # Formulir tambah project baru
│   ├── portfolio-edit.php    # Formulir edit project & kelola galeri
│   ├── portfolio-delete.php  # Pemroses hapus project & pembersihan file
│   ├── categories.php        # CRUD kategori dengan proteksi relasi
│   ├── skills.php            # CRUD keahlian teknis
│   ├── experience.php        # CRUD riwayat karir & pendidikan
│   ├── messages.php          # Pengelola pesan masuk
│   ├── profile.php           # Pengaturan profil, avatar, & CV
│   ├── social-media.php      # CRUD tautan media sosial
│   ├── settings.php          # Pengaturan akun admin & metadata website
│   └── includes/
│       ├── header.php        # Header & topbar panel admin
│       ├── sidebar.php       # Navigasi sidebar admin
│       └── footer.php        # Footer admin
│
└── README.md                 # Dokumentasi proyek lengkap
```

---

## 🔒 Fitur Keamanan (Security Implementations)

1. **Prepared Statements**: Seluruh kueri SQL dieksekusi via PDO prepared statements guna mencegah *SQL Injection*.
2. **CSRF Protection**: Token unik non-predictable digenerate per session dan diverifikasi pada seluruh formulir POST.
3. **Password Hashing**: Menggunakan algoritma `PASSWORD_DEFAULT` (bcrypt) tanpa menyimpan password plaintext.
4. **Output Escaping**: Seluruh output dinamis dibersihkan dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` guna mencegah *Cross-Site Scripting (XSS)*.
5. **Secure Upload Handling**:
   * Pemeriksaan ekstensi whitelist ketat (`jpg`, `jpeg`, `png`, `webp`, `pdf`, `svg`).
   * Verifikasi MIME-type menggunakan `finfo`.
   * Penamaan file unik acak `bin2hex(random_bytes(16))` untuk mencegah file collision dan eksekusi skrip berbahaya.
6. **Session Regeneration**: Panggilan `session_regenerate_id(true)` saat login untuk mengeliminasi resiko *Session Fixation*.
7. **Foreign Key Integrity**: Constraint foreign key SQLite diaktifkan untuk menjaga konsistensi relasi data.

---

## 📱 Uji Responsivitas & Aksesibilitas
Website dioptimasi untuk tampilan sempurna di berbagai resolusi layar:
* Desktop Ultra-wide (1920px+) & Laptop (1366px, 1024px)
* Tablet (768px - 820px)
* Smartphone (430px, 390px, 375px) tanpa *horizontal scrollbar overflow*.
