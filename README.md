# Sweet Lissa — Website E-Business & ERP

## Progres saat ini
- ✅ Tahap 1: Database + relasi
- ✅ Tahap 2: Admin / Backend
- ✅ Tahap 3: Customer flow (Beranda, Tentang Kami, Menu, Cara Pesan, FAQ)
- ✅ Tahap 4: Checkout & Order (Form Pembeli → Katalog → Checkout → Pesanan Berhasil)
- ✅ Tahap 5: Status/Cek Pesanan (termasuk pembatalan)
- ✅ Tahap 6: Laporan
- 🟡 Tahap 7: UI/UX & responsive — sudah dibangun sejak awal, siap disempurnakan dari hasil testing
- ⬜ Tahap 8: Testing — giliran Anda 🙂

## Alur pemesanan customer (revisi auto login)
Beranda / Menu dapat dilihat tanpa akun. **Pesan Sekarang** memeriksa status PO:
- Pelanggan baru: isi nama, nomor WA dan PIN 6 angka (sekali, tanpa username/email), lalu lanjut ke katalog.
- Pelanggan yang ingat perangkat: langsung ke katalog. Jika cookie tidak tersedia/kedaluwarsa, masuk memakai WA + PIN. Menu Masuk tersedia sebelum memesan.
- Pelanggan lama yang sudah ada di database sebelum revisi: hubungi admin untuk kode aktivasi, buat PIN, lalu masuk. Riwayat lama tetap terhubung ke ID pelanggan yang sama.
- Katalog → Checkout (alamat pengantaran terakhir dapat digunakan kembali) → Detail Pesanan.
- Menu **Pesanan Saya** (URL lama `cek-pesanan.php`) menampilkan pesanan aktif dan riwayat, termasuk detail produk. Status daftar dan detail diperbarui otomatis. Tidak perlu hafal nomor pesanan.
- Profil: ubah nama, lihat nomor WA dan alamat terakhir, serta keluar. Nomor WA tidak dapat diubah bebas karena identitas akun.
- Riwayat/profil tetap bisa diakses ketika PO ditutup.

## Cara instalasi (XAMPP)

1. Salin folder `sweet_lissa_reb-erp` ini ke dalam `htdocs` XAMPP Anda (atau gunakan nama folder project sebelumnya).
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama `sweet_lissa`, pilih database tersebut, lalu buka tab **Import** dan import file `database/sweet_lissa.sql`.
   (File ini berisi tabel dan data hasil ekspor. Pada paket lengkap final, tidak perlu menjalankan `schema.sql` atau file migrasi lagi. Jika memakai patch, export database terkini setelah migrasi 6 untuk memperbarui dump lokal.)
4. Buka `http://localhost/sweet_lissa_reb-erp/admin/login.php`.
5. Login dengan akun default:
   - **Username:** `admin`
   - **Password:** `admin123`
   - ⚠️ Segera ganti password ini (lihat catatan di bagian bawah `database/schema.sql`).

## Struktur folder

```
sweetlissa/
├── config/
│   ├── database.php         # koneksi PDO
│   └── site.php             # nama brand, nomor WhatsApp (GANTI sebelum go-live), helper wa link
├── includes/
│   ├── bootstrap.php        # dipakai halaman admin
│   ├── functions.php        # format_rupiah(), h(), format_tanggal() — dipakai admin & customer
│   └── id_generator.php     # generate_next_id() untuk semua ID bertipe kode
├── admin/                   # semua halaman admin (lihat bagian sebelumnya)
├── index.php                # Beranda customer
├── tentang-kami.php
├── menu.php                 # katalog produk (lihat-lihat saja, tanpa pesan)
├── cara-pesan.php
├── faq.php
├── pesan.php                # cek PO dan login; lalu menuju katalog
├── masuk.php                # nomor WA + PIN, aktivasi, login
├── profil.php               # data pelanggan & keluar
├── katalog.php               # pilih produk + qty (bukan cart page)
├── checkout.php              # data pemesan, pengambilan, pembayaran, buat order
├── pesanan-berhasil.php      # nomor pesanan + status + QRIS placeholder + batalkan
├── cek-pesanan.php          # pesanan aktif & riwayat akun
├── customer/
│   └── includes/
│       ├── auth.php         # token perangkat, PIN, pemeriksaan akses
│       ├── init.php         # koneksi DB, functions, helper customer/order/session
│       ├── header.php       # navbar (status "Pesan Sekarang" mengikuti PO dari DB)
│       ├── footer.php       # footer + tombol WhatsApp floating
│       └── order-status-partial.php  # partial render status, dipakai 2 halaman
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── customer.css     # design system customer: warna, tipografi, komponen
│   └── uploads/products/
└── database/
    └── schema.sql
```

