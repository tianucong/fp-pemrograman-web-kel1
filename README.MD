# FoodieHub (fp-pweb)

Final Project Pemrograman Web, Kelompok 1.

## Setup (XAMPP)
1. Taruh folder ini di `htdocs/fp-pweb` lalu jalankan Apache dan MySQL.
2. Buka phpMyAdmin, impor `database/Foodiehub.sql`.
   Kalau database sudah terlanjur diimpor sebelum tabel `login_attempts` ada, jalankan `database/tambah_login_attempts.sql`.
3. Salin `config/database.example.php` menjadi `config/database.php`, lalu sesuaikan isinya.
4. Buka http://localhost/fp-pweb/

## Data contoh (opsional)
Setelah ada akun admin, impor `database/seed_restoran_its.sql` di phpMyAdmin untuk mengisi 10 restoran dan 30 menu
contoh di sekitar ITS Surabaya. Aman diimpor ulang.

## Membuat akun admin
Akun yang mendaftar lewat halaman Daftar selalu berperan `user`. Admin (kelola kategori, kelola semua data)
dibuat lewat terminal, cukup sekali:

    cd C:\xampp\htdocs\fp-pweb
    C:\xampp\php\php.exe database\buat_admin.php "Nama Admin" admin@contoh.com PasswordKuat123

Kalau email sudah terdaftar, role akunnya dinaikkan jadi admin. Setelah login, menu **Kategori** muncul di navbar.

## Dokumentasi API
- Restoran dan login: `docs/api-restaurants.md`
- Menu dan review: `docs/api-menus-reviews.md`
