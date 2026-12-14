# Perapian tabel dashboard — 2 Desember 2026

## Kondisi dan lingkup

Laravel13, Blade, Vite8, CSS token white/dark dan JavaScript dashboard yang sudah ada. Rekap dibangun oleh service analytics sesuai tab/filter/role. Beberapa partial bersama juga dipakai halaman lain; perubahan visual dibatasi wrapper dashboard Area/Branch. Tidak perlu perubahan query, schema, migration, environment atau dependency. Data produksi dan template tidak disentuh.

## Checklist

- [x] Periksa requirement, struktur dashboard, CSS dan kontrak interaksi/filter.
- [x] Satukan header, angka, hierarki Region/Branch dan Grand Total; pertahankan tabel ringkas yang dapat dibuka utuh.
- [x] Rapikan catatan perhitungan, mode gelap dan layar kecil; pertahankan klik angka, collapse dan empty state.
- [x] Jalankan build dan tes dashboard pada SQLite terisolasi; catat hasil dan batas verifikasi.

### Penyesuaian lanjutan: seluruh tabel lebih kecil

- [x] Kecilkan font, padding, toolbar, kolom identitas dan minimum lebar pada seluruh tabel dashboard, termasuk tabel harian, bulanan dan modal.
- [x] Pertahankan target sentuh mobile, hierarki total/Region dan seluruh perilaku.
- [x] Build ulang dan jalankan regresi dashboard/interaksi tabel.

Permintaan lanjutan dipenuhi melalui `resources/css/dashboard.css`: isi tabel12px, header11–12px, judul panel14px, padding sel umum5×8px (sebelumnya9×12), link angka2×4px, padding header panel12×14px (sebelumnya18×20). Identitas desktop160px (sebelumnya190), Total80px (sebelumnya96), rincian Branch diindent30–32px. Font dan tinggi baris diperbarui pula pada aging/jenis pekerjaan, PS harian, tabel bulanan, tindak lanjut Branch dan modal. Tombol toolbar mobile tetap40px, aksi mobile36px, kontrol Region40px; angka mobile memiliki target minimum36px. Tidak menambahkan density toggle, menyembunyikan kolom atau mengubah pagination/hitungan.

### Garis seluruh tabel dashboard

- [x] Tambahkan grid1px horizontal/vertikal dan garis luar melalui CSS scoped, termasuk header bertingkat/rowspan, isi, total dan tabel modal.
- [x] Gunakan token `--border` yang mengikuti mode terang/gelap; pertahankan ukuran ringkas, sticky dan klik angka.
- [x] `npm run build` dan `git diff --check` lulus. Perubahan hanya CSS dan dokumentasi; tidak ada perubahan logika sehingga tidak menambah/menjalankan ulang tes PHP/JavaScript. Browser QA belum dilakukan.

Table memberi garis atas/kiri; setiap sel memberi garis kanan/bawah agar tidak menggandakan garis antar-sel. Shadow identitas dan border kiri Total yang sebelumnya bertumpuk dihilangkan; shadow Total sticky tetap menjadi pemisah ketika digeser. Sel header terakhir pada baris kedua tetap mempunyai garis, termasuk saat ada rowspan di baris pertama. Ukuran/font/data tidak berubah.

## File perubahan