## Migrasi (database lama)
Jalankan `database/migrasi_kuota_global_dan_foto.sql` sekali di phpMyAdmin. Isinya: kolom
`kuota_total` dan `periode_mulai` di `pengaturan_po`, plus nama file foto 13 produk.
Instalasi baru cukup import `database/schema.sql`.

Migrasi tambahan (jalankan berurutan, masing-masing sekali):
- `database/migrasi_2_deskripsi_produk.sql`: deskripsi produk per kategori
- `database/migrasi_3_verifikasi_pembayaran.sql`: status "Menunggu Verifikasi" + kolom `alasan_batal`
- `database/migrasi_4_status_pembayaran.sql`: ganti nama status (Belum Dibayar/Lunas) + kolom `bayar_dilaporkan_at`
- `database/migrasi_5_auto_login.sql`: kolom PIN/aktivasi dan tabel token perangkat. Untuk versi sebelum auto login, jalankan migrasi 5 lalu 6.
- `database/migrasi_6_ingat_perangkat.sql`: hanya menambah remember_device agar token dapat diperbarui hingga 90 hari. Apabila migrasi 5 sudah dijalankan, cukup jalankan migrasi 6. PIN, pesanan, pelanggan dan alamat tetap tersimpan. File dump dan schema pada paket lengkap sudah menyertakan migrasi 5 dan 6.

## Pengaturan yang perlu diisi owner (`config/site.php`)
- `WHATSAPP_NUMBER`, `SITE_INSTAGRAM_URL`, `SITE_TIKTOK_URL`: saat ini placeholder, ganti dengan akun asli.
- `DELIVERY_RADIUS_KM`: isi angka (mis. 5) setelah radius pengantaran ditentukan. Selama `null`, teks pengantaran tanpa angka.

## Aturan pembayaran
- Status pembayaran (terpisah dari status pesanan): **Belum Dibayar**, **Menunggu Verifikasi**, **Lunas**.
- Metode: QRIS saat pemesanan, QRIS saat serah terima, atau Tunai saat serah terima. Tidak ada kewajiban bayar di awal.
- QRIS "Bayar Sekarang": QRIS + instruksi tampil langsung, status awal Belum Dibayar. Customer punya
  `QRIS_PAY_WINDOW_MINUTES` (30) menit sejak pesanan dibuat untuk menekan "Saya sudah bayar".
  - Belum ditekan sampai batas waktu: pesanan dibatalkan otomatis oleh server, kuota kembali.
  - Sudah ditekan sebelum batas: status Menunggu Verifikasi. Pesanan TIDAK dibatalkan otomatis, menunggu admin.
- **Lunas hanya bisa diset admin** (tombol "Tandai Lunas" di daftar pesanan / Detail Pesanan) setelah memastikan dana masuk.
  Berlaku juga untuk QRIS/tunai saat serah terima.
- Batas waktu dicek di server dengan jam database (`includes/kuota.php`). Hitung mundur di halaman customer hanya tampilan.
  Pembatalan memakai satu UPDATE bersyarat sehingga hanya terjadi satu kali, dan kuota selalu dihitung dari order yang
  tidak dibatalkan sehingga tidak mungkin dikembalikan dua kali. "Saya sudah bayar" dan pembatalan otomatis saling
  mengecualikan lewat kolom `bayar_dilaporkan_at`.
