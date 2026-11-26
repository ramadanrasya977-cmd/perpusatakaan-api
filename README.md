# Perpustakaan API

REST API perpustakaan untuk mengelola buku, anggota, peminjaman, dan pengembalian. Proyek ini dibuat dengan Laravel 12 dan MySQL, mengikuti pola backend pada repository referensi [rizalsakhur/perpustakaan](https://github.com/rizalsakhur/perpustakaan), tetapi dengan implementasi dan fitur yang disesuaikan.

## Teknologi

- PHP 8.2 atau lebih baru
- Laravel 12
- MySQL
- Laravel Sanctum untuk token API
- Blade, CSS, dan JavaScript untuk website pengelolaan
- L5-Swagger untuk dokumentasi API interaktif
- PHPUnit untuk pengujian

## Menjalankan di Windows dengan Laragon

1. Jalankan MySQL melalui Laragon.
2. Buat database kosong bernama `perpus_api` melalui HeidiSQL atau phpMyAdmin. Alternatif, jalankan:

   ```sql
   CREATE DATABASE perpus_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Pastikan PHP dan Composer tersedia. Di Laragon, pilih **Menu > PHP > Version** dan **Menu > Tools > Path > Add Laragon to Path** jika ingin menjalankan perintah `php` dari terminal baru.
4. Dari folder proyek, pasang dependency dan siapkan konfigurasi:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

   `.env.example` sudah memakai MySQL `127.0.0.1:3306`, database `perpus_api`, username `root`, dan password kosong (nilai bawaan Laragon). Jika pengaturan MySQL Anda berbeda, sesuaikan nilai `DB_*` di `.env`.
5. Buat tabel dan data contoh:

   ```powershell
   php artisan migrate --seed
   ```

   Seeder membuat akun demo `admin@example.com` dengan password `password`, satu buku contoh, dan satu anggota contoh. Ganti kata sandi demo sebelum aplikasi dipakai di lingkungan nyata.
6. Buat dokumentasi Swagger:

   ```powershell
   php artisan l5-swagger:generate
   ```
7. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

   Website pengelolaan perpustakaan: `http://127.0.0.1:8000`.
   Swagger untuk melihat dan mencoba API: `http://127.0.0.1:8000/api/documentation`.
   Base API: `http://127.0.0.1:8000/api`.

Website memakai akun API demo `admin@example.com` / `password`. Halaman Swagger juga dapat memakai API: jalankan request login, salin token, tekan **Authorize**, lalu tempel token. Token Swagger harus dikirim tanpa awalan `Bearer `; Swagger menambahkannya sendiri.

## Struktur penting

```text
app/Models/                 Model User, Book, Member, dan Loan
app/Http/Controllers/Api/   Controller autentikasi dan API
app/OpenApi/                Spesifikasi endpoint untuk Swagger
database/migrations/        Struktur tabel dan relasi
database/seeders/           Data contoh
routes/api.php              Daftar endpoint
routes/web.php              Halaman website perpustakaan
resources/views/            Tampilan Blade
public/css/ dan public/js/  Style dan interaksi website
tests/Feature/              Pengujian API
```

Website utama tersedia di `/`. Login lalu gunakan menu untuk mengelola buku, anggota, peminjaman, dan pengembalian. Dokumentasi interaktif tersedia di `/api/documentation`.

Setiap peminjaman mencatat satu buku. `loans` menyimpan tanggal pinjam, jatuh tempo, status, dan tanggal kembali. Peminjaman mengurangi stok dan pengembalian menambahkannya kembali dalam transaksi database; baris buku dikunci saat stok berubah. Pengembalian kedua pada transaksi yang sama ditolak dengan HTTP `409`.

## Autentikasi

Semua endpoint kecuali `POST /register` dan `POST /login` membutuhkan token Sanctum. Kirim token di Postman melalui tab **Authorization > Bearer Token**. Token didapatkan dari endpoint login atau register.

Request login:

```http
POST /api/login
Content-Type: application/json
```

```json
{
  "email": "admin@example.com",
  "password": "password"
}
```

Contoh respons login:

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 1,
      "name": "Admin Perpustakaan",
      "email": "admin@example.com"
    },
    "token": "1|token-acak"
  }
}
```

## Endpoint API

Semua URL berikut menggunakan prefix `/api`. Membuka `GET /api` menampilkan informasi endpoint dasar. Endpoint selain register dan login wajib memakai Bearer Token.

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| POST | `/register` | Membuat akun dan mengembalikan token |
| POST | `/login` | Login dan mendapatkan token |
| GET | `/me` | Melihat akun yang sedang login |
| POST | `/logout` | Menghapus token aktif |
| GET | `/books?search=kata&per_page=15` | Daftar buku, pencarian dan paginasi |
| POST | `/books` | Menambahkan buku |
| GET | `/books/{id}` | Detail buku |
| PUT/PATCH | `/books/{id}` | Mengubah buku |
| DELETE | `/books/{id}` | Menghapus buku yang belum memiliki riwayat pinjam |
| GET | `/members?search=nama&per_page=15` | Daftar anggota, pencarian dan paginasi |
| POST | `/members` | Menambahkan anggota |
| GET | `/members/{id}` | Detail anggota |
| PUT/PATCH | `/members/{id}` | Mengubah anggota |
| DELETE | `/members/{id}` | Menghapus anggota yang belum memiliki riwayat pinjam |
| GET | `/loans?status=borrowed` | Daftar peminjaman (`borrowed` atau `returned`) |
| POST | `/loans` | Mencatat peminjaman dan mengurangi stok |
| GET | `/loans/{id}` | Detail pinjam, anggota, dan buku |
| POST | `/loans/{id}/return` | Mencatat pengembalian dan menambah stok |

### Contoh request buku

```http
POST /api/books
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "code": "BK-002",
  "title": "Belajar Basis Data",
  "author": "Dewi Penulis",
  "publisher": "Penerbit Contoh",
  "publication_year": 2025,
  "category": "Teknologi",
  "stock": 4
}
```

### Contoh request anggota

```json
{
  "member_number": "AG-002",
  "name": "Budi Santoso",
  "address": "Jl. Merdeka No. 10",
  "contact": "081234567890"
}
```

Kirim isi tersebut ke `POST /api/members` dengan Bearer Token.

### Contoh peminjaman dan pengembalian

```json
{
  "member_id": 1,
  "book_id": 1,
  "loan_date": "2025-01-10",
  "due_date": "2025-01-24"
}
```

Kirim ke `POST /api/loans`. `member_id` dan `book_id` harus sudah ada, stok harus tersedia, dan tanggal jatuh tempo tidak boleh mendahului tanggal pinjam. Pengembalian:

```http
POST /api/loans/1/return
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "returned_at": "2025-01-20"
}
```

`returned_at` bersifat opsional; jika tidak dikirim, tanggal hari ini digunakan. Respons sukses memakai struktur `success`, `message`, dan `data`. Validasi yang gagal mengembalikan HTTP `422` beserta rincian `errors`; resource yang tidak ditemukan `404`, akses tanpa token `401`, dan pengembalian ganda `409`.

## Pengujian dengan Postman

1. Jalankan server dengan `php artisan serve`.
2. Buat request `POST http://127.0.0.1:8000/api/login`, pilih **Body > raw > JSON**, lalu masukkan akun demo di atas. Gunakan token di tab **Authorization > Bearer Token** pada request berikutnya.
3. Buat buku melalui `POST /api/books`, kemudian anggota melalui `POST /api/members`.
4. Buat peminjaman melalui `POST /api/loans` memakai ID buku dan anggota dari respons sebelumnya. Pastikan stok buku berkurang.
5. Tampilkan daftar atau detail melalui `GET /api/books`, `GET /api/members`, dan `GET /api/loans`.
6. Catat pengembalian melalui `POST /api/loans/{id}/return`. Periksa bahwa status menjadi `returned` dan stok bertambah satu.
7. Kirim pengembalian yang sama sekali lagi. API harus menjawab `409 Conflict` dan stok tidak berubah.

Untuk validasi cepat tanpa MySQL, test suite memakai SQLite in-memory:

```powershell
php artisan test
```

## Mengunggah ke GitHub

1. Buat repository kosong baru di GitHub.
2. Dari folder proyek, jalankan:

   ```powershell
   git init
   git add .
   git commit -m "Build Perpustakaan REST API"
   git branch -M main
   git remote add origin https://github.com/USERNAME/NAMA-REPOSITORY.git
   git push -u origin main
   ```

3. Jangan unggah `.env` atau kredensial database. File `.env` sudah diabaikan Git; unggah `.env.example` sebagai templat konfigurasi.
