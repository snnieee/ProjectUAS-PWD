# Micro-Feedback / Moodboard

Purwarupa aplikasi web dinamis untuk tugas UAS: pengunjung mengirim micro-feedback (rating, emoji mood, komentar singkat). Data disimpan di MySQL, diproses PHP (CRUD), dan ditampilkan pada halaman publik serta halaman admin (agregat + chart).

## Fitur

- `index.php` (publik)
  - Form feedback: rating 1–5, emoji mood, komentar maks 200 karakter
  - Validasi client-side (JavaScript)
  - Submit AJAX (fetch) tanpa reload, respon JSON sukses/gagal
  - Mood Wall: daftar feedback terbaru dari database (output di-escape)
- `admin.php` (tanpa auth)
  - Ringkasan: rata-rata rating, total feedback, jumlah per emoji
  - Visualisasi Chart.js (bar + doughnut)
  - Tabel: edit komentar, hapus feedback (AJAX ke endpoint PHP)
  - Filter: tanggal dan rating (GET)

## Struktur Folder

```
/
  index.php
  admin.php
  db.php
  feedback.sql
  /api
    store_feedback.php
    update_feedback.php
    delete_feedback.php
  /assets
    style.css
    app.js
```

## Setup

1. Buat database & tabel:
   - Import `feedback.sql` ke MySQL (phpMyAdmin / MySQL Workbench).

2. Konfigurasi koneksi:
   - Buka `db.php`, sesuaikan:
     - `$dbHost`, `$dbName`, `$dbUser`, `$dbPass`

3. Jalankan aplikasi:
   - Dengan PHP built-in server:
     - `php -S localhost:8000 -t .`
   - Buka:
     - `http://localhost:8000/index.php`
     - `http://localhost:8000/admin.php`

## Catatan Keamanan (Scope UAS)

- Prepared statements (PDO) untuk query yang punya input
- Sanitasi input: `trim`, `filter_input`, validasi range
- Escape output: `htmlspecialchars` (lihat fungsi `e()` di `db.php`)
- Batas komentar: 200 karakter

