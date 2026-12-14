# Panduan Arsitektur & Aturan Teknis: sistem informasi booking lapangan online, dengan 3 actor dan

## Pilihan Teknologi (Tech Stack)
- **Fullstack Framework**: Laravel
- **Database**: MySQL
- **Deploy**: Vercel
- **Pola Arsitektur**: fullstack

## Keputusan Spesifikasi & Pertanyaan Terjawab
- **Siapa saja yang pakai aplikasinya?**: Pemilik, Admin, Pemain
- **Apa aksi utama di versi pertama?**: Booking slot waktu
- **Bagaimana cara bayar bookingnya?**: Transfer manual

## Konvensi Rekayasa Perangkat Lunak
1. **Keterbacaan**: Utamakan kode yang jelas dan memiliki kepemilikan layer yang tegas.
2. **Keamanan Boundary**: Validasi semua input pengguna di API boundary (server-side).
3. **Konsistensi Gaya**: Ikuti pola penamaan file dan struktur folder yang sudah ada di codebase.
