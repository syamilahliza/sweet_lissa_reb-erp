<?php
// =========================================================
// KONFIGURASI SITE - Sweet Lissa
// Ganti nilai-nilai di bawah sesuai data asli sebelum go-live.
// =========================================================

define('SITE_NAME', 'Sweet Lissa');
define('SITE_TAGLINE', 'Homemade Soft Baked Cookies');

// TODO: ganti dengan nomor WhatsApp asli Sweet Lissa (format: 62xxxxxxxxxxx, tanpa + atau 0 di depan)
define('WHATSAPP_NUMBER', '6285892375097');
define('WHATSAPP_DEFAULT_MESSAGE', 'Halo Sweet Lissa, saya mau tanya-tanya soal cookies ');

function whatsapp_link(string $message = ''): string
{
    $text = $message !== '' ? $message : WHATSAPP_DEFAULT_MESSAGE;
    return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . rawurlencode($text);
}


// Akun sosial media. TODO: ganti dengan akun asli Sweet Lissa.
define('SITE_INSTAGRAM_URL', 'https://www.instagram.com/sweetlissa');
define('SITE_TIKTOK_URL', 'https://www.tiktok.com/@sweetlissa');

// Radius pengantaran dari toko (km). Isi angka (mis. 5) setelah owner menentukan.
// Selama null, teks pengantaran memakai kalimat umum tanpa angka.
define('DELIVERY_RADIUS_KM', null);

function delivery_area_text(): string
{
    if (DELIVERY_RADIUS_KM) {
        return 'Pengantaran hanya untuk area dalam radius ' . DELIVERY_RADIUS_KM . ' km dari toko Sweet Lissa.';
    }
    return 'Pengantaran hanya untuk area di sekitar toko Sweet Lissa.';
}

function delivery_check_text(): string
{
    return 'Alamat diperiksa saat pesanan dikonfirmasi. Jika di luar jangkauan, Sweet Lissa akan menghubungimu lewat WhatsApp: pesanan bisa diganti jadi ambil sendiri, atau dibatalkan.';
}

// Aturan anti pesanan iseng (boleh diubah owner)
define('QRIS_PAY_WINDOW_MINUTES', 30);     // QRIS "Bayar Sekarang" belum dibayar > X menit => dibatalkan otomatis
define('MAX_PENDING_ORDERS_PER_PHONE', 2); // maksimal pesanan "Menunggu Konfirmasi" per nomor WhatsApp

// Gambar QRIS statis milik Sweet Lissa (path dari folder utama project).
// Simpan file QR asli di sini; selama file belum ada, halaman menampilkan kotak placeholder.
define('QRIS_IMAGE', 'assets/img/qris.png');
