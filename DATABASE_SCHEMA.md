# Restaurant POS System - Database Schema

## Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ SESI_LACI_KASIR : manages
    USERS {
        int id PK
        string name
        string email UK
        string password
        enum role
        timestamp created_at
        timestamp updated_at
    }

    KATEGORI ||--o{ MENU : contains
    KATEGORI {
        int id PK
        string nama_kategori
        timestamp created_at
        timestamp updated_at
    }

    MENU {
        int id PK
        int kategori_id FK
        string nama_menu
        int harga
        int stok
        enum status
        string gambar
        timestamp created_at
        timestamp updated_at
    }

    RESTAURANT_TABLES {
        int id PK
        int nomor_meja
        enum status
        string qr_url
        timestamp created_at
        timestamp updated_at
    }

    SESI_LACI_KASIR ||--o{ PESANAN : tracks
    SESI_LACI_KASIR {
        int id PK
        int user_id FK
        string nama_kasir
        int modal_awal
        int total_penjualan_tunai
        int total_penjualan_qris
        int total_penjualan
        int total_kas_masuk
        int total_kas_keluar
        int estimasi_saldo_akhir
        int saldo_akhir_aktual
        int selisih
        enum status
        timestamp waktu_buka
        timestamp waktu_tutup
        timestamp created_at
        timestamp updated_at
    }

    PESANAN ||--o{ DETAIL_PESANAN : contains
    PESANAN ||--|| PEMBAYARAN : has
    PESANAN {
        int id PK
        int sesi_laci_kasir_id FK
        string nama_pelanggan
        int nomor_meja
        enum sumber_pesanan
        enum jenis_pesanan
        enum status_penyajian
        int total_harga
        int persen_diskon
        int nominal_diskon
        int total_akhir
        enum status_pembayaran
        text alasan_pembatalan
        string dibatalkan_oleh
        timestamp waktu_dibatalkan
        timestamp created_at
        timestamp updated_at
    }

    DETAIL_PESANAN }o--|| MENU : uses
    DETAIL_PESANAN {
        int id PK
        int pesanan_id FK
        int menu_id FK
        int jumlah
        int subtotal
        string catatan
        timestamp created_at
        timestamp updated_at
    }

    PEMBAYARAN {
        int id PK
        int pesanan_id FK
        enum metode_pembayaran
        string transaksi_id
        string jenis_pembayaran
        int jumlah_kotor
        enum status_pembayaran
        timestamp waktu_pembayaran
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel Deskripsi

| Tabel | Deskripsi | Fungsi |
|-------|-----------|--------|
| **users** | Pengguna sistem | Admin, Owner, Kasir, Customer |
| **kategori** | Kategori menu | Makanan, Minuman, Dessert, dll |
| **menu** | Produk menu | Dengan harga, stok, gambar |
| **restaurant_tables** | Meja di restoran | Status available/occupied |
| **sesi_laci_kasir** | Sesi pembukaan kasir | Modal, penjualan, saldo |
| **pesanan** | Order dari customer/kasir | Status pesanan & pembayaran |
| **detail_pesanan** | Item dalam pesanan | Qty, subtotal per item |
| **pembayaran** | Transaksi pembayaran | Cash/Midtrans, status |

## Enum Values

### users.role
- admin
- owner
- kasir
- customer

### menu.status
- available
- unavailable

### restaurant_tables.status
- available
- occupied

### sesi_laci_kasir.status
- open
- closed

### pesanan.sumber_pesanan
- kasir
- customer

### pesanan.jenis_pesanan
- makan_tempat
- bungkus

### pesanan.status_penyajian
- pending
- preparing
- ready
- served

### pesanan.status_pembayaran
- pending
- lunas
- dicancel
- refunded

### pembayaran.metode_pembayaran
- cash
- midtrans

### pembayaran.status_pembayaran
- pending
- success
- failed
- settlement
- challenge
- denied
- expired
- cancelled
- refunded