- Metode Bayar Nanti (QRIS saat serah terima / tunai) **tidak punya batas waktu otomatis**: pesanan menunggu admin memproses atau membatalkan secara manual.
- Satu-satunya pembatalan otomatis adalah batas 30 menit QRIS Bayar Sekarang. Alasannya tersimpan di kolom `alasan_batal` ("Batas waktu pembayaran habis (30 menit).") dan pesanan tetap ada di laporan dengan status Dibatalkan.
- Maksimal `MAX_PENDING_ORDERS_PER_PHONE` (2) pesanan "Menunggu Konfirmasi" per nomor WA.
- Customer tidak bisa membatalkan sendiri jika sudah dibayar/diklaim (hubungi WhatsApp). Admin tetap bisa.
- Klaim pembayaran yang ternyata tidak valid ditangani manual oleh admin: hubungi customer lewat WhatsApp (tombol di Detail Pesanan)
  atau batalkan pesanan (kuota otomatis kembali). Tidak ada perpanjangan waktu atau alur khusus lain.

## Kuota & PO
- PO otomatis **ditutup saat kuota penuh**. Saat ditutup admin bisa **Lanjutkan PO** (periode sama, kuota tetap)
  atau **Mulai PO Baru** (periode baru, kuota terpakai reset ke 0).
- Periode PO berakhir sebelum penuh: admin menutup PO manual; produksi mengikuti pesanan yang masuk.

## Laporan
Menampilkan SEMUA pesanan (termasuk belum dibayar dan dibatalkan) dengan filter tanggal, status pesanan,
status pembayaran, metode. Angka terpisah: Total Tagihan = Diterima (Lunas) + Menunggu Verifikasi + Belum Dibayar.
Kolom "Nilai Pesanan" menampilkan nilai asli tiap pesanan (termasuk yang dibatalkan, sebagai riwayat); pesanan dibatalkan tidak dihitung ke angka ringkasan.
Export CSV (Excel) mengikuti filter, dengan kolom terpisah: Tagihan, Diterima (Lunas), Menunggu Verifikasi, Belum Dibayar.

## Memasang gambar QRIS
Simpan file QR asli sebagai `assets/img/qris.png` (nama dan folder bisa diubah lewat `QRIS_IMAGE` di `config/site.php`).
Selama file belum ada, halaman menampilkan kotak placeholder.

## Rencana pengembangan (di luar scope versi ini)
- Pembayaran otomatis lewat payment gateway / QRIS dinamis, sehingga status Lunas terdeteksi tanpa verifikasi manual.
- Upload bukti pembayaran oleh customer sebagai bahan verifikasi admin.
- Perpanjangan waktu pembayaran dan alur penanganan klaim yang ditolak (mis. status khusus, notifikasi ke customer).
- Notifikasi WhatsApp otomatis (konfirmasi pesanan, pengingat bayar, pesanan siap).
- Tanggal akhir PO terjadwal (PO tutup otomatis pada waktu tertentu).
- Pengembalian dana (refund) tercatat di sistem untuk pesanan yang dibatalkan setelah dibayar.
- Riwayat aktivitas admin (siapa mengubah status/pembayaran dan kapan) dan akun admin lebih dari satu peran.
- Ganti password admin dari dalam panel, dan pembatasan percobaan login.
- Laporan lanjutan: rekap per varian, grafik penjualan, dan perhitungan HPP/laba.

## Auto-update (polling)
Data yang berubah diperbarui tanpa reload halaman, hanya bagian yang berubah:
- Customer (`pesanan-berhasil.php`, `cek-pesanan.php`): status, pembayaran, tombol Batalkan
  lewat `order-status.php` (tiap 5 detik, berhenti saat status Selesai/Dibatalkan)
- Katalog & Beranda: kuota tersisa lewat `kuota.php` (tiap 5-8 detik)
- Semua halaman customer: status PO (tombol Pesan Sekarang) lewat `kuota.php`, script ada di `customer/includes/footer.php`
- Admin: daftar pesanan, kuota, dan angka dashboard lewat `admin/api.php` (tiap 5 detik)
Polling otomatis berhenti saat tab tidak terlihat. Util bersama: `assets/js/poll.js`.

## Catatan penting

- **Kuota PO global**: batas TOTAL pcs semua pesanan dalam satu periode PO (default 100), bukan
  per varian. Kuota langsung ter-reserve saat order dibuat (status Menunggu Konfirmasi ikut
  dihitung) dan kembali jika order Dibatalkan. Konfirmasi admin TIDAK mengubah kuota.
  Saat checkout, server mengunci baris `pengaturan_po` lalu menghitung ulang kuota dari database
  (`includes/kuota.php`), jadi checkout bersamaan tidak bisa melewati batas. Periode baru dimulai
  setiap admin membuka PO. Kolom `products.stok` tidak dipakai lagi (dibiarkan di database).
