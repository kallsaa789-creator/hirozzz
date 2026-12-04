# Jejak Hiroz

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4) ![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-00758f) ![License](https://img.shields.io/badge/license-MIT-blue)

Aplikasi web **PHP native + MySQL** untuk mendokumentasikan kegiatan dalam bentuk **foto dan keterangan**.
Tampilan bertema biru tua dan putih, dengan halaman masuk beranimasi dan dua peran: **Admin** dan **User**.

## Fitur

| Peran | Yang bisa dilakukan |
|-------|---------------------|
| **Admin** | Dashboard beranimasi (grafik, hitung naik, salju es), tambah/ubah/hapus kegiatan (dengan unggah foto), kelola pengguna, **Pengaturan Tampilan** (ubah semua teks halaman login dan nama aplikasi dengan pratinjau langsung), melihat galeri, ubah profil |
| **User**  | Melihat galeri kegiatan, mencari dan memfilter berdasarkan kategori, membuka detail kegiatan, memperbesar foto, ubah profil dan password |

Semua peran juga bisa membuka halaman **Video & Postingan** (YouTube dan TikTok diputar langsung di dalam aplikasi), sedangkan admin menambah, mengubah, dan menghapus postingannya lewat **Kelola Postingan**.

Semua peran bisa **memasang foto profil** lewat menu **Profil Saya** (klik foto bulat, pilih gambar, lalu simpan). Foto otomatis dipotong persegi.

Logo **Hiroz** dipakai di sidebar, halaman login, dashboard, dan sebagai ikon tab browser (`assets/img/logo.png` dan `favicon.png`). Untuk mengganti logo, timpa file-file tersebut dengan nama yang sama.

Tambahan: daftar akun mandiri (otomatis berperan User), validasi form, proteksi CSRF, password ter-hash (bcrypt), query terparameter (PDO), validasi tipe dan ukuran foto, pagination, serta tampilan responsif untuk HP.

## Kebutuhan

- Laragon (Full atau Lite) dengan **PHP 8.0 atau lebih baru** dan **MySQL/MariaDB**
- Ekstensi PHP `pdo_mysql`, `mbstring`, `fileinfo` (sudah aktif secara bawaan di Laragon)
- Koneksi internet hanya diperlukan untuk memuat font Google. Tanpa internet, aplikasi tetap berjalan dengan font sistem.

## Panduan instalasi (Laragon)

### 1. Jalankan Laragon
Buka Laragon, lalu klik **Start All** sampai Apache (atau Nginx) dan MySQL berstatus berjalan.

### 2. Salin folder proyek
Ekstrak ZIP, lalu letakkan folder **`kegiatan-app`** di:

```
C:\laragon\www\kegiatan-app
```

### 3. Impor database
Pilih salah satu cara berikut.

**Cara A: HeidiSQL (bawaan Laragon)**
1. Klik kanan Laragon → **Database** → **HeidiSQL**, lalu **Open** pada sesi Laragon.
2. Menu **File → Run SQL file...**
3. Pilih `C:\laragon\www\kegiatan-app\database\kegiatan_db.sql`, lalu jalankan.

**Cara B: Terminal Laragon**
1. Klik tombol **Terminal** di Laragon.
2. Jalankan:
   ```
   cd C:\laragon\www\kegiatan-app
   mysql -u root < database\kegiatan_db.sql
   ```

**Cara C: phpMyAdmin** (jika terpasang)
Buka `http://localhost/phpmyadmin`, masuk sebagai `root` (password kosong), pilih tab **Import**, lalu unggah `kegiatan_db.sql`.

Hasilnya adalah database **`db_kegiatan`** berisi tabel `users`, `kegiatan`, `postingan`, dan `pengaturan` beserta 6 data contoh.

### 4. Cek konfigurasi (biasanya tidak perlu diubah)
Buka `config/config.php`. Pengaturan bawaan sudah cocok untuk Laragon:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'db_kegiatan');
define('DB_USER', 'root');
define('DB_PASS', '');   // kosong di Laragon
```

Jika Anda memberi password pada MySQL, isi `DB_PASS` sesuai password tersebut.

### 5. Buka aplikasi
Salah satu alamat berikut:

- `http://localhost/kegiatan-app/`
- `http://kegiatan-app.test/` (virtual host otomatis Laragon. Jika belum bisa dibuka, klik kanan Laragon → **Apache → Reload**, atau **Stop All** lalu **Start All**.)

## Akun demo

| Peran | Username | Password |
|-------|----------|----------|
| Admin | `admin` | `admin123` |
| User  | `user`  | `user123`  |

> Segera ganti password kedua akun setelah instalasi lewat menu **Profil Saya**. Tombol "Coba akun demo" di halaman login hanya mengisi akun **User**. Akun admin tidak ditampilkan di halaman login. Tombol itu bisa dihapus seluruhnya dengan menghapus blok `<div class="demo">` pada `login.php`.

