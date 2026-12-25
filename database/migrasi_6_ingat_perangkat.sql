-- Revisi masa ingat perangkat. Aman untuk data/PIN/pesanan yang sudah ada.
-- Jalankan setelah migrasi 5. MariaDB 10.4 (XAMPP).
USE sweet_lissa;
ALTER TABLE customer_tokens
    ADD COLUMN IF NOT EXISTS remember_device TINYINT(1) NOT NULL DEFAULT 0;
-- Token versi lama tetap berlaku sampai batas lamanya. Setelah login ulang,
-- token baru otomatis memakai aturan 90 hari (atau sesi browser tanpa Ingat Saya).
