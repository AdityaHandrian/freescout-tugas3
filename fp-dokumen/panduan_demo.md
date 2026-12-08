# Panduan Demo FP EPL, Kelompok 8

Durasi target: 17 menit presentasi, sisanya tanya jawab. Pembagian peran di bawah hanya usulan, silakan ditukar.

| Bagian | Waktu | Pembicara | Isi |
|---|---|---|---|
| 1. Pembuka dan arsitektur | 0:00 – 2:00 | Daffa | Studi kasus, apa yang berubah, lembar arsitektur |
| 2. Demo LUAR (sebelum vs sesudah) | 2:00 – 8:30 | Luqman | UI dan fungsi baru di kedua sistem |
| 3. Demo DALAM (kode dan bukti) | 8:30 – 15:30 | Aditya | Upgrade dan merge, perbaikan error, refactor, test |
| 4. Penutup | 15:30 – 17:00 | Daffa | Hukum evolusi, keterbatasan, rencana lanjut |

---

## Persiapan (H-1 dan 30 menit sebelum demo)

1. Buka **XAMPP Control Panel**, lalu Start **MySQL**.
2. Buka PowerShell di folder `FP EPL\demo`, lalu jalankan:
   ```
   .\demo siap        # migrasi + isi data demo yang sama di kedua sistem
   ```
   Jalankan **lagi tepat sebelum demo**: waktu tiket dihitung relatif dari "sekarang", dan latihan `kirim` menambah tiket #31.