- `resources/css/dashboard.css`: gaya khusus dashboard, header lembut, angka tabular, nol muted, hierarki Region/Branch, total sticky pada tabel lebar, white/dark, kontrol sentuh mobile. Header teks tetap rata kiri, header angka rata kanan. Matrix progress minimum960px (awalnya1240), owner780px (awalnya1050), mapping580px, bulanan540px, harian Branch300px, tindak lanjut820px, modal760px; horizontal scroll tetap tersedia tanpa menyembunyikan kolom. Kolom tanggal PS minimum46px.
- `resources/css/app.css`: import modul CSS dashboard melalui Vite.
- `resources/views/area/dashboard.blade.php` dan `resources/views/branch/dashboard.blade.php`: wrapper pembatas gaya dashboard.
- `resources/views/components/dashboard-note.blade.php`: catatan perhitungan berupa details native, tertutup awal dan dapat dibuka dengan keyboard/tanpa JavaScript.
- `resources/views/area/progress-matrix.blade.php`: konsistensi kolom Total, catatan perhitungan ringkas.
- `resources/views/area/mapping-aging.blade.php`: header/toolbar seragam, label scroll aksesibel, atribut kategori umur untuk penekanan >28hari.
- `resources/views/area/open-transactions.blade.php`: header total/catatan perhitungan seragam.
- `resources/views/area/ps-daily-table.blade.php`: tanggal hari ini diberi penekanan sesuai kalender WIB, header total/catatan seragam; tanggal/angka/filter tetap berasal dari data yang sama.
- `resources/views/dashboard/mapping-orders.blade.php`: header total, penekanan PS dan STUCK, catatan ringkas. Angka nol tetap tampil dan dapat diklik.
- `resources/views/owner-groups/summary.blade.php`: header total dan catatan ringkas.
- `resources/views/work-orders/order-month-summary.blade.php`: catatan ringkas; grafik dan angka tidak diubah.
- `AGENTS.md` dan dokumen ini: manifest, keputusan desain dan validasi.

## Perilaku dan batas

Tidak ada perubahan SQL, controller, service, definisi PS/aging, filter, permission atau data. Tidak menambah download pada dashboard. Collapse Region, klik angka→modal→Detail, fallback tautan, serta loading/error/empty state lama tetap digunakan. Tabel pekerjaan/aging tidak memiliki batas tinggi: Buka semua tetap memperpanjang halaman agar dapat ditangkap utuh di desktop; ukuran teks12px sesuai permintaan lanjutan agar seluruh tabel lebih kecil. Pada layar kecil tabel ini minimum520px dan dapat digeser horizontal untuk menjaga keterbacaan. Tabel lain mempertahankan scroll/header/identity sticky; kolom Total terakhir ditambahkan sticky kanan pada tabel lebar. Gaya tidak menjangkau tabel Monitoring Prioritas dan Work Order di luar dashboard.

Tidak ada migration, environment, paket atau kredensial baru; tidak ada mutasi database aktual, commit/push/deploy server atau browser QA. Hasil visual375/768/1280px dan browser nyata belum diverifikasi. Tidak ada integrasi eksternal yang diuji/diklaim tersambung. Tidak ada keputusan bisnis baru yang diperlukan.

## Validasi

- `npm run build`: production build Vite lulus; server perlu menerima asset `public/build` terbaru beserta source, bukan hanya Blade.
- PHPUnit pada8 file dashboard/analytics terkait:28 tes/4.278 assertions lulus. Mencakup tab Area, Branch scope, filter, perhitungan, tautan drilldown, mapping, aging dan PS harian.
- `node --test tests/JavaScript/dashboard-tables.test.js`:9 tes lulus (collapse, modal, pagination, loading/error/retry/fallback).
- `git diff --check`: lulus.

Seluruh pemeriksaan tersebut dijalankan ulang setelah penyesuaian ukuran lanjutan:28 tes/4.278 assertions PHP dan9 tes JavaScript tetap lulus, build Vite dan diff check lulus. Perubahan lanjutan hanya pada CSS, dokumen ini dan catatan AGENTS.

Perintah tes PHP (SQLite in-memory, tidak menggunakan cache konfigurasi lokal/MySQL):

```bash
APP_CONFIG_CACHE=/private/tmp/olo-dashboard-ui-no-config.php DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php -d memory_limit=512M vendor/bin/phpunit tests/Feature/AreaDashboardTest.php tests/Feature/AreaOpenTransactionsTest.php tests/Feature/AreaOrderAgingTest.php tests/Feature/AreaDailyPsTableTest.php tests/Feature/DashboardMappingOrderTest.php tests/Feature/DashboardDrilldownTest.php tests/Feature/BranchAnalyticsTest.php tests/Feature/OwnerGroupAnalyticsTest.php
```
