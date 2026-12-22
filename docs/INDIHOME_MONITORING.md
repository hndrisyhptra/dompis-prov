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
2. Isi `INDIHOME_SPREADSHEET_ID` dan `INDIHOME_SHEET_NAME` dengan sumber yang ditetapkan. Gunakan `GOOGLE_APPLICATION_CREDENTIALS` yang sudah dipakai aplikasi dan berikan akses Viewer pada file tersebut. Pembacaan IndiHome meminta token dengan scope baca-saja.
3. Muat ulang konfigurasi Laravel serta worker antrean. Dari **Work Orders IndiHome**, Superadmin, Admin Area, atau HD Area dapat memilih **Sync Data**.
4. Aktifkan `INDIHOME_AUTO_SYNC=true` untuk menjadwalkan sinkronisasi setiap 60 menit, pada menit 00, apabila scheduler dan worker aktif.

Tombol **Sync History** membuka modal berisi delapan sinkronisasi terbaru. Kolom **Trigger** menampilkan **Manual** untuk permintaan dari tombol **Sync Data** dan **Auto** untuk sinkronisasi terjadwal. Riwayat menampilkan baris baru, berubah, sama, duplikat, ditolak, serta yang belum ditugaskan. Satu job unik mencegah permintaan manual dan jadwal berjalan bersamaan.

Tab live dibaca dalam bagian 10.000 baris hingga batas grid 100.000 baris data. Hasil bacaan ditampung sementara sampai semua bagian berhasil dibaca, lalu disimpan dalam satu transaksi. Atur `retry_after` antrean database lebih dari 240 detik agar melebihi waktu tunggu job.
