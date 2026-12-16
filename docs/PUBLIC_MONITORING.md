# Monitoring publik

- `/` langsung menampilkan Dashboard Area untuk pengunjung. Setelah login, URL ini mengarahkan pengguna ke dashboard sesuai perannya.
- Sidebar publik berisi Dashboard Area, Monitoring Prioritas (`/monitoring-prioritas`) dan Work Orders (`/work-orders/ringkasan`). Ketiga halaman memakai layout responsif yang sama dengan workspace Area.
- Dashboard menggunakan template, KPI, filter, tab, grafik, tabel, dan modal drill-down yang sama. Angka dan tautan membuka daftar publik dengan pilihan filter yang berlaku.
- Tabel Owner Group di Dashboard Area hanya merangkum order dengan Mapping Order `OPEN`. Filter status yang sama berlaku pada subtotal, Grand Total, dan daftar rincian, baik sebelum maupun setelah login.
- Pada tab **Progress**, **Mapping Jenis Pekerjaan** menampilkan jenis pekerjaan sebagai kolom dan baris Region yang dapat dibuka untuk menampilkan Branch. Rekap mencakup semua kategori Mapping Order sesuai filter aktif. Klik angka untuk membuka daftar order terkait.
- Tab **Mapping Order** tersedia setelah **Ach PS**. Rekap akumulatif membaca Product Name dari kolom `layanan` untuk kategori `OPEN`, dengan jenis layanan sebagai header kolom. Buka Region untuk menampilkan baris Branch. Klik angka per layanan atau Grand Total untuk membuka daftar sesuai cakupan, termasuk order tanpa layanan.
- Tab **OPEN & STUCK** memakai filter produk pivot `OPEN-STUCK!A4:F14` pada workbook 16 Desember 2026. Pilihan Product Name memuat 10 produk dan nilai kosong. Umur kalender WIB dihitung sejak Date Created (TGL ORDER). Regional mengikuti penugasan Branch pada aplikasi. Order tanpa TGL ORDER masuk kolom **Tanggal belum terisi**.
- Monitoring Prioritas memakai tab Order Branch, Owner Group dan Order Kendala. Data berasal dari bookmark bersama Area dan mengecualikan order PS. Pilihan bookmark lokal Branch tetap pada halaman berizin.
- Work Orders publik memakai antrean, KPI, tabel desktop, kartu mobile, filter dan pagination yang sama. Pencarian publik memakai task atau status BIMA. No WO, nama OLO dan STO tampil di daftar publik dan modal dashboard. Monitoring Prioritas menampilkan No WO pada tabel yang memiliki kolom tersebut. SID, alamat pelanggan dan teks catatan kendala memerlukan akses operasional. Filter STO memerlukan akses operasional.
- Modul lain, Detail, Ekspor, Bookmark massal, Reset dan perubahan data mempertahankan autentikasi, izin peran dan scope semula.
- Route publik menggunakan batas request dan `Cache-Control: no-store`. Tidak ada migrasi, perubahan env atau dependensi. Deploy perlu membangun ulang aset Vite dan cache route.
