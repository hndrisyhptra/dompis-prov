# Monitoring Work Order IndiHome

Menu Work Orders memisahkan WIBS dan IndiHome. WIBS memakai tabel dan alur yang sudah ada. IndiHome memakai tabel `indihome_work_orders` untuk data sumber serta `indihome_sync_runs` untuk riwayat sinkronisasi. Modul IndiHome memerlukan login dan hanya menampilkan data untuk monitoring. Pengguna Branch mengikuti penugasan Branch aktif. Pengguna Area dapat memeriksa order yang belum ditugaskan.

## Kontrak Google Sheets

Baris 1 memuat seluruh 38 header berikut. Mapper mengenali nama header, sehingga posisi boleh berubah di dalam A:AL.

```text
NO	WONUM	CRMORDERTYPE	REGIONAL LAMA	DATEL BARU	STO	SCORDERNO	PACKAGE_NAME	SERVICENUM	NCLI	FLAG_ORDER	CUSTOMER_NAME	CUSTOMER_ADDRESS	NO_HP	LATITUDE_INS	LONGITUDE_INS	DATECREATED	TGL_MANJA	KETERANGAN_PI	FLAG_WSA	STATUS_TASK	TGL_PI_AWAL	TGL_PI_AKHIR	AMCREW	PRODUCT	TGL_FALLOUT_AKHIR	CHIEF_CODE	CHIEF_NAME	STATUS	STATUSDATE	ERRORCODE_AKHIR	SUBERRORCODE_AKHIR	ENGINEERMEMO_AKHIR	OWNERGROUP	MEASUREMENT	ODP_NAME	CATATAN_TEKNISI	TIKET_ID
```

`WONUM` menjadi kunci unik, dengan nol depan dan kapitalisasi dipertahankan. Set WONUM, SCORDERNO, SERVICENUM, NCLI, NO_HP dan ID lain sebagai teks di Sheet. Tanggal dan status disimpan mengikuti nilai tampilan sumber sampai format tanggal dan definisi metrik disepakati. Seluruh kemunculan WONUM duplikat dilewati. Data yang sudah ada tetap disimpan jika tidak muncul pada sinkronisasi berikutnya. DATEL BARU dan STO dicocokkan memakai resolver Branch yang sudah ada. Nama, alamat, nomor pelanggan, koordinat, dan catatan yang dapat memuat data pribadi disimpan terenkripsi dan tidak dipilih oleh query halaman monitoring.

## Aktivasi

1. Terapkan migrasi `2026_12_22_000027_create_indihome_monitoring_tables` melalui mekanisme deploy yang memiliki izin CREATE.
2. Isi `INDIHOME_SPREADSHEET_ID` dengan ID atau URL Google Sheets dan `INDIHOME_SHEET_NAME` dengan nama tab sumber. Nilai `gid` saja tidak cukup. Gunakan `GOOGLE_APPLICATION_CREDENTIALS` yang sudah dipakai aplikasi dan berikan akses Viewer pada file tersebut. Pembacaan IndiHome meminta token dengan scope baca-saja.
3. Muat ulang konfigurasi Laravel serta worker antrean. Dari **Work Orders IndiHome**, Superadmin, Admin Area, atau HD Area dapat memilih **Sync Data**.
4. Aktifkan `INDIHOME_AUTO_SYNC=true` untuk menjadwalkan sinkronisasi setiap 60 menit, pada menit 00, apabila scheduler dan worker aktif.

Setelah perubahan `.env` server, jalankan `php artisan config:cache` dan `php artisan queue:restart` dari direktori rilis yang dipakai worker. Pastikan Supervisor atau systemd menjalankan kembali worker antrean. Jika job berikutnya tetap membaca konfigurasi lama, periksa direktori kerja dan environment pengelola worker.

Tombol **Sync History** membuka modal berisi delapan sinkronisasi terbaru. Kolom **Trigger** menampilkan **Manual** untuk permintaan dari tombol **Sync Data** dan **Auto** untuk sinkronisasi terjadwal. Riwayat menampilkan baris baru, berubah, sama, duplikat, ditolak, serta yang belum ditugaskan. Satu job unik mencegah permintaan manual dan jadwal berjalan bersamaan.

Panel **Progress Sync Data** tampil saat job menunggu antrean atau sedang berjalan. Setelah proses berakhir, hasilnya tersedia pada **Sync History**. Persentase baris berhasil dihitung dari baris baru, berubah, atau sama dibagi jumlah baris yang dibaca. Jika proses gagal, riwayat menampilkan pesannya.

