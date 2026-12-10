# API Restoran

Semua endpoint membalas JSON. Alurnya: **login dulu untuk dapat token**, lalu kirim token di header
`Authorization: Bearer <token>` pada setiap request. Contoh di bawah memakai alamat `http://localhost/fp-pweb`.

## 1. Login: `api/login.php`

| Method | Fungsi |
|---|---|
| `POST` | Tukar email + password dengan token (berlaku 24 jam) |
| `DELETE` | Cabut token (logout). Wajib kirim token |

```bash
curl -X POST http://localhost/fp-pweb/api/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"user@contoh.com","password":"rahasia123"}'
```
```json
{"token":"3f9a...64 karakter...","token_type":"Bearer","expires_at":"2026-12-11 10:00:00",
 "user":{"id":2,"name":"User a","role":"user"}}
```
- Satu user hanya punya **satu token aktif**. Login baru dari tempat lain mematikan token lama.
- Di database hanya disimpan SHA-256 dari token (kolom `api_token_hash`), bukan token aslinya.
- 5 kali gagal untuk email yang sama dalam 15 menit -> `429 Too Many Requests` (tabel `login_attempts`).

## 2. Restoran: `api/restaurants.php`

| Method | Contoh | Keterangan |
|---|---|---|
| `GET` | `?limit=20&offset=0` | Daftar. Filter opsional: `q` (nama/alamat), `category_id`, `mine=1` |
| `GET` | `?id=5` | Satu restoran |
| `POST` | body JSON | Tambah. Pemilik = pemilik token |
| `PUT` | `?id=5` + body JSON | Ubah. Field yang tidak dikirim tidak berubah. Hanya pemilik atau admin |
| `DELETE` | `?id=5` | Hapus (`204`). Hanya pemilik atau admin |

Body untuk `POST` / `PUT`:
```json
{"name":"Sate Pak Kumis","address":"Jl. Sate 1","category_id":1,
 "description":"opsional","latitude":-6.2,"longitude":106.8}
```
`latitude` dan `longitude` opsional, tapi harus dikirim berpasangan. Kirim `null` pada `PUT` untuk menghapus titik.
Foto tidak bisa diupload lewat API, gunakan halaman web.

```bash
TOKEN=...   # dari api/login.php
curl -H "Authorization: Bearer $TOKEN" "http://localhost/fp-pweb/api/restaurants.php?mine=1"
curl -X DELETE -H "Authorization: Bearer $TOKEN" "http://localhost/fp-pweb/api/restaurants.php?id=5"
```

### Kode status
| Kode | Arti |
|---|---|
| 200 / 201 / 204 | Berhasil / dibuat / dihapus |
| 400 | Parameter wajib hilang atau JSON rusak |
| 401 | Token tidak ada, salah, atau kedaluwarsa |
| 403 | Bukan pemilik restoran (dan bukan admin) |
| 404 | Restoran tidak ditemukan |
| 405 / 415 / 413 | Method tidak didukung / bukan `application/json` / body lebih dari 64 KB |
| 422 | Validasi gagal, rincian ada di `details` |
| 429 | Terlalu banyak percobaan login gagal |

## Catatan setup
- Tabel `login_attempts` ada di `database/Foodiehub.sql`. Kalau database sudah terlanjur diimpor, jalankan
  `database/tambah_login_attempts.sql` sekali di phpMyAdmin. Tanpa tabel ini login tetap jalan, hanya tanpa pembatasan.
- `api/.htaccess` meneruskan header `Authorization` ke PHP (Apache XAMPP biasanya membuangnya). Jangan dihapus.
- **Pencarian alamat di peta** memakai ekstensi `curl` PHP. Kalau di XAMPP Windows muncul "layanan peta sedang tidak
  bisa dihubungi", buka `php.ini`, aktifkan `extension=curl`, lalu isi `curl.cainfo` dengan path file `cacert.pem`
  (unduh dari curl.se/docs/caextract.html) dan restart Apache. Pencarian tetap opsional: titik bisa dipilih dengan klik peta.
- Peta memuat Leaflet dari unpkg.com dan gambar peta dari openstreetmap.org, jadi butuh internet.
