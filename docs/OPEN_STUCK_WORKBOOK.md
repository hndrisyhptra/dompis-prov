# OPEN & STUCK dari workbook 16 Desember 2026

Pivot `OPEN-STUCK!A4:F14` membaca `Work Orders!A:AJ` dan menghitung ORDER-ID terisi pada kolom D. Kolom AG menggabungkan Description (H) dengan Status (K). Kolom AH mencari kategori pada sheet Mapping-Order dengan VLOOKUP persis. Baris memakai MAPPING-ORDER dan Regional TIF (AD), kolom memakai KATEGORI UMUR (AJ). Umur pada AI adalah TODAY() dikurangi Date Modified (B) dengan batas lebih dari 7, 14, dan 28 hari.

Filter Product Name (L) memilih ASTINET, FTTH for OLO Node, IP TRANSIT, Metro OLO, MetroNexia, MM_GLOBAL_LINK, SL_WDM, VPN, VPN IP Domestik, VPN IP Domenstik, serta nilai kosong. Pivot menonaktifkan CNDC, Dark Fiber dan Infrasharing Tiang Package and VAS. Penghitungan ulang baris pada 16 Desember 2026 menghasilkan 90 OPEN dan 167 STUCK, sama dengan angka pivot. Ada 257 ORDER-ID berbeda dalam cakupan tersebut. Rekap workbook tanpa filter produk berisi 759 OPEN dan 168 STUCK.

Dashboard Area menggunakan snapshot workbook untuk menampilkan kategori per ORDER-ID, Regional TIF, dan kelompok umur. Nilai MAPPING-ORDER pada masing-masing baris dipakai sebagaimana tersimpan di workbook, termasuk baris CANCLWORK. Order yang ikut rekap dicocokkan secara persis dengan No WO BIMA dalam cakupan akses. Rincian Branch tetap mengikuti penugasan di aplikasi. Acuan tanggal diturunkan dari Date Modified dan umur yang tersimpan di file, sehingga sesuai dengan pivot ketika workbook disimpan.

Untuk memperbarui rekap, jalankan `php artisan olo:load-open-stuck-workbook /path/ke/file.xlsx` dengan workbook BIMA bersheet Work Orders dan pilihan produk laporan yang sama. Perintah ini mengganti snapshot laporan terenkripsi di storage lokal. Untuk instalasi di server, muat workbook yang sama di server. Snapshot tidak mengganti klasifikasi master, status operasional, atau data Work Order. Bila snapshot belum dimuat, rekap memakai Mapping Order aplikasi dan Date Modified yang tersimpan dari impor BIMA.

Unduhan List Order Prioritas menambahkan kolom **Update Progress** dengan label dan isi pembaruan progress atau kendala terbaru yang sama dengan Monitoring Prioritas.