Status **Menunggu worker antrean** berarti job belum mulai diproses. Setelah menjalankan `queue:restart`, periksa status service worker Wibsy dan pastikan direktori rilis, koneksi queue, dan nama antrean sesuai konfigurasi web. Gangguan pada pembaruan status di browser tidak membatalkan job. Gunakan **Coba perbarui status** atau muat ulang halaman untuk membaca status yang sudah tersimpan.

Tab live dibaca dalam bagian 10.000 baris hingga batas grid 100.000 baris data. Hasil bacaan ditampung sementara sampai semua bagian berhasil dibaca, lalu disimpan dalam satu transaksi. Atur `retry_after` antrean database lebih dari 240 detik agar melebihi waktu tunggu job.

## Dashboard Area

Dashboard Area membuka tab **INDIHOME** terlebih dahulu, diikuti **WIBS**. Tab INDIHOME menampilkan agregat Check Point PS yang sama pada dashboard publik dan dashboard Area setelah login. Laporan membaca order yang sudah tersinkronisasi ke MySQL dan memakai Branch hasil mapping saat impor. Target 7K per Branch ditetapkan dari tabel referensi. Target tetap tersedia saat Branch belum memiliki order. Total target Jateng-DIY 564, Jatim 801, dan Bali Nusra 354, dengan total Area 1.719.

| Kolom | Perhitungan |
| --- | --- |
| RE HI | Status PI (`STARTWORK`, `CONTWORK`) dengan `DATECREATED` sampai hari ini, termasuk sisa PI dari hari sebelumnya. |
| ACOMP | `INSTCOMP`, `ACTCOMP`, `VALCOMP`, atau `VALSTART` dengan `STATUSDATE` hari ini. Ejaan `INSTCOM` dan `VALCOM` juga diterima. |
| PS | `COMPWORK` dengan `STATUSDATE` hari ini. |
| Est PS HI | ACOMP + PS. |
| PS One Day Service | Order PS dengan `DATECREATED` dan `STATUSDATE` sama-sama hari ini. |
| PS/RE HI | Jumlah order `COMPWORK` pada tanggal laporan ÷ RE HI × 100%. Persentase positif di bawah 1% menampilkan pecahan. Jika RE HI nol, tampilkan garis pisah. Total memakai PS dan RE HI agregat. |

Hari laporan mengikuti WIB. `CANCLWORK` diklasifikasikan sebagai Cancel dan `WORKFAIL` sebagai Fallout. Keduanya di luar hitungan PI, ACOMP, dan PS.

Dashboard menampilkan waktu sinkronisasi terakhir dan tanggal data terakhir jika tanggal laporan lebih baru dari isi snapshot. Tanggal laporan dapat dipilih. Hitungan tanggal lampau menggunakan status terakhir yang masih tersimpan dari sumber.

Angka hasil perhitungan dapat dibuka pada modal daftar Work Order sesuai tanggal, metrik, dan cakupan Branch, Region, atau Area. Kolom rasio menampilkan gabungan order PS dan RE HI, dengan satu baris per order. Target tetap bersifat referensi.

### Saldo Survey & PI TSEL AREA 3 Jawa Bali

Tabel di bawah Check Point PS memakai status PI yang masih aktif (`STARTWORK` / `CONTWORK`) dan waktu `TGL_PI_AWAL` dalam WIB. Order dengan waktu PI kosong, tidak valid, atau melampaui waktu laporan dilewati. Tanggal lampau memakai akhir hari laporan dan status terkini di snapshot.

Angka per Branch dan total Area dapat diklik untuk membuka daftar Work Order. Modal memakai tanggal dan batas waktu yang sama dengan laporan saat tautan dibuat.

| Kelompok | Perhitungan |
| --- | --- |
| PI_LATE | Hari penuh (24 jam) tanpa pergerakan sampai waktu laporan, memakai waktu terbaru antara `TGL_PI_AWAL` dan `STATUSDATE`. Jika `STATUSDATE` kosong atau tidak valid, gunakan `TGL_PI_AWAL`. Bucket 1–3, 4–7, 8–14, dan ≥15 hari. |
| Late | Jumlah empat bucket PI_LATE. |
| Provisioning Issued | Usia kalender sejak `TGL_PI_AWAL`: HI = terbit pada tanggal laporan, H+1 = sehari sebelumnya, H+2 = dua hari sebelumnya, H+>3 = tiga hari atau lebih sebelumnya. |
| Grand Total | Jumlah order unik pada keempat bucket Provisioning Issued. Late adalah subtotal analitis yang dapat mencakup order dalam bucket yang sama. |
