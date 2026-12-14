# Flow Aplikasi: sistem informasi booking lapangan online, dengan 3 actor dan

## Diagram Alur Pengguna (Mermaid)

```mermaid
flowchart TD
  %% Nodes
  start(["Pemain login"]):::terminal
  browse["Cari lapangan"]
  select_slot["Pilih slot waktu"]
  check_avail{"Slot tersedia?"}:::decision
  book_confirm["Konfirmasi booking"]
  transfer["Transfer manual"]
  admin_verify{"Admin verifikasi?"}:::decision
  success(["Booking aktif"]):::terminal
  fail(["Booking batal"]):::terminal

  %% Edges / Relations
  start --> browse
  browse --> select_slot
  select_slot --> check_avail
  check_avail -->|Ya| book_confirm
  check_avail -->|Tidak| browse
  book_confirm --> transfer
  transfer --> admin_verify
  admin_verify -->|Ya| success
  admin_verify -->|Tidak| fail

  %% Visual Styling
  classDef terminal fill:#2a706b,stroke:#1f5550,color:#ffffff,stroke-width:2px;
  classDef decision fill:#fdecea,stroke:#e0605c,color:#1f2421,stroke-width:2px;
```

## Langkah Alur
1. Pemain login (Mulai)
2. Cari lapangan (Langkah)
3. Pilih slot waktu (Langkah)
4. Slot tersedia? (Keputusan)
5. Konfirmasi booking (Langkah)
6. Transfer manual (Langkah)
7. Admin verifikasi? (Keputusan)
8. Booking aktif (Selesai)
9. Booking batal (Selesai)
