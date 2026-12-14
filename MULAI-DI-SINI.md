# Mulai di sini: sistem informasi booking lapangan online, dengan 3 actor dan

Folder ini adalah project kamu. Kamu **nggak perlu** bikin struktur folder atau setup manual dulu: AI coding agent yang bikin, mengikuti PRD dan aturan di `AGENTS.md`.

## 1. Siapkan folder project

- **Project baru:** ekstrak .zip ini ke folder kosong (mis. `kasir-app/`). Folder itu jadi root project kamu.
- **Sudah punya repo:** salin semua isi .zip ke root repo (sejajar dengan `package.json`, `go.mod`, dll.).

## 2. Buka folder di AI coding tool

- **Cursor / Windsurf / Cline:** File → Open Folder → pilih folder ini. `AGENTS.md` dibaca otomatis.
- **Claude Code:** buka terminal di folder ini lalu jalankan `claude`. `CLAUDE.md` dibaca otomatis.
- **OpenCode:** jalankan `opencode` di folder ini.

## 3. Kirim prompt pertama

```text
Baca AGENTS.md dan docs/PRD.md. Buat struktur folder dan setup awal project sesuai tech stack di AGENTS.md, belum perlu fitur. Setelah itu tulis urutan fitur yang akan dikerjakan dari PRD dan tunggu persetujuan saya sebelum mulai.
```

AI akan bikin struktur folder dan setup awal, lalu menunggu persetujuan kamu sebelum ngerjain fitur.

## 4. Kerjakan fitur satu per satu

```text
Kerjakan fitur berikutnya dari docs/PRD.md. Ikuti aturan di AGENTS.md, lalu jalankan build/test sebelum lanjut ke fitur lain.
```

Satu fitur per prompt biasanya lebih rapi daripada minta semuanya sekaligus.

## Isi paket

| File | Fungsinya |
|---|---|
| `AGENTS.md` | Aturan kerja AI: tech stack, perintah build/test/run, batasan |
| `CLAUDE.md` | Pintu masuk Claude Code, isinya memuat `AGENTS.md` |
| `docs/PRD.md` | Apa yang dibangun: tujuan, user, fitur, yang nggak dibuat |
| `docs/feature-map.md` | Alur aplikasi |
| `docs/architecture.md` | Gambaran arsitektur & stack |

File ini cuma panduan buat kamu. Boleh dihapus setelah project jalan.
