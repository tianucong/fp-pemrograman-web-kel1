# API Menu dan Review

Sama seperti API restoran: **login dulu di `api/login.php` untuk dapat token**, lalu kirim
`Authorization: Bearer <token>` di setiap request (lihat `docs/api-restaurants.md`). Semua balasan berupa JSON.

## Menu: `api/menus.php`

| Method | Contoh | Keterangan |
|---|---|---|
| `GET` | `?restaurant_id=5&limit=20&offset=0` | Daftar menu satu restoran |
| `GET` | `?id=12` | Satu menu |
| `POST` | body JSON | Tambah menu. Hanya pemilik restoran atau admin |
| `PUT` | `?id=12` + body JSON | Ubah menu. Field yang tidak dikirim tidak berubah |
| `DELETE` | `?id=12` | Hapus menu beserta file fotonya (`204`) |

Body `POST` / `PUT`:
```json
{"restaurant_id":5,"name":"Nasi Rawon","description":"opsional","price_idr":18000,"is_available":true}
```
- `restaurant_id` hanya dipakai di `POST` (menu tidak bisa dipindah restoran).
- Respons berisi `image_url` (atau `null`). Foto tidak bisa diupload lewat API, pakai halaman web.

## Review: `api/reviews.php`

| Method | Contoh | Keterangan |
|---|---|---|
| `GET` | `?restaurant_id=5` | Daftar review + `meta.average` dan `meta.total` |
| `GET` | `?id=3` | Satu review |
| `POST` | body JSON | Tambah review (pemilik = pemilik token). Satu user satu review per restoran (`409` kalau ganda) |
| `PUT` | `?id=3` + body JSON | Ubah review sendiri (admin boleh semua) |
| `DELETE` | `?id=3` | Hapus review sendiri (admin boleh semua) |

Body `POST` / `PUT`:
```json
{"restaurant_id":5,"rating":5,"comment":"Enak banget"}
```
`rating` 1 sampai 5, `comment` 3 sampai 1000 karakter.

## Kode status
`200/201/204` berhasil, `400` parameter hilang atau JSON rusak, `401` token salah/kedaluwarsa,
`403` bukan pemilik, `404` tidak ditemukan, `409` review ganda, `422` validasi gagal.
