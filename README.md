# Skincare Stock Manager — LocalStack Edition

Aplikasi web PHP untuk mengelola **stok gudang produk skincare** (via S3) dan
**cabang toko** (via EC2), lewat satu dashboard. Modifikasi dari project
"AWS Console Manager" untuk Tugas Besar (Individu), sekarang bertema
manajemen stok & penjualan skincare.

Versi ini jalan melawan **[LocalStack](https://localstack.cloud)** — emulator
AWS yang jalan lokal lewat Docker. Tidak perlu akun AWS asli, tidak perlu
Access Key/Secret Key sungguhan, dan **tidak ada form login** — app langsung
connect otomatis ke LocalStack pakai dummy credentials (`test`/`test`).

## 1. Persyaratan

- PHP 8.0+ dengan ekstensi `curl`, `json`, `mbstring`, `simplexml`
- Composer
- Docker + Docker Compose (untuk menjalankan LocalStack)

## 2. Jalankan LocalStack

```bash
docker compose up -d
```

Cek sudah jalan dengan `docker ps` (harus ada container `localstack`), atau
`curl http://localhost:4566/_localstack/health`.

## 3. Instalasi & jalankan app

```bash
composer install
php -S localhost:8000
```

Buka `http://localhost:8000` di browser — langsung masuk ke Dashboard.

## 4. Konsep Data

Tidak ada database — semua data disimpan sebagai object di S3 (via
LocalStack), supaya tetap relevan dengan tugas besar aslinya:

- **Gudang** = S3 bucket. Satu gudang biasanya mewakili satu kategori
  produk (mis. `gudang-serum`, `gudang-sunscreen`).
- **Produk** = satu object JSON di dalam gudang (Key `<slug-nama>.json`)
  berisi `nama`, `kategori`, `harga`, `stok`, `terjual`, `deskripsi`.
- **Riwayat penjualan** = object khusus `_riwayat_penjualan.json` di tiap
  gudang, berupa array transaksi yang bertambah tiap kali ada penjualan
  dicatat.
- **Cabang toko** = EC2 instance. Start/Stop/Reboot merepresentasikan
  buka/tutup sementara/restart operasional cabang; Resize = upgrade skala
  cabang; Tag = label cabang; CloudWatch = grafik traffic/beban aktivitas
  cabang.

## 5. Fitur

**Gudang & Stok (S3)**
- Buat/hapus gudang (kategori produk)
- Tambah produk baru (nama, kategori, harga, stok awal)
- **Restock** — tambah stok saat ada barang masuk
- **Catat Jual** — kurangi stok, tambah hitungan terjual, otomatis tercatat
  di riwayat penjualan (jumlah, harga saat itu, total, waktu)
- Riwayat penjualan per gudang: total unit terjual & total omzet
- Peringatan **stok menipis** (≤ 5 unit) di halaman gudang maupun dashboard
- Toggle visibilitas: **Katalog Publik** (untuk katalog online) vs Internal

**Cabang Toko (EC2)**
- List cabang beserta status (buka/tutup sementara/dll)
- Buka cabang baru
- Buka / Tutup sementara / Restart operasional / Tutup permanen
- Upgrade kapasitas cabang (saat cabang tutup sementara)
- Kelola label cabang
- Traffic/beban aktivitas cabang (CloudWatch, 3 jam terakhir)

**Dashboard**
- Total produk, total stok, total unit terjual, total omzet
- Total gudang, total cabang, cabang buka/tutup
- Daftar produk yang stoknya menipis, dengan tombol restock cepat

## 6. Struktur Proyek

```
skincare-manager/
├── index.php, dashboard.php
├── s3/            (gudang, produk, stok, riwayat penjualan, katalog online)
├── ec2/           (cabang toko: buka/tutup, upgrade, label, monitoring)
├── includes/      (aws_clients.php = konfigurasi LocalStack,
│                   produk.php = helper produk & riwayat penjualan,
│                   layout partials)
├── assets/        (css, js)
├── docker-compose.yml
└── composer.json
```

## 7. Catatan

- Ini mode development/demo lokal — dummy credentials (`test`/`test`) memang
  disengaja dan aman karena tidak menyentuh AWS asli sama sekali.
- **EC2 & CloudWatch di LocalStack (edisi gratis) fiturnya terbatas** —
  cabang yang dibuat cuma simulasi (state, tag, describe berfungsi normal),
  dan grafik traffic mungkin kosong/flat kalau LocalStack tidak
  menghasilkan data metrik nyata.
- Data LocalStack tersimpan di folder `localstack-data/` dan akan hilang
  kalau folder itu dihapus/container di-reset dengan `docker compose down -v`.
- Kalau nanti project ini dipakai melawan AWS sungguhan, kembalikan mekanisme
  login + credentials asli, dan jalankan di atas HTTPS.