3. Terminal ke-2: `.\demo sebelum` (http://127.0.0.1:8000)
   Terminal ke-3: `.\demo sesudah` (http://127.0.0.1:8001)
4. Browser, 3 tab:
   - Tab A: http://127.0.0.1:8000/login (SEBELUM)
   - Tab B: http://127.0.0.1:8001/login (SESUDAH)
   - Tab C: lembar arsitektur (`FP EPL\arsitektur.html`, atau link artifact)

   Login di kedua sistem: `admin@demo.test` / `demo12345`. Login di 8000 dan 8001 tidak saling menimpa.
5. Terminal ke-4 di folder `FP EPL\demo` untuk perintah demo. Perbesar font terminal (Ctrl + scroll).
6. Untuk VS Code, buka `C:\Users\DURIAN\freescout-fp` dan siapkan file berikut:
   - `app/Console/Commands/FetchEmails.php`
   - `app/Misc/Fetch/MessageIdResolver.php`
   - `app/Providers/FpServiceProvider.php`
   - `config/fp.php`
   - `app/Misc/Helper.php` (fungsi `normalizeIpv4`)

**Rencana cadangan:** kalau sesuatu gagal saat live, tampilkan lembar arsitektur dan jelaskan dari sana. Screenshot UI sebelum dan sesudah sebaiknya juga disimpan H-1.

---

## 1. Pembuka dan arsitektur (Daffa, sekitar 2 menit)

- Studi kasus: **FreeScout**, helpdesk email open source (Laravel). Di Tugas 3 kami me-refactor `FetchEmails::processMessage()` (CC 139 → 65).
- Di FP kami memperbaiki dan mengembangkan hasil Tugas 3:
  1. **Upgrade** ke rilis terbaru 1.8.254 (14 rilis, termasuk perbaikan keamanan).
  2. **Perbaikan error** (SSRF, crash, celah Message-ID).
  3. **3 fungsi baru**: auto-prioritas dan tag, SLA dan pengingat, dashboard Insights.
  4. **Tampilan modern**.
- Tunjukkan **lembar arsitektur** (Tab C):
  - Kiri: sistem lama hanya punya satu jalur (email → FetchEmails → DB → UI). Kotak merah putus-putus adalah kebutuhan yang belum terpenuhi.
  - Kanan: kotak biru adalah bagian baru. Fitur baru menempel lewat **event** dan **hook**, sehingga inti FreeScout hampir tidak diubah (prinsip open/closed).

## 2. Demo LUAR: sebelum vs sesudah (Luqman, sekitar 6,5 menit)

Tunjukkan **sebelum dulu, lalu sesudah** untuk setiap langkah.

1. **Daftar tiket** (Mailbox Support, Unassigned):
   - Tab A: semua tiket terlihat sama, termasuk "URGENT: tidak bisa bayar…" yang hanya berupa teks.
   - Tab B: badge **Urgent/High**, **tag berwarna**, dan **badge SLA** ("Lewat SLA 2j…", berkedip). Tema baru: navbar gelap, kartu, tipografi.
2. **Email masuk live** di terminal:
   ```
   .\demo kirim
   ```
   Email yang sama masuk ke kedua sistem. Terminal menampilkan: SEBELUM tanpa prioritas dan tag; SESUDAH **Urgent** dengan tag **Akun, Pembayaran**.
   Refresh Tab A dan Tab B, lalu buka tiket #31 di keduanya.

   Bisa juga pakai kalimat dari dosen: `.\demo kirim "Judul" "Isi email"`.
3. **Panel tiket** (Tab B, buka #31 atau #24): panel menjelaskan **kenapa** prioritasnya Urgent (kata kunci yang cocok), status SLA, dan tenggatnya. Sistem lama tidak punya panel ini.
4. **Insights** (Tab B, menu *Insights*): KPI tiket terbuka, belum di-assign, waktu balas pertama, % SLA tercapai, tren 14 hari, distribusi prioritas dan tag, tabel "Perlu segera dibalas", beban agen. Di Tab A menu ini tidak ada.
5. **Pengingat SLA** di terminal:
   ```
   .\demo sla
   ```
   Tabel tiket yang lewat atau hampir lewat SLA. Di server sungguhan perintah ini jalan otomatis tiap 15 menit lewat scheduler dan mengirim email ke agen, satu kali per status.

## 3. Demo DALAM: kode dan bukti (Aditya, sekitar 7 menit)

1. **Riwayat perubahan:** `.\demo versi` lalu `.\demo log`.
   Urutannya: merge upstream → rekam ulang golden master → perbaikan SSRF → fitur → Extract Class.
2. **Upgrade dan merge** (`.\demo merge`, tekan `q` untuk keluar):
   - Upstream mengubah `processMessage()` versi **asli**, sedangkan kami sudah memecahnya menjadi 14 method. Hasilnya 8 konflik.
   - Setiap perubahan upstream di-port ke method hasil ekstraksi, misalnya hash notifikasi baru masuk ke `getVerifiedThreadId()`.
   - **Bagaimana kami tahu hasilnya benar?** Golden master direkam ulang di 1.8.254 *asli*, lalu dijalankan pada kode hasil merge:
     ```
     .\demo golden
     ```
     Hasil: OK. Perilaku sama persis dengan upstream.
3. **Perbaikan error SSRF:**
   ```
   .\demo ssrf
   ```
   SEBELUM: `https://127.0.1` (= localhost) **lolos** dari pemeriksaan. SESUDAH: lulus, karena `Helper::normalizeIpv4()` mengubah bentuk pendek, oktal, dan heksadesimal menjadi IP standar.
   Bagian SESUDAH butuh sekitar 40 detik (ada lookup DNS). Selama menunggu, tunjukkan `normalizeIpv4` di VS Code.
4. **Refactor lanjutan, Extract Class** (rekomendasi #3 Tugas 3):
   - `MessageIdResolver` (aturan Message-ID) dan `BounceDetector` dipisah dari FetchEmails.
   - Method lama tetap ada sebagai **delegasi**, karena modul lain bisa saja memanggilnya (Hyrum's Law).
5. **Metrik:**
   ```
   .\demo metrik
   ```
   Poin utama:
   - Upstream sendiri makin kompleks, CC 139 → **161** (hukum Lehman II).
   - Versi kami **84**, sekitar setengahnya, padahal sudah memuat semua perbaikan upstream.
   - Daftar file menunjukkan fitur FP sebagian besar adalah **file baru**. File inti yang diubah hanya beberapa baris: registrasi provider, event, route, scheduler.
6. **Test:**
   ```
   .\demo unit       # test fitur baru, cepat
   .\demo mutan      # mutan batas SLA → test GAGAL → mutan dicabut
   ```
   Total 103 test, 405 assertion, semua lulus (Tugas 3: 50 test, 1 gagal). Jalankan `.\demo semua` sebelum demo saja (sekitar 1,5 menit) dan screenshot hasilnya.
   Mutation testing membuktikan test benar-benar menjaga nilai batas (480 menit tepat = masih dalam SLA).
7. **Seberapa tepat auto-triage?** (Materi 4, sekitar 1 menit)
   ```
   .\demo evaluasi
   ```
   36 email yang kami labeli sendiri dijalankan ke `TriageService`:
   - Prioritas tinggi: **precision 0,93, recall 0,78, F1 0,85** (TP 14, FP 1, FN 4, TN 17).
   - Kami tidak memakai *accuracy* saja, karena datanya tidak seimbang (Materi 4, "accuracy bisa menipu").
   - **Trade-off**: menghapus kata "promo" (commit `f005a9f1`) menaikkan precision tag Penjualan **0,75 → 1,00**, tetapi recall-nya turun **1,00 → 0,67**. Kami memilih alarm yang tepat daripada alarm yang banyak, karena tag yang salah membuat agen tidak percaya pada fitur ini.
   - Daftar kesalahan di bawah tabel adalah bahan perbaikan. Contohnya "Bukan urgent kok…" tetap terbaca Urgent (negasi), dan "Gelas pecah" tidak terdeteksi (sinonim di luar daftar kata kunci).
8. **Go/no-go dan rollback** (Materi 9, sekitar 1 menit)
   ```
   .\demo gonogo     # 4 syarat → GO
   ```
   Syaratnya: golden master lulus, test fitur lulus, tidak ada migrasi tertunda, dan sistem LAMA masih bisa dijalankan sebagai jalur mundur.
   Jelaskan hasil `.\demo rollback` (jalankan H-1 dan screenshot, karena prosesnya sekitar 30 detik):
   - Dua migrasi upstream **tidak bisa dibalik** dengan `migrate:rollback`: token lampiran lama dan kolom `customers.channel_id` yang dihapus.
   - Karena itu, rollback data memakai **backup mysqldump** yang dibuat sebelum migrasi. Backup sudah diuji dengan dipulihkan ke DB sementara, dan jumlah baris cocok (31 percakapan, 55 thread, 33 pelanggan, 29 tag).
   - Rollback kode cukup kembali ke branch `tugas3-refactoring`, yaitu sistem :8000.
9. Kalau waktu cukup, tunjukkan `FpServiceProvider.php`. Semua tampilan baru dipasang lewat hook (`menu.append`, `conversations_table.before_subject`, `conversation.after_subject`, `stylesheets`), tanpa mengedit template inti.

## 4. Penutup (Daffa, sekitar 1,5 menit)

- **Hukum Lehman:** *continuing change* (sistem harus terus di-upgrade, kami tertinggal 14 rilis) dan *increasing complexity* (upstream CC naik ke 161). Refactor adalah usaha aktif untuk melawannya.
- **Keterbatasan:**
  - Triage berbasis kata kunci, belum memahami konteks. Terukur: recall prioritas 0,78, dan negasi ("bukan urgent") masih salah baca.
  - SLA dihitung dengan jam kalender, belum jam kerja.
  - Insights belum di-cache.
- **Rencana lanjut:**
  - Jam kerja dan hari libur untuk SLA.
  - Aturan triage yang bisa diatur dari UI.
  - Memindahkan fitur ke modul FreeScout (`Modules/`).
  - Menurunkan CC processMessage lebih lanjut (blok lintas mailbox).

---

## Tanya jawab: perkiraan pertanyaan

| Pertanyaan | Jawaban singkat |
|---|---|
| Kenapa harus upgrade, kenapa tidak tetap 1.8.240? | 14 rilis berisi perbaikan keamanan (hash notifikasi, cek peserta lintas mailbox) dan bug yang kami temukan di Tugas 3 (`$user` null). Tertinggal versi berarti celah tetap terbuka (Lehman I, *continuing change*). |
| Bagaimana kalian yakin merge tidak merusak perilaku? | Golden master: 39 skenario email dijalankan di 1.8.254 asli dan hasilnya direkam, lalu kode merge kami harus menghasilkan keluaran yang identik. Ditambah 103 test. |
| Kenapa CC naik dari 65 (Tugas 3) ke 84? | Upstream menambah logika keamanan baru. Pembanding yang adil adalah upstream 1.8.254 asli dengan CC 161; versi kami 84. |
| Kenapa tidak dijadikan modul FreeScout? | Desainnya sudah seperti modul: satu service provider, event, dan hook, terpisah dari inti. Kami memilih satu repo supaya mudah di-test bersama golden master. Pemindahan ke `Modules/` ada di rencana lanjut. |
| Kenapa auto-prioritas pakai kata kunci, bukan AI? | Hasilnya deterministik, bisa dijelaskan (panel menampilkan kata kuncinya), bisa di-test, tanpa biaya API, dan data pelanggan tidak dikirim ke pihak luar. Aturannya ada di `config/fp.php`. |
| Kalau kata kuncinya salah tangkap? | Pencocokan per kata utuh ("kirim" tidak cocok dengan "pengiriman"). Prioritas hanya bisa naik, agen tetap bisa mengubah manual, dan fitur bisa dimatikan dengan `FP_TRIAGE_ENABLED=false`. Contoh nyata: kata "promo" kami hapus karena salah tag. Hasil terukurnya ada di `.\demo evaluasi`. |
| SLA dihitung bagaimana? | Dari balasan terakhir pelanggan yang belum dibalas. Urgent 4 jam, High 8, Normal 24, Low 48. Status "hampir" mulai 75%, dan tepat di batas masih dihitung dalam SLA. Jamnya jam kalender (keterbatasan). |
| Apakah pengingat SLA bisa spam? | Tidak. Status yang sudah diingatkan dicatat di meta tiket (`fp.sla_reminded`), jadi satu tiket diingatkan sekali per status. |
| Apa itu Hyrum's Law di sini? | Method publik FetchEmails mungkin dipakai modul lain, jadi saat Extract Class method lama tetap ada sebagai delegasi. Perilaku untuk pemanggil tidak berubah. |
| Apa gunanya mutation testing? | Untuk mengukur kualitas test. Kami sengaja menyuntik bug (`< 0` jadi `<= 0`); kalau test tetap lulus, berarti test-nya lemah. Ternyata test-nya gagal, jadi test terbukti menjaga nilai batas. |
| Apa itu SSRF dan kenapa 127.0.1 berbahaya? | Server bisa dipaksa mengakses alamat internal. `127.0.1` dan `0x7f.1` adalah bentuk lain dari 127.0.0.1 yang diterima `inet_aton`, tetapi lolos dari daftar blokir. Sekarang semua bentuk dinormalisasi dulu sebelum dicek. |
| Perubahan database? | Satu tabel baru, `conversation_tags`. Kolom `priority` berasal dari upstream. Tetapi dua migrasi upstream tidak bisa dibalik (token lampiran lama, kolom `customers.channel_id` dihapus). Karena itu rollback memakai backup mysqldump yang sudah diuji pulih (`.\demo rollback`), bukan `migrate:rollback`. |
| Kapan boleh dinyatakan siap pakai? | Saat `.\demo gonogo` menyatakan GO: golden master lulus, test fitur lulus, tidak ada migrasi tertunda, dan sistem LAMA masih bisa dijalankan sebagai jalur mundur. |
| Kenapa tidak pakai accuracy saja? | Datanya tidak seimbang. Model yang selalu menjawab "tidak penting" bisa saja punya accuracy tinggi tetapi recall 0. Karena itu kami melaporkan precision, recall, F1, dan confusion matrix. |
| Labelnya dari mana? | Dibuat kelompok sebelum skrip dijalankan, 36 email. Angkanya indikasi, bukan klaim umum. Dataset ada di `demo/eval_triage.php` dan bisa ditambah. |
| Kenapa environment tidak diganti? | Sesuai saran dosen. Tetap Laravel 5.5, PHP 8.2, MySQL XAMPP; perubahan fokus pada kode. |
| Apa beda demo "dalam" dan "luar"? | Luar: yang dirasakan pengguna (UI, fungsi). Dalam: struktur kode, arsitektur, test, dan metrik yang membuktikan kualitasnya. |

---

## Ringkasan perintah (`.\demo <perintah>` dari folder `FP EPL\demo`)

| Perintah | Fungsi |
|---|---|
| `siap` | Migrasi + data demo kedua sistem |
| `sebelum` / `sesudah` | Jalankan server :8000 / :8001 |
| `kirim ["judul"] ["isi"]` | Kirim satu email ke kedua sistem |
| `sla` | Daftar tiket yang lewat atau hampir lewat SLA |
| `versi`, `log`, `merge` | Versi, commit FP, diff FetchEmails |
| `metrik` | CC processMessage dan ukuran kode |
| `golden`, `unit`, `semua` | Test |
| `ssrf` | Test SSRF sebelum (gagal) vs sesudah (lulus) |
| `mutan` | Mutation test batas SLA |
| `evaluasi` | Precision, recall, F1 auto-triage (36 email berlabel) |
| `gonogo` | Kriteria go/no-go, hasil GO atau NO-GO |
| `rollback` | Latihan rollback: backup DB BARU, pulihkan ke DB sementara, cocokkan isinya |
