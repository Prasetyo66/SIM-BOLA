# PRD — Sistem Informasi Booking Lapangan Online
> Product Requirements Document (MVP)

## 1. Tujuan & Ringkasan Masalah
Pemilik lapangan sering kesulitan mengelola jadwal manual yang rawan bentrok, sementara pemain sulit memastikan ketersediaan slot secara real-time. MVP ini bertujuan menyediakan platform booking terpusat dengan alur verifikasi pembayaran transfer manual untuk menjamin kepastian jadwal bagi kedua belah pihak tanpa integrasi gateway pembayaran kompleks di fase awal.

## 2. Target Pengguna
*   **Pemain:** Individu/kelompok yang mencari dan memesan slot waktu lapangan dengan cepat.
*   **Admin:** Petugas operasional yang memverifikasi bukti transfer dan mengaktifkan booking.
*   **Pemilik:** Pemilik bisnis yang melihat laporan okupansi dasar dan mengatur konfigurasi lapangan/jam buka.

## 3. Fitur Utama

### F1. Autentikasi & Manajemen Akun Dasar
Pengguna dapat mendaftar, login, dan mengakses dashboard sesuai peran (Pemain/Admin/Pemilik).
Selesai jika:
- Pemain bisa membuat akun dengan email/password dan login ke halaman pencarian lapangan.
- Admin dan Pemilik bisa login ke panel khusus dengan hak akses berbeda dari Pemain.

### F2. Katalog & Pencarian Ketersediaan Slot
Pemain dapat melihat daftar lapangan dan memilih slot waktu berdasarkan tanggal dan jam yang tersedia.
Selesai jika:
- Halaman utama menampilkan list lapangan dengan status "Tersedia" atau "Penuh" per slot waktu.
- Filter pencarian berfungsi berdasarkan nama lapangan dan rentang tanggal.

### F3. Alur Booking & Konfirmasi Transfer Manual
Pemain dapat melakukan pemesanan slot, menerima instruksi transfer, dan mengunggah bukti bayar.
Selesai jika:
- Saat slot dipilih, sistem mengunci slot tersebut selama 15 menit (hold) hingga konfirmasi.
- Setelah submit, status booking berubah menjadi "Menunggu Verifikasi" dan bukti transfer tersimpan.

### F4. Panel Verifikasi Admin
Admin dapat meninjau daftar booking berstatus "Menunggu Verifikasi", memeriksa bukti transfer, dan mengubah status akhir.
Selesai jika:
- Admin bisa melihat detail booking (nama, slot, jumlah uang, gambar bukti transfer).
- Tombol "Setujui" mengubah status menjadi "Aktif" dan melepas hold slot permanen; tombol "Tolak" membatalkan booking dan mengembalikan slot ke pool ketersediaan.

### F5. Dashboard Pemilik (Laporan Okupansi)
Pemilik dapat melihat ringkasan pendapatan harian dan tingkat keterisian lapangan.
Selesai jika:
- Tabel sederhana menampilkan total booking aktif vs batal dalam periode tertentu.
- Data diambil langsung dari tabel transaksi yang sudah diverifikasi Admin.

## 4. Batasan Scope (In-Scope MVP)
*   Single tenant (satu pemilik/admin group per instance deployment).
*   Pembayaran hanya via transfer bank manual dengan upload bukti foto.
*   Slot waktu bersifat fixed (misal: per jam), tidak mendukung durasi custom (misal: 90 menit).
*   Notifikasi hanya via email/in-app basic (tidak ada SMS/WhatsApp API).
*   Stack: Laravel Backend, MySQL Database, Frontend (livewire, flux ui, tailwind ).

## 5. Apa yang Tidak Dibuat (Non-Goals)
*   Integrasi Payment Gateway otomatis (Midtrans/Xendit) untuk rekonsiliasi instan.
*   Fitur pembatalan mandiri oleh Pemain setelah status "Aktif".
*   Multi-tenant/SaaS model untuk banyak pemilik lapangan dalam satu database.
*   Aplikasi Mobile Native (iOS/Android); fokus pada Web Responsive.
*   Sistem rating/review antar pengguna.

## 6. Model Data Konsep
*   **Users:** id, name, email, password_hash, role (player/admin/owner).
*   **Courts:** id, owner_id, name, location, hourly_rate, operating_hours_json.
*   **Slots:** id, court_id, date, start_time, end_time, status (available/held/booked/cancelled).
*   **Bookings:** id, user_id, slot_id, total_amount, payment_proof_url, status (pending/verified/rejected), created_at.