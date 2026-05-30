# SPK Pemilihan Laptop Mahasiswa

Website Sistem Pendukung Keputusan pemilihan laptop untuk mahasiswa menggunakan metode SAW dan TOPSIS.

## Teknologi

- PHP Native
- MySQL
- Bootstrap 5
- Chart.js
- HTML, CSS, JavaScript

## Struktur Folder

```text
SPK/
|-- assets/
|   |-- css/style.css
|   `-- js/app.js
|-- config/database.php
|-- core/
|   |-- DecisionMethods.php
|   |-- PdfExporter.php
|   |-- helpers.php
|   `-- init.php
|-- data/
|   `-- laptop_kriteria_saw_topsis.csv
|-- docs/diagrams.md
|-- partials/
|   |-- footer.php
|   `-- header.php
|-- sql/
|   |-- database.sql
|   `-- tables.sql
|-- index.php
|-- install.php
|-- dashboard.php
|-- data_laptop.php
|-- data_kriteria.php
|-- perhitungan_saw.php
|-- perhitungan_topsis.php
|-- hasil.php
`-- export_pdf.php
```

## Kriteria

| Kode | Kriteria | Atribut | Field |
|---|---|---|---|
| C1 | Harga | Cost | `harga` |
| C2 | Rating | Benefit | `rating` |
| C3 | RAM | Benefit | `ram_gb` |
| C4 | Storage | Benefit | `storage_gb` |
| C5 | Jumlah Core CPU | Benefit | `cpu_cores` |
| C6 | GPU Type | Benefit | `gpu_type` |

Bobot default:

- Harga: 0.30
- Rating: 0.15
- RAM: 0.15
- Storage: 0.15
- Jumlah Core CPU: 0.15
- GPU Type: 0.10

Bobot akan dinormalisasi otomatis saat perhitungan.

## Menjalankan di Lokal

1. Pastikan MySQL aktif.
2. Sesuaikan koneksi di `config/database.php`.
3. Jalankan server PHP:

```bash
php -S localhost:8000
```

4. Buka:

```text
http://localhost:8000/install.php
```

5. Klik **Install database & import dataset**.
6. Buka dashboard:

```text
http://localhost:8000/dashboard.php
```

## Deploy ke Hostinger

1. Upload semua file project ke folder `public_html` atau subfolder domain kamu.
2. Buka hPanel Hostinger, masuk ke **Databases -> MySQL Databases**.
3. Buat database dan user database baru.
4. Catat detail berikut dari Hostinger:
   - MySQL host
   - Database name
   - Database username
   - Database password
5. Edit `config/database.php` sesuai data Hostinger. Contoh:

```php
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'u123456789_spk_laptop';
const DB_USER = 'u123456789_spk_user';
const DB_PASS = 'password_database_hostinger';
```

6. Buka `https://domain-kamu.com/install.php`.
7. Klik **Install database & import dataset**.
8. Setelah berhasil, hapus atau rename `install.php` agar tidak bisa dijalankan ulang oleh orang lain.

Catatan penting:

- Jangan pakai `root` di Hostinger. User `root` hanya untuk lokal.
- Nama database dan username di Hostinger biasanya punya prefix seperti `u123456789_`.
- Jika `localhost` tidak cocok, gunakan nilai **MySQL Host** dari hPanel.
- `install.php` di hosting tidak membuat database baru. Database harus dibuat dulu dari hPanel.

## Alternatif Import Manual

1. Import `sql/tables.sql` lewat phpMyAdmin Hostinger.
2. Buka `data_laptop.php`.
3. Klik **Import dataset bawaan** atau upload CSV sendiri.

## Alur Metode SAW

1. Ambil matriks keputusan dari data laptop.
2. Normalisasi tiap kriteria:
   - Benefit: `Rij = Xij / Max(Xij)`
   - Cost: `Rij = Min(Xij) / Xij`
3. Normalisasi bobot kriteria.
4. Hitung nilai preferensi: `Vi = sum(Wj x Rij)`.
5. Urutkan nilai `Vi` terbesar sebagai ranking terbaik.

## Alur Metode TOPSIS

1. Ambil matriks keputusan dari data laptop.
2. Normalisasi vektor: `Rij = Xij / sqrt(sum(Xij^2))`.
3. Hitung matriks ternormalisasi terbobot: `Yij = Wj x Rij`.
4. Tentukan solusi ideal positif dan negatif:
   - Benefit: `A+ = max(Yij)`, `A- = min(Yij)`
   - Cost: `A+ = min(Yij)`, `A- = max(Yij)`
5. Hitung jarak ke solusi ideal positif `D+`.
6. Hitung jarak ke solusi ideal negatif `D-`.
7. Hitung preferensi: `Vi = D- / (D+ + D-)`.
8. Urutkan nilai `Vi` terbesar sebagai ranking terbaik.

## Fitur

- Landing page modern.
- Dashboard admin dengan statistik dan grafik.
- CRUD data laptop.
- CRUD kriteria dan bobot.
- Upload CSV dataset laptop.
- Perhitungan SAW lengkap.
- Perhitungan TOPSIS lengkap.
- Halaman hasil ranking dan perbandingan SAW vs TOPSIS.
- Export PDF hasil rekomendasi.
- Search dan pagination tabel.
- Responsive design.
- Dark mode modern UI.

## Format CSV

Header wajib:

```csv
Brand,Model,C1_Harga,C2_Rating,C3_RAM_GB,C4_Storage_GB,C5_NumCores,C6_GPU_Type
```

Contoh:

```csv
tecno,Tecno Megabook T1 Laptop (11th Gen Core i3/ 8GB/ 512GB SSD/ Win11 Home),23990,63,8,512,2,1
```

## Diagram

Lihat dokumentasi lengkap di `docs/diagrams.md`.
