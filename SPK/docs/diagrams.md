# Dokumentasi Diagram SPK Laptop

## ERD Database

```mermaid
erDiagram
    laptops {
        int id PK
        varchar brand
        varchar model
        decimal harga
        decimal rating
        int ram_gb
        int storage_gb
        int cpu_cores
        tinyint gpu_type
        timestamp created_at
        timestamp updated_at
    }

    criteria {
        int id PK
        varchar code UK
        varchar name
        varchar field_key
        enum attribute
        decimal weight
        int sort_order
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }

    laptops ||--o{ criteria : "dibaca oleh engine perhitungan"
```

## Flowchart Sistem

```mermaid
flowchart TD
    A["Mulai"] --> B["Admin import atau input data laptop"]
    B --> C["Admin atur kriteria dan bobot"]
    C --> D{"Pilih metode"}
    D --> E["Proses SAW"]
    D --> F["Proses TOPSIS"]
    E --> G["Ranking SAW"]
    F --> H["Ranking TOPSIS"]
    G --> I["Perbandingan hasil"]
    H --> I
    I --> J["Export PDF rekomendasi"]
    J --> K["Selesai"]
```

## Use Case Diagram

```mermaid
flowchart LR
    Admin["Admin"] --> UC1["Kelola data laptop"]
    Admin --> UC2["Upload CSV dataset"]
    Admin --> UC3["Kelola kriteria"]
    Admin --> UC4["Input bobot kriteria"]
    Admin --> UC5["Proses SAW"]
    Admin --> UC6["Proses TOPSIS"]
    Admin --> UC7["Lihat hasil ranking"]
    Admin --> UC8["Export PDF"]
    Mahasiswa["Mahasiswa"] --> UC7
    Mahasiswa --> UC9["Melihat rekomendasi laptop terbaik"]
```

## DFD Level 0

```mermaid
flowchart TD
    Admin["Admin"] -->|Data laptop, kriteria, bobot| P["Sistem SPK Laptop"]
    P -->|Simpan data laptop| D1[("D1: Laptops")]
    P -->|Simpan kriteria| D2[("D2: Criteria")]
    D1 -->|Matriks keputusan| P
    D2 -->|Bobot dan atribut| P
    P -->|Ranking SAW, TOPSIS, PDF| User["Mahasiswa/Admin"]
```

## DFD Level 1

```mermaid
flowchart TD
    A["Admin"] --> P1["1. Kelola Dataset Laptop"]
    A --> P2["2. Kelola Kriteria dan Bobot"]
    P1 --> D1[("Laptops")]
    P2 --> D2[("Criteria")]
    D1 --> P3["3. Hitung SAW"]
    D2 --> P3
    D1 --> P4["4. Hitung TOPSIS"]
    D2 --> P4
    P3 --> P5["5. Komparasi Ranking"]
    P4 --> P5
    P5 --> P6["6. Export PDF"]
    P5 --> U["Mahasiswa/Admin"]
    P6 --> U
```

## Ringkasan Alur Data

1. Data laptop masuk melalui form CRUD atau upload CSV.
2. Data kriteria menyimpan nama, field data, atribut benefit/cost, dan bobot.
3. Engine SAW/TOPSIS membaca tabel `laptops` dan `criteria`.
4. Hasil ranking dihitung realtime, sehingga perubahan bobot langsung memengaruhi rekomendasi.
5. Halaman `hasil.php` menggabungkan ranking SAW dan TOPSIS berdasarkan rata-rata ranking.