## Jalankan dengan Docker (tanpa Laragon)
Butuh [Docker](https://www.docker.com/) saja. Di folder proyek:

```bash
docker compose up --build
```

Buka `http://localhost:8080`. Database dibuat dan diisi otomatis dari `database/kegiatan_db.sql`. Ubah password di `docker-compose.yml` sebelum dipakai di server sungguhan. Untuk berhenti: `docker compose down` (tambahkan `-v` untuk menghapus data).

## Hosting online
> **GitHub Pages tidak bisa menjalankan PHP dan MySQL.** GitHub dipakai untuk menyimpan dan membagikan kode. Agar situs bisa dibuka orang lain, pasang di salah satu tempat ini:

**Hosting PHP biasa (cPanel / hosting Indonesia)**
1. Unggah isi repositori ke folder `public_html` (atau subfolder).
2. Buat database MySQL beserta user-nya di panel hosting, lalu impor `database/kegiatan_db.sql` lewat phpMyAdmin.
3. Salin `config/config.local.example.php` menjadi `config/config.local.php`, lalu isi data database dari hosting. File ini tidak ikut ke GitHub.
4. Buka situs Anda, masuk sebagai `admin`, lalu **ganti password**.

**Platform Docker (Render, Railway, VPS, dll.)**
Gunakan `Dockerfile` di repositori ini, sediakan database MySQL, lalu isi variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. Impor `database/kegiatan_db.sql` sekali ke database tersebut.

## Mengunggah proyek ke GitHub
**Lewat browser**
1. Buat akun di github.com, klik **New repository**, beri nama (mis. `jejak-hiroz`), lalu **Create repository**.
2. Ekstrak ZIP proyek ini di komputer.
3. Di halaman repositori klik **uploading an existing file**, seret **seluruh isi folder** hasil ekstrak (termasuk folder `.github`, jika file tersembunyi ikut terlihat), lalu **Commit changes**.

**Lewat Git (disarankan, karena file tersembunyi ikut terbawa)**
```bash
cd jejak-hiroz
git init
git add .
git commit -m "Versi pertama Jejak Hiroz"
git branch -M main
git remote add origin https://github.com/USERNAME/jejak-hiroz.git
git push -u origin main
```

Catatan sebelum mengunggah:
- Jangan unggah file `config/config.local.php` berisi password. `.gitignore` sudah mengecualikannya.
- Foto, musik, dan foto profil yang diunggah pengguna tidak ikut ke GitHub (hanya 6 foto contoh).
- Jangan menaruh lagu berhak cipta di repositori publik.
- Repositori publik akan menampilkan akun demo di README. Ganti password setelah dipasang di server.

## Struktur folder

```
kegiatan-app/
├── index.php              Pintu masuk (alihkan sesuai peran)
├── login.php  register.php  logout.php
├── detail.php             Detail kegiatan (admin & user)
├── profile.php            Ubah nama dan password
├── admin/                 Halaman khusus admin
│   ├── index.php          Dashboard
│   ├── kegiatan.php       Daftar kegiatan (cari, filter, pagination)
│   ├── kegiatan_form.php  Tambah / ubah kegiatan + unggah foto
│   ├── kegiatan_hapus.php
│   ├── users.php  user_form.php  user_hapus.php
│   ├── pengaturan.php     Teks & foto login, musik latar
│   ├── postingan.php  postingan_form.php  postingan_hapus.php
├── user/index.php         Galeri kegiatan
├── user/video.php         Video & postingan YouTube/TikTok
├── Dockerfile  docker-compose.yml  docker/   Menjalankan lewat Docker
├── .github/workflows/     Pengecekan sintaks otomatis di GitHub
├── .gitignore  LICENSE
├── config/config.php      Pengaturan database dan aplikasi
├── config/config.local.example.php  Contoh konfigurasi hosting
├── includes/              Fungsi bantu, layout header/footer
├── assets/                CSS, JavaScript (termasuk animasi login), gambar
├── uploads/kegiatan/      Foto kegiatan (6 foto contoh sudah tersedia)
├── uploads/profil/        Foto profil pengguna (dibuat otomatis)
├── uploads/login/         Foto halaman login yang diunggah admin
├── uploads/musik/         File musik yang diunggah admin
├── assets/music/          Tempat menaruh file MP3 secara manual
└── database/kegiatan_db.sql
```

## Mengubah teks halaman login
Masuk sebagai admin, buka **Pengaturan Tampilan**. Anda bisa mengubah nama aplikasi, judul besar, kalimat pendukung, keterangan empat foto melayang, serta judul formulir masuk dan daftar. Pratinjau di sebelah kanan ikut berubah saat Anda mengetik. Tombol **Kembalikan teks bawaan** mengembalikan semuanya.

## Postingan YouTube dan TikTok
Admin: menu **Kelola Postingan** → **Tambah postingan** → tempel link, isi judul, simpan. Platform dikenali otomatis.

| Jenis link | Hasil |
|------------|-------|
| YouTube (`youtube.com/watch?v=`, `youtu.be/`, `/shorts/`) | Tampil dengan thumbnail dan diputar di jendela pemutar |
| TikTok lengkap (`tiktok.com/@akun/video/1234…`) | Diputar di jendela pemutar |
| TikTok pendek (`vm.tiktok.com/…`, `tiktok.com/t/…`) | Tampil sebagai kartu dengan tombol buka link (tidak bisa disematkan) |

Video yang dilarang disematkan oleh pemiliknya tetap bisa dibuka lewat tombol **Buka di aplikasi asli**. Thumbnail YouTube dan pemutarnya memerlukan koneksi internet.

## Foto di halaman login
**Pengaturan Tampilan → Foto di halaman masuk**: klik salah satu dari empat foto, pilih gambar (dipotong persegi otomatis), lalu simpan. Centang **Pakai gambar bawaan** untuk mengembalikannya.

## Musik latar (About You)
Pemutar mengambang di pojok kanan bawah halaman login dan semua halaman dashboard. Aplikasi ini **tidak menyertakan file lagunya** karena berhak cipta, jadi Anda perlu menyediakan sendiri. Pilih salah satu cara:

1. **Unggah MP3**: **Pengaturan Tampilan → Musik latar → Unggah file musik** (maks. 20 MB).
2. **Link YouTube**: tempel link lagu di kolom yang tersedia.
3. **Taruh manual**: salin file `.mp3` ke folder `assets/music/`.

Catatan: browser umumnya memblokir suara otomatis sampai ada interaksi. Jika begitu, pemutar berdenyut dan lagu mulai pada klik atau ketukan pertama. Posisi lagu dan pilihan putar/jeda diingat saat pindah halaman. Saat video dibuka, musik otomatis dijeda lalu lanjut setelah ditutup. Jika file lebih besar dari batas PHP, naikkan `upload_max_filesize` dan `post_max_size` di `php.ini`.

## Memperbarui dari versi sebelumnya
Cukup timpa semua file dengan versi baru. Kolom foto profil, tabel pengaturan, dan tabel postingan dibuat otomatis saat halaman pertama dibuka, jadi data lama tetap aman. Mengimpor ulang `kegiatan_db.sql` hanya perlu jika ingin mulai dari awal (semua data akan direset).

## Mengubah warna

Warna ada di bagian `:root` pada `assets/css/style.css`:

```css
--navy-900:#0a1b3d;   /* biru tua utama */
--blue-600:#1d4ed8;   /* biru aksen */
--bg:#f3f6fc;         /* latar konten */
```

Nama aplikasi diubah lewat menu Pengaturan Tampilan. Daftar kategori ada pada fungsi `kategori_list()` di `includes/functions.php`.

## Pemecahan masalah

| Masalah | Solusi |
|---------|--------|
| Muncul "Database belum terhubung" | Pastikan MySQL di Laragon sudah **Start**, file SQL sudah diimpor, dan `config/config.php` sesuai. |
| Tampilan berantakan (tanpa CSS) | Pastikan folder bernama persis `kegiatan-app` dan dibuka lewat `http://localhost/kegiatan-app/`, bukan membuka file `.php` langsung dari Explorer. |
| Foto gagal diunggah | Batas aplikasi 3 MB. Naikkan `upload_max_filesize` dan `post_max_size` di `php.ini` jika perlu (klik kanan Laragon → PHP → php.ini), lalu restart Apache. |
| `kegiatan-app.test` tidak terbuka | Jalankan Laragon sebagai Administrator, lalu **Reload** Apache. Atau pakai alamat `localhost/kegiatan-app`. |
| Lupa password admin | Buat hash baru lewat Terminal Laragon: `php -r "echo password_hash('PasswordBaru', PASSWORD_DEFAULT);"` lalu perbarui kolom `password` tabel `users`. |
| Ingin mengulang dari awal | Impor ulang `kegiatan_db.sql` (tabel lama akan dihapus dan dibuat ulang). Foto unggahan Anda tetap ada di `uploads/kegiatan/`. |

## Catatan keamanan untuk penggunaan online

Proyek ini disiapkan untuk lingkungan lokal. Sebelum dipublikasikan ke hosting:

1. Ganti password akun demo dan buat user MySQL khusus (jangan `root` tanpa password).
2. Aktifkan HTTPS, lalu tambahkan `'secure' => true` pada `session_set_cookie_params` di `config/config.php`.
3. Pastikan server mendukung `.htaccess` (Apache). Pada Nginx, tambahkan aturan untuk memblokir eksekusi PHP di folder `uploads/`.
4. Nonaktifkan tampilan error PHP di `php.ini` (`display_errors = Off`).