- **Pendapatan** (Dashboard & Laporan): hanya order berstatus pembayaran "Lunas" dan tidak dibatalkan.
- **Status PO** (Buka/Tutup) dikontrol dari Dashboard, dibaca live oleh tombol
  "Pesan Sekarang" di navbar & Beranda customer — tidak di-hardcode. Halaman
  `pesan.php`/`katalog.php` juga menolak akses jika PO sedang Tutup.
- **QRIS masih placeholder** (kotak 🔳) di `pesanan-berhasil.php` dan
  `cek-pesanan.php` — ganti dengan gambar QRIS asli begitu diterima dari owner.
- **Konfirmasi pembayaran manual**: karena QRIS statis tidak punya callback
  otomatis, admin menandai "Lunas" secara manual lewat tombol di
  `admin/order_detail.php` setelah memverifikasi mutasi masuk.
- **Ganti nomor WhatsApp** di `config/site.php` (`WHATSAPP_NUMBER`) sebelum go-live.
- Deskripsi produk & foto masih kosong untuk sebagian besar varian — bisa diisi
  langsung lewat menu **Kelola Produk**, akan otomatis muncul di Menu & Katalog.
- Cerita "Tentang Kami" masih placeholder — ganti begitu teks asli dari owner diterima.
- Belum ada fitur ganti password admin di panel; untuk sekarang ganti manual lewat
  phpMyAdmin dengan hash bcrypt baru (`password_hash()` di PHP).


## Revisi keamanan pelanggan — catatan penting
- PIN 6 angka disimpan sebagai hash, bukan teks asli. Percobaan PIN/kode salah berulang dibatasi (5 kali, terkunci 15 menit sampai percobaan berikutnya).
- Cookie perangkat menggunakan token acak, hash token disimpan di database, bukan nomor WA, ID pelanggan, atau PIN. Ingat Saya berlaku hingga 90 hari sejak kunjungan terakhir dan diperpanjang ketika pelanggan kembali membuka halaman (bukan polling otomatis). Tanpa centang, cookie berlaku selama sesi browser dan token dibatasi maksimum 12 jam. Keluar mencabut token perangkat tersebut.
- Session PHP tetap dipakai untuk keranjang, CSRF, dan login admin. Identitas pelanggan divalidasi dengan token perangkat, bukan session lama.
- Akun lama tidak bisa diklaim dengan nomor WA saja. Masuk admin > Akses Pelanggan; buat kode aktivasi/reset hanya setelah memastikan pelanggan menguasai nomor terdaftar. Kirim ke nomor tersebut. Kode sekali pakai, berlaku 15 menit. Pelanggan meminta kode lebih dahulu lewat chat dari WhatsApp terdaftar; admin mengirim kode ke nomor yang terdaftar. Setelah kode dipakai seluruh token lama dibatalkan. Admin dapat mencari pelanggan berdasarkan nama, nomor, atau ID.
- Registrasi baru menggunakan PIN, bukan OTP WhatsApp. Kepemilikan nomor WA pelanggan baru belum diverifikasi otomatis; integrasi OTP dan rate limiting lebih luas dapat ditambahkan sebelum produksi.
- Hanya akun pemilik yang dapat membaca detail, melakukan polling, melaporkan pembayaran dan membatalkan pesanan.
- Gunakan HTTPS di produksi, ganti password admin default, pastikan SQL dump tidak bisa diakses melalui web (database/.htaccess), ganti nomor WA dan gambar QRIS placeholder dengan milik pemilik.
- ERD: customers mendapat pin_hash, pin_attempts, pin_locked_until, recovery_hash, recovery_expires_at, UNIQUE no_telp. customer_tokens baru memiliki selector (PK), validator_hash, id_customer (FK), expires_at, created_at, remember_device (TINYINT(1), default 0). Relasi customers (1) ke customer_tokens (0..N).
- Token versi awal 30 hari tetap berlaku sampai batas lama; keluar lalu masuk kembali dengan Ingat Saya untuk mendapat kebijakan 90 hari. Tidak perlu membuat ulang PIN.
- Lihat PANDUAN_REVISI.txt untuk langkah migrasi dan pengujian.
