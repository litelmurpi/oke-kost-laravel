# OkeKost — Laravel 13 + MySQL + Blade + Tailwind CSS

Implementasi ulang (*rewrite*) aplikasi **SIM-KOS / OkeKost** dari prototipe client-only React (`koskita-app`) ke stack resmi berbasis server **Laravel 13**, **MySQL / MariaDB** (17 tabel 3NF), **Blade + Tailwind CSS 4 + Alpine.js**, dan **dompdf** untuk kuitansi digital PDF.

## Persyaratan

- PHP `>= 8.3` (ekstensi: `pdo_mysql`, `mbstring`, `gd`, `xml`, `bcmath`, `fileinfo`)
- Composer `>= 2.x`
- Node.js `>= 22` & npm
- MySQL 8.0 / MariaDB 10.11+

## Menjalankan Secara Lokal

```bash
composer install
npm install
npm run build
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000` di peramban.

Untuk menjalankan pengujian otomatis (database `okekost_test` di `.env.testing`):

```bash
php artisan test
./vendor/bin/pint --test
```

## Akun Demo (`OKEKOST_DEMO=true`)

Semua sandi akun demo: `demo123`.

| Akun | Peran | Skenario |
|---|---|---|
| `ratna@okekost.id` | Pemilik (`/p`) | Wisma Seturan (28 kamar, denda Rp10.000/hari, deposit, meter kWh, pengingat H-7) |
| `condro@okekost.id` | Pemilik (`/p`) | Kos Putra 43B (mitra studi kasus: 7 kamar, tanpa denda & deposit, iuran pemuda RT, pengingat H-14) |
| `dimas@okekost.id` | Penghuni (`/h`) | Kamar 03 Wisma Seturan (tagihan jatuh tempo besok) |
| `admin@okekost.id` | Admin (`/admin`) | Manajemen 10 pemilik & paket langganan SaaS (Starter/Growth/Pro) |

**Panel Demo** tersedia di sisi kanan layar desktop (atau di menu *Lainnya* / *Akun* pada layar ponsel) untuk memajukan tanggal simulasi (`+1 hari`, `+7 hari`, `+1 bulan`), berpindah akun cepat, dan mereset data demo.

## Fitur Utama (`OKE-001` – `OKE-011`)

1. **Autentikasi & RBAC Multi-Peran** (`/masuk`, `/daftar`, `/aktivasi`, `/p`, `/h`, `/admin`) — Bcrypt cost 10, throttling login maksimal 5 kali gagal, proteksi IDOR berbasis Policy.
2. **Properti & Papan Kamar** (`/p/properti`, `/p/kamar`) — multi-properti, status kamar `vacant`/`occupied`/`maintenance`, iuran rutin & biaya tambahan kamar.
3. **Penghuni, Arsip KTP, Check-In & Kode Aktivasi 8-Karakter** (`/p/kamar/{room}/check-in`) — wizard 3 langkah, unggah arsip KTP JPG/PNG/PDF maksimal 2 MB di penyimpanan privat.
4. **Pencatatan Meter Listrik** (`/p/meter`) — validasi `current >= previous`, otomatis masuk tagihan berjalan/berikutnya.
5. **Tagihan Berulang Otomatis (`billing:run`) & Pengingat H-N** — jatuh tempo mengikuti `start_date`, siklus 1/3/6 bulan, idempoten.
6. **Unggah Bukti Bayar & Verifikasi Manual** (`/h/tagihan/{id}/bayar`, `/p/verifikasi`) — *Hapuskan denda*, *Tandai lunas* (dengan *Undo* 60 detik di toast), *Tolak* dengan alasan, dan *Catat bayar tunai*.
7. **Kuitansi PDF & Buku Kas Otomatis** (`/p/tagihan/{id}/kuitansi.pdf`, `/p/kas`) — pendapatan sewa/iuran/listrik/denda dipisah dari mutasi deposit.
8. **Tiket Keluhan Fasilitas** (`/h/keluhan`, `/p/keluhan`) — kategori, lampiran foto privat, percakapan dua arah, dan transisi status (`new` → `in_progress` → `done`).
9. **Check-Out & Rekonsiliasi Deposit** (`/p/kamar/{room}/check-out`) — potongan kerusakan, pelunasan tunggakan dari deposit, pembatalan tagihan masa depan.
10. **Laporan & Langganan SaaS** (`/p/laporan`, `/p/langganan`, `/admin`) — paket berdasarkan kapasitas kamar, tagihan per kamar terisi.
