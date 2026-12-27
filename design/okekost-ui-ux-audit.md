# Audit UI/UX OkeKost

27 Desember 2026 · Branch `litelmurpi/master-update` · Commit `c44cd40`

**Perbaikan pertama ada di verifikasi pembayaran.** Pemilik bisa menandai tagihan lunas saat layar masih menunjukkan kekurangan Rp10.000. Setelah itu, prioritaskan akses keyboard pada dialog, pemulihan kesalahan pada formulir, dan keterbacaan teks status.

[Buka laporan visual yang dapat diedit di FigCraft](okekost-ui-ux-audit.figcraft)

## Cakupan dan metode

Audit menggunakan Chrome melalui Playwright dengan akun tamu, Ratna sebagai pemilik Wisma Seturan, Dimas sebagai penghuni, dan admin. Saya membuka 29 URL di enam ukuran viewport, dengan total 174 kunjungan. Pemindaian axe-core mencakup 32 kombinasi halaman dan viewport. Pemeriksaan kontras tambahan mencakup empat palet dan dua mode pada halaman Kamar dan Tagihan penghuni. Acuan aksesibilitas yang digunakan adalah [WCAG 2.2 tingkat AA](https://www.w3.org/TR/WCAG22/).

| Perangkat | Viewport | Fokus pemeriksaan |
|---|---|---|
| Ponsel | 320 × 740 dan 390 × 844 | Filter, keterbacaan, formulir, unggah bukti bayar, navigasi bawah |
| Tablet | 768 × 1024 dan 1024 × 768 | Peralihan dock bawah ke dock kiri, reflow, pengelompokan konten |
| Desktop | 1440 × 900 dan 1920 × 1080 | Orientasi navigasi, data padat, dialog, keyboard |

## Temuan dan keputusan perbaikan

**P0** menandai risiko langsung pada status keuangan. **P1** menandai hambatan pada tugas inti atau aksesibilitas. **P2** menandai friksi yang memiliki jalur alternatif.

### 01 · P0 · Pembayaran kurang bisa ditandai lunas

Pada `/p/verifikasi`, buka bukti kamar 07. Layar menampilkan **Kurang Rp10.000**. Dengan opsi penghapusan denda tetap mati, klik **Tandai lunas**. Aplikasi menampilkan **Kamar 07 lunas**. Persetujuan kemudian berhasil saya batalkan dari notifikasi.

Pemilik bisa menutup tagihan dengan saldo yang masih kurang. Tampilkan total tagihan, jumlah diterima, dan saldo tersisa di dekat tombol. Terapkan aturan yang sama di server. Jika bisnis mengizinkan penghapusan atau persetujuan khusus, minta tindakan terpisah yang menunjukkan saldo dan alasan. Uji bahwa pembayaran kurang tetap terbuka kecuali pengguna menyelesaikan tindakan khusus yang sah. [Tampilan verifikasi](../resources/views/owner/verify.blade.php#L70) · [Persetujuan pembayaran](../app/Services/PaymentService.php#L72)

### 02 · P1 · Fokus keyboard tertinggal di belakang dialog

Pada `/p/verifikasi`, fokuskan **Tolak** dan tekan Enter. Saat dialog terbuka, fokus masih di tombol **Tolak** di belakang dialog. Tab berikutnya mencapai **Tandai lunas**, sementara dialog penolakan masih terbuka. Escape juga tidak menutupnya. Dialog **Ubah paket** memiliki gejala fokus awal dan Escape yang sama.

Pengguna keyboard bisa mengaktifkan tindakan yang bertentangan dengan dialog yang sedang terlihat. Pindahkan fokus ke dialog ketika dibuka, jadikan latar inert, pertahankan loop Tab di dalam dialog, dan kembalikan fokus ke pemicu setelah tutup. Beri dialog nama dari judulnya. Uji Enter, Tab, Shift+Tab, dan Escape. [Dialog verifikasi](../resources/views/owner/verify.blade.php#L137) · [Pola dialog modal W3C](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/)

### 03 · P1 · Kesalahan edit paket menutup formulir

Pada `/admin/paket`, ubah nilai **Dari kamar** pada paket Starter menjadi `2`, lalu simpan. Server menampilkan pesan “Paket terkecil harus mulai dari 1 kamar”, tetapi dialog tertutup. Saat membuka ulang, nilai yang tampil berasal dari paket tersimpan. Saya juga melihat galat JavaScript saat halaman dimuat di keenam viewport dan tiga input angka di dialog tanpa label yang terasosiasi. Dialog bisa dibuka kembali setelah menggunakan **Batal**.

Pertahankan dialog, nilai sementara, dan posisi pengguna ketika validasi gagal. Kaitkan setiap label dengan `id` input dan render form hanya ketika paket yang sedang diedit tersedia. Uji simpan, validasi gagal, batal, dan buka lagi tanpa galat JavaScript. [Form paket](../resources/views/admin/plans/index.blade.php#L47)

### 04 · P1 · Kontras teks status dan petunjuk terlalu rendah

Pada 390 dan 1440 px, axe menandai teks kecil pada Kamar, Tagihan, Verifikasi, Laporan, Riwayat, dan halaman admin. Contoh pada formulir bayar adalah **3,98:1** untuk kode tagihan. Teks abu-abu pada beberapa layar berasio **4,46:1**. Pada Pastel gelap, kartu tagihan juga memuat teks kecil dengan kontras **4,44:1**. Ambang untuk teks normal adalah **4,5:1**.

Perbaiki token teks sekunder dan latar kartu bersama-sama. Ukur warna setelah transparansi dan lapisan kaca dikomposisikan. Uji lagi delapan kombinasi tema dan palet, termasuk badge, petunjuk file, teks pada kartu status, dan label grafik. [Kontras minimum WCAG](https://www.w3.org/TR/WCAG22/#contrast-minimum)

### 05 · P1 · Pesan kesalahan belum terhubung ke input

Pada `/masuk`, kata sandi salah menghasilkan pesan dalam bahasa Indonesia dan mempertahankan email. Fokus kembali ke `BODY` dan input email tidak merujuk ke pesan melalui `aria-describedby`. Komponen field juga menampilkan hint file sebagai paragraf tanpa relasi ke input. Pada `/h/tagihan/129/bayar`, unggah TXT mengembalikan pesan jenis file yang benar dan pengunggahan PNG berikutnya berhasil. Pengguna harus memilih file lagi setelah halaman dimuat ulang.

Hubungkan input ke hint dan pesan kesalahan, tandai field yang perlu dikoreksi, dan fokuskan ringkasan kesalahan atau input pertama yang salah. Tampilkan jenis dan ukuran file di dekat pemilih file, validasi sebelum unggah, serta beri tahu secara eksplisit jika file harus dipilih ulang. [Komponen field](../resources/views/components/field.blade.php#L3) · [Identifikasi kesalahan WCAG](https://www.w3.org/TR/WCAG22/#error-identification)

### 06 · P2 · Filter Kamar sulit ditemukan di ponsel sempit

Pada `/p/kamar` dengan lebar 320 px, baris filter memiliki ruang terlihat **280 px** untuk isi **414 px**. Filter **Perbaikan** mulai sekitar **298 px** dari tepi area filter dan hanya terlihat setelah menggeser baris. Pada 390 px, sebagian labelnya terlihat. Pencarian nama **Dimas** berhasil menemukan kamarnya.

Gunakan filter yang membungkus ke baris berikutnya atau menu filter dengan status aktif yang selalu terlihat. Pastikan semua status dapat ditemukan pada lebar 320 px dan fokus otomatis menggulir opsi yang dipilih ke area terlihat. [Komponen filter](../resources/views/components/segmented.blade.php#L7)

### 07 · P2 · Navigasi desktop kehilangan label tetap

Pada 768 px, dock tampil di bawah dengan label. Mulai 1024 px, dock berpindah ke kiri dan label lima tujuan pemilik muncul saat hover atau fokus. Ikon dan tooltip berfungsi sebagai petunjuk, tetapi pengguna baru perlu berhenti di setiap ikon untuk mempelajari tujuan. Tugas seperti Meter, Laporan, dan Kas ditemukan melalui **Lainnya**.

Pada desktop, sediakan label tetap atau sidebar yang dapat diperluas dan ingat pilihannya. Pada tablet, uji apakah label serta target sentuh tetap mudah digunakan setelah orientasi berubah. Di ponsel, pertahankan tab utama dan beri nama yang menjelaskan isi **Lainnya** jika pengujian pengguna menunjukkan kebingungan. [Komponen dock](../resources/views/components/tab-bar.blade.php#L35)

### 08 · P1 · Nama aksesibel berbeda dari teks visual

Pemindaian pada `/p` dan `/h` menemukan kontrol dengan `aria-label` yang menggantikan teks visual. Contoh pada `/h` adalah tautan pada kartu tagihan dengan nama aksesibel berbasis kode invoice. Komponen nominal juga memberi `aria-label` pada `span` generik dan ditandai oleh axe. Ini dapat mempersulit kontrol suara dan pembacaan nominal melalui teknologi bantu.

Awali nama aksesibel dengan teks yang terlihat dan tambahkan konteks seperlunya. Untuk rupiah, tampilkan satu frasa yang utuh dalam pohon aksesibilitas, lalu cek pembacaan dengan pembaca layar. [Tautan tagihan](../resources/views/tenant/home.blade.php#L161) · [Komponen nominal](../resources/views/components/money.blade.php#L15) · [Label in Name WCAG](https://www.w3.org/TR/WCAG22/#label-in-name)

### 09 · P2 · Pemulihan akun bergantung pada pesan sementara

Tombol **Lupa kata sandi?** memberi arahan melalui toast. Penghuni diarahkan ke pemilik dan pemilik ke admin. Pengguna yang belum tahu kontak yang relevan belum mendapat tindakan lanjutan dari pesan tersebut.

Tampilkan petunjuk pemulihan dalam konten yang bisa dibaca kembali. Gunakan langkah dan kontak yang sesuai dengan peran jika data kontak tersedia. [Halaman masuk](../resources/views/auth/login.blade.php#L54)

### 10 · P1 · Dasbor memakai angka yang sama untuk konteks berbeda

Pada dasbor Ratna, kartu **Perlu Tindakan** berisi 5 item dan cincin **79%**, padahal 79% adalah tingkat hunian. Kartu **Tagihan Telat** menampilkan **14 perlu dicek**, sementara daftar tindakan menyebut **4 bukti bayar perlu dicek** serta **40 tagihan lewat jatuh tempo**. Kartu dan daftar memakai cakupan waktu serta tahap proses yang berbeda, tetapi labelnya kurang membedakan keduanya.

Tampilkan periode dan cakupan setiap metrik, misalnya **14 telat bulan ini** dan **40 telat semua periode**. Gunakan **perlu dicek** khusus untuk antrean verifikasi dan letakkan cincin hunian hanya pada bagian hunian. Cocokkan angka dan filter tujuan ketika kartu ditekan. [Kartu KPI pemilik](../resources/views/owner/home.blade.php#L145)

### 11 · P2 · Wizard check-in membiarkan pengguna maju sebelum data wajib terisi

Pada check-in kamar 02 yang kosong, klik **Lanjut** tanpa nama atau nomor HP. Form berpindah ke langkah Kontrak. Setelah kembali, saya mengisi kedua kolom, menuntaskan wizard, dan melihat kode aktivasi pada detail kamar.

Validasi data wajib saat pengguna menekan **Lanjut**, fokuskan kolom pertama yang perlu diisi, dan tandai langkah aktif di pohon aksesibilitas. Pertahankan isian ketika pengguna bolak-balik antar langkah. [Wizard check-in](../resources/views/owner/rooms/check-in.blade.php#L127)

## Alur yang berhasil diverifikasi

| Alur | Hasil |
|---|---|
| Onboarding pemilik | Pendaftaran mengarah ke **Tambah properti**. Halaman kosong menjelaskan manfaat menambah properti dan menyediakan satu tindakan utama. |
| Aktivasi penghuni | Kode dan nomor HP yang cocok mengarahkan penghuni ke dasbor tagihan. |
| Pengelolaan kamar | Pencarian berdasarkan nama penghuni menemukan kartu terkait. Check-in kamar kosong menghasilkan kode aktivasi. |
| Pembayaran penghuni dan verifikasi pemilik | Salin rekening → unggah bukti → status menunggu → pemilik menolak → alasan terlihat → kirim ulang → disetujui → kuitansi PDF terbuka. |
| Keluhan | Penghuni mengirim laporan dan pemilik dapat membukanya dari daftar keluhan. |
| Responsivitas dasar | Seluruh kunjungan memperoleh respons akhir HTTP 200 tanpa overflow pada dokumen. Periksa juga overflow di dalam komponen, seperti filter Kamar. |

## Urutan pengerjaan dan pengujian ulang

1. **Amankan transisi pembayaran.** Uji jumlah sesuai, kurang, lebih, denda dihapus, ditolak, kirim ulang, dan batal persetujuan. Cocokkan status yang ditampilkan kepada kedua peran.
2. **Perbaiki dialog, formulir, dan kontras.** Uji dengan keyboard dari awal sampai akhir, dialog edit dengan nilai tidak valid, pesan unggah, dan seluruh kombinasi palet serta mode. Ulangi pemindaian axe pada halaman yang sama.
3. **Rapikan navigasi antarukuran.** Uji filter di 320 px, pill status dengan teks panjang, serta dock pada 768 dan 1024 px. Uji kembali saat zoom tinggi, perangkat disentuh, dan orientasi berubah.

Audit dilakukan pada data demo di database SQLite terisolasi. Pemeriksaan perangkat menggunakan emulasi Chrome dan pohon aksesibilitas melalui axe. Pengujian berikutnya perlu mencakup perangkat iOS dan Android fisik, VoiceOver dan TalkBack, transaksi operasional lengkap seperti check-out, serta jaringan dan performa produksi. Hasil pemindaian ini merupakan sampel, sehingga kesesuaian WCAG aplikasi secara menyeluruh masih perlu diverifikasi.
