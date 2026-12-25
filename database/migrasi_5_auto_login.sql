-- Jalankan HANYA untuk database lama (setelah migrasi 4).
-- Backup dahulu. Tidak menghapus/mengubah data transaksi lama.
-- Database bawaan 23 Desember 2026 memiliki nomor WA unik yang sudah dinormalisasi.
-- Jika UNIQUE gagal pada database lain, periksa duplikat secara manual terlebih dahulu.
USE sweet_lissa;
ALTER TABLE customers
    ADD COLUMN IF NOT EXISTS pin_hash VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS pin_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS pin_locked_until DATETIME NULL,
    ADD COLUMN IF NOT EXISTS recovery_hash VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS recovery_expires_at DATETIME NULL;
-- Syntax IF NOT EXISTS didukung MariaDB XAMPP 10.4.
CREATE UNIQUE INDEX IF NOT EXISTS uq_customers_phone ON customers(no_telp);
-- Pastikan charset/collation FK sama dengan customers (baik schema maupun dump).
SET @customer_collation = (SELECT COLLATION_NAME FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'id_customer');
SET @customer_charset = (SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customers' AND COLUMN_NAME = 'id_customer');
SET @sql = CONCAT('CREATE TABLE IF NOT EXISTS customer_tokens (
    selector CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    validator_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    id_customer VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_customer_tokens_expiry (expires_at),
    CONSTRAINT fk_customer_token_customer FOREIGN KEY (id_customer)
        REFERENCES customers(id_customer) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET ', @customer_charset, ' COLLATE ', @customer_collation);
PREPARE sl_create_tokens FROM @sql;
EXECUTE sl_create_tokens;
DEALLOCATE PREPARE sl_create_tokens;
