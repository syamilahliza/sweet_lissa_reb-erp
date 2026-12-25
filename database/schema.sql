-- =========================================================
-- SWEET LISSA - DATABASE SCHEMA
-- Sesuai ERD final + hasil diskusi tambahan
-- Engine: MySQL (XAMPP)
-- =========================================================

CREATE DATABASE IF NOT EXISTS sweet_lissa
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sweet_lissa;

-- ---------------------------------------------------------
-- Catatan implementasi ID:
-- Semua Primary Key berformat kode (mis. ORD-001, PRD-001)
-- sesuai ERD. MySQL tidak bisa AUTO_INCREMENT tipe VARCHAR,
-- jadi generate kode dilakukan di sisi PHP:
--   - Ambil kode terakhir (ORDER BY id DESC LIMIT 1)
--   - Increment angka di belakangnya, format ulang leading zero
-- Fungsi helper untuk ini akan dibuat satu kali dan dipakai
-- ulang di semua modul (products, orders, dst).
-- ---------------------------------------------------------

-- ============================
-- TABLE: users (admin)
-- ============================
CREATE TABLE users (
    id_user      VARCHAR(10)  NOT NULL PRIMARY KEY,   -- USR-001
    username     VARCHAR(50)  NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,               -- hashed (password_hash)
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================
-- MASTER DATA: users (akun admin default)
-- Username : admin
-- Password : admin123
-- WAJIB diganti setelah login pertama kali (belum ada fitur ganti password
-- di panel — untuk sekarang ubah manual lewat query atau tabel phpMyAdmin).
-- ============================
INSERT INTO users (id_user, username, password) VALUES
('USR-001', 'admin', '$2y$10$i.qfzbqTe9i.YJtIUhedretIbppeLf6UJyL/QbEjh.6Z9MabwkYoC');

-- ============================
-- TABLE: categories
-- ============================
CREATE TABLE categories (
    id_category    VARCHAR(10)  NOT NULL PRIMARY KEY, -- CAT-001
    nama_category  VARCHAR(50)  NOT NULL,
    deskripsi      VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ============================
-- TABLE: products
-- ============================
CREATE TABLE products (
    id_product   VARCHAR(10)   NOT NULL PRIMARY KEY,  -- PRD-001
    nama_product VARCHAR(100)  NOT NULL,
    harga        DECIMAL(12,2) NOT NULL,
    stok         INT(11)       NOT NULL DEFAULT 0,     -- kuota PO
    deskripsi    VARCHAR(255)  NULL,
    id_category  VARCHAR(10)   NOT NULL,
    foto         VARCHAR(255)  NULL,                   -- path/nama file foto
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,      -- tampil/sembunyikan dari menu
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_category
        FOREIGN KEY (id_category) REFERENCES categories(id_category)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================
-- TABLE: customers
-- ============================
CREATE TABLE customers (
    id_customer   VARCHAR(10)  NOT NULL PRIMARY KEY,  -- CUS-001
    nama_customer VARCHAR(100) NOT NULL,
    no_telp       VARCHAR(20)  NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================
-- TABLE: orders
-- ============================
CREATE TABLE orders (
    id_order            VARCHAR(10)   NOT NULL PRIMARY KEY, -- ORD-001, ORD-002, dst (tanpa reset)
    id_customer         VARCHAR(10)   NOT NULL,
    tgl_order           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tgl_ready           DATE          NULL,

    metode_pembayaran   ENUM('Qris','Tunai') NOT NULL,
    waktu_bayar         ENUM('Sekarang','Saat Pengambilan') NULL,
        -- hanya diisi jika metode_pembayaran = 'Qris'
    status_pembayaran   ENUM('Belum Dibayar','Menunggu Verifikasi','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
    bayar_dilaporkan_at DATETIME      NULL,   -- saat customer menekan "Saya sudah bayar"

    metode_pengambilan  ENUM('Self Pickup','Diantar') NOT NULL,
    alamat_pengantaran  VARCHAR(255)  NULL,
        -- wajib diisi jika metode_pengambilan = 'Diantar', divalidasi di PHP

    total_bayar         DECIMAL(12,2) NOT NULL,

    status_order ENUM('Menunggu Konfirmasi','Diproses','Siap','Selesai','Dibatalkan')
        NOT NULL DEFAULT 'Menunggu Konfirmasi',
    alasan_batal        VARCHAR(255)  NULL,   -- diisi saat dibatalkan otomatis / oleh customer

    CONSTRAINT fk_order_customer
        FOREIGN KEY (id_customer) REFERENCES customers(id_customer)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================
-- TABLE: order_details
-- ============================
CREATE TABLE order_details (
    id_detail   VARCHAR(10)   NOT NULL PRIMARY KEY,   -- DTL-001
    id_order    VARCHAR(10)   NOT NULL,
    id_product  VARCHAR(10)   NOT NULL,
    qty         INT           NOT NULL,
    harga       DECIMAL(12,2) NOT NULL,               -- snapshot harga saat order dibuat
    subtotal    DECIMAL(12,2) NOT NULL,                -- qty * harga

    CONSTRAINT fk_detail_order
        FOREIGN KEY (id_order) REFERENCES orders(id_order)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_product
        FOREIGN KEY (id_product) REFERENCES products(id_product)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================
-- TABLE: pengaturan_po
-- Tabel tambahan (di luar ERD awal) untuk menyimpan status PO
-- global yang dikelola admin dan dibaca oleh Beranda customer.
-- Hanya akan berisi 1 baris (single-row config table).
-- ============================
CREATE TABLE pengaturan_po (
    id            INT(1)      NOT NULL PRIMARY KEY DEFAULT 1,
    status_po     ENUM('Buka','Tutup') NOT NULL DEFAULT 'Tutup',
    kuota_total   INT         NOT NULL DEFAULT 100,                  -- batas total pcs semua pesanan per periode PO
    periode_mulai DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,    -- diset ulang saat admin membuka PO
    updated_at    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_single_row CHECK (id = 1)
) ENGINE=InnoDB;

INSERT INTO pengaturan_po (id, status_po) VALUES (1, 'Tutup');

-- ============================
-- MASTER DATA: categories
-- 5 kategori sesuai brief
-- ============================
INSERT INTO categories (id_category, nama_category, deskripsi) VALUES
('CAT-001', 'Classic', 'Cookies dengan cita rasa dasar yang familiar, seperti butter, gula, dan cokelat.'),
('CAT-002', 'Cheese', 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.'),
('CAT-003', 'Matcha Series', 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.'),
('CAT-004', 'RedVelvet', 'Cookies berbasis red velvet dengan perpaduan cokelat maupun kacang.'),
('CAT-005', 'Signature', 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.');

-- ============================
-- MASTER DATA: products
-- Harga = Harga Jual Retail per Pack (dari file HPP Sweet Lissa, 1 pcs/pack)
-- Kategori sesuai pemetaan yang diberikan owner.
-- deskripsi & foto sengaja NULL — belum tersedia, akan diisi lewat admin panel.
-- stok default 0 — kuota awal belum ditentukan, diatur admin lewat Manage Stock.
-- ============================
INSERT INTO products (id_product, nama_product, harga, stok, deskripsi, id_category, foto, is_active) VALUES
('PRD-001', 'OG',               66831, 0, 'Cookies dengan cita rasa dasar yang familiar, seperti butter, gula, dan cokelat.', 'CAT-001', 'classic_og.jpg', 1), -- Classic
('PRD-002', 'Smores',           70962, 0, 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.', 'CAT-005', 'smores.jpg', 1), -- Signature
('PRD-003', 'Strawbelle',       69575, 0, 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.', 'CAT-002', 'strawbelle.jpg', 1), -- Cheese
('PRD-004', 'Darkchoco',        69044, 0, 'Cookies dengan cita rasa dasar yang familiar, seperti butter, gula, dan cokelat.', 'CAT-001', 'dark_choco.jpg', 1), -- Classic
('PRD-005', 'Skippy Queen',     70933, 0, 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.', 'CAT-005', 'skippy_queen.jpg', 1), -- Signature
('PRD-006', 'Midnight Chijeu',  72038, 0, 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.', 'CAT-002', 'midnight_chijeu.jpg', 1), -- Cheese
('PRD-007', 'Matcha OG',        68312, 0, 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.', 'CAT-003', 'matcha_og.jpg', 1), -- Matcha Series
('PRD-008', 'Chase',            72250, 0, 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.', 'CAT-003', 'chase.jpg', 1), -- Matcha Series
('PRD-009', 'Matcha Berry',     71125, 0, 'Cookies dengan matcha sebagai salah satu bahan utama yang dipadukan dengan white chocolate, keju, atau strawberry.', 'CAT-003', 'matcha_berry.jpg', 1), -- Matcha Series
('PRD-010', 'Red Velvet OG',    68959, 0, 'Cookies berbasis red velvet dengan perpaduan cokelat maupun kacang.', 'CAT-004', 'red_velvet_og.jpg', 1), -- RedVelvet
('PRD-011', 'Red Cheese',       72265, 0, 'Cookies yang memiliki perpaduan rasa keju dengan buah, cokelat, atau red velvet.', 'CAT-002', 'red_cheese.jpg', 1), -- Cheese
('PRD-012', 'Red Nutty',        72841, 0, 'Cookies berbasis red velvet dengan perpaduan cokelat maupun kacang.', 'CAT-004', 'red_nutty.jpg', 1), -- RedVelvet
('PRD-013', 'Tiramisu',         72621, 0, 'Varian dengan kombinasi bahan dan rasa yang lebih kompleks, seperti marshmallow, peanut butter, almond, kopi, cokelat, dan keju.', 'CAT-005', 'tiramisu.jpg', 1); -- Signature


-- Revisi auto login pelanggan (sudah termasuk dalam instalasi baru).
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
