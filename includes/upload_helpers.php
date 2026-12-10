<?php
// Upload foto dengan validasi ketat. Dipakai create.php dan edit.php.

const UPLOAD_DIR      = __DIR__ . '/../uploads/';
const UPLOAD_MAX_SIZE = 2 * 1024 * 1024; // 2 MB
const UPLOAD_MAX_PIXELS = 6000;          // sisi terpanjang maksimal (cegah gambar raksasa yang menghabiskan memori)

// Tipe yang diizinkan: MIME asli => ekstensi yang KITA tentukan sendiri
const UPLOAD_ALLOWED = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Validasi + simpan foto dari $_FILES['xxx'].
 * Mengembalikan [nama_file_atau_null, pesan_error_atau_null].
 *  - tidak ada file dipilih -> [null, null] (foto itu opsional)
 *  - sukses                 -> ['a1b2...jpg', null]
 *  - gagal                  -> [null, 'pesan error']
 */
function handleImageUpload(array $file): array
{
    // 1. Tidak ada file dipilih? Bukan error.
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    // 2. Error dari PHP saat upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return [null, 'Ukuran foto terlalu besar (maksimal 2 MB).'];
        }
        return [null, 'Upload foto gagal, coba lagi.'];
    }

    // 3. File harus benar-benar hasil upload HTTP
    if (!is_uploaded_file($file['tmp_name'])) {
        return [null, 'Upload foto tidak valid.'];
    }

    // 4. Batas ukuran
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return [null, 'Ukuran foto terlalu besar (maksimal 2 MB).'];
    }

    // 5. Cek tipe dari ISI file (bukan dari nama atau $file['type'] yang bisa dipalsukan)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset(UPLOAD_ALLOWED[$mime])) {
        return [null, 'Format foto harus JPG, PNG, atau WebP.'];
    }

    // 6. Pastikan isinya memang gambar yang bisa dibaca
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || ($info['mime'] ?? '') !== $mime) {
        return [null, 'File bukan gambar yang valid.'];
    }
    if ($info[0] < 1 || $info[1] < 1 || $info[0] > UPLOAD_MAX_PIXELS || $info[1] > UPLOAD_MAX_PIXELS) {
        return [null, 'Dimensi foto terlalu besar (maksimal ' . UPLOAD_MAX_PIXELS . ' piksel).'];
    }

    // 7. Nama file acak + ekstensi dari tabel di atas (nama asli dari user dibuang)
    $name = bin2hex(random_bytes(16)) . '.' . UPLOAD_ALLOWED[$mime];

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return [null, 'Gagal menyimpan foto.'];
    }

    return [$name, null];
}

// Hapus file foto lama dari folder uploads (aman terhadap nama aneh).
function deleteUploadedImage(?string $name): void
{
    if (!$name) return;
    $name = basename($name);                       // buang path, cegah ../
    $path = UPLOAD_DIR . $name;
    if (is_file($path)) {
        unlink($path);
    }
}
