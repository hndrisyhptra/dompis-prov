# Manage Owner Grup

Submenu **Master Data → Manage Owner Grup** menampilkan nama kelompok dan jumlah aturan yang merujuknya. Pengguna dengan izin Master Data dapat menambah, mengubah nama, dan menghapus kelompok kosong. Nama tersimpan dalam huruf kapital. Penghapusan kelompok yang masih dirujuk meminta pemindahan atau penghapusan mapping terlebih dahulu.

Pilih kelompok dari master ini saat mengelola **Mapping Owner Grup**. Ubah nama memperbarui referensi aturan melalui foreign key. Dashboard Area publik dan operasional, Dashboard Branch, Work Orders serta Monitoring Prioritas membaca kelompok terkini dari database. Klasifikasi OPEN pada tabel Owner Group Dashboard Area tetap berlaku.

Migrasi `2026_12_15_000024_create_owner_groups` membuat tabel `owner_groups`, mengisi sembilan kelompok bawaan serta kelompok tambahan yang sudah dirujuk, dan menambahkan foreign key. Kunci sumber Owner Group dan data Work Order tetap tersimpan. Perintah `olo:apply-owner-group-mapping` memakai katalog yang sama. Jika kelompok pada file referensi telah diganti nama atau dihapus, terapkan mapping yang memakai nama katalog terkini.

Jalankan `php artisan migrate --force` melalui proses deploy sebelum melayani versi aplikasi ini. Perubahan tidak membutuhkan env baru.
