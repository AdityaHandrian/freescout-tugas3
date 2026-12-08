# FP Evolusi Perangkat Lunak · Kelompok 8

Daffa Rafif Hafidzuddin (5025231121) · Luqman Al-Hakim Perkasa (5025231122) · Muhammad Aditya Handrian (5025231292)

Studi kasus: **FreeScout**, aplikasi helpdesk lewat email (Laravel). FP ini melanjutkan Tugas 3.

## Mulai dari sini

Baca dengan urutan ini:

1. [laporan/Kelompok8_FP_EPL.pdf](laporan/Kelompok8_FP_EPL.pdf): isi lengkap tugas, yaitu apa yang diubah, kenapa, dan buktinya.
2. [arsitektur.html](arsitektur.html): lembar arsitektur sebelum/sesudah yang ditunjukkan saat demo. Unduh, lalu buka di browser.
3. [Contekan_Demo_FP_EPL.pptx](Contekan_Demo_FP_EPL.pptx): pegangan saat demo. Berisi pembagian peran, urutan demo, kalimat yang diucapkan (di catatan pembicara), kamus istilah, dan contekan tanya jawab.
4. [panduan_demo.md](panduan_demo.md): panduan demo versi teks, dengan jawaban tanya jawab yang lebih panjang.

## Kode program: sebelum dan sesudah

| | Branch | Isi |
|---|---|---|
| **Sebelum** | [`post-refactoring`](https://github.com/AdityaHandrian/freescout-tugas3/tree/post-refactoring) | FreeScout 1.8.240 + refactor Tugas 3 |
| **Sesudah** | [`fp-evolusi`](https://github.com/AdityaHandrian/freescout-tugas3/tree/fp-evolusi) | FreeScout 1.8.254 + perbaikan error + 3 fitur baru + tampilan baru |

Riwayat kerja di branch `fp-evolusi` (dari yang paling awal):

1. `Merge FreeScout 1.8.254`: upgrade ke versi terbaru FreeScout
2. `test: re-record golden master`: cek bahwa hasil sistem sama persis dengan FreeScout asli
3. `fix(ssrf)`: menutup celah keamanan SSRF
4. `feat: auto triage, SLA, insights dashboard and modern theme`: 3 fitur baru + tampilan baru
5. `refactor: Extract Class`: memecah kode besar menjadi class yang lebih kecil
6. `fix(triage)`: membuang kata "promo" yang membuat tag salah

## Di mana kode fitur barunya?

| Fitur | File |
|---|---|
| Prioritas dan tag otomatis | `app/Fp/Triage/TriageService.php`, aturan kata kunci di `config/fp.php` |
| Batas waktu balas (SLA) dan pengingat | `app/Fp/Sla/SlaService.php`, `app/Console/Commands/SlaRemind.php` |
| Dashboard Insights | `app/Fp/Insights/StatsService.php` |
| Pemasangan ke FreeScout (hook) | `app/Providers/FpServiceProvider.php` |
| Perbaikan SSRF | `app/Misc/Helper.php` (cari `normalizeIpv4`) |
| Hasil Extract Class | `app/Misc/Fetch/MessageIdResolver.php`, `app/Misc/Fetch/BounceDetector.php` |
| Test | `tests/Unit/` dan `tests/Feature/` |

## Folder demo

[demo/](demo/) berisi skrip yang dipakai saat demo (`.\demo siap`, `.\demo kirim`, dan lainnya). Skrip ini dibuat untuk laptop presenter, jadi lokasi foldernya tertulis langsung di dalam skrip. Untuk memahami tugas, anggota lain **tidak perlu** menjalankannya.
