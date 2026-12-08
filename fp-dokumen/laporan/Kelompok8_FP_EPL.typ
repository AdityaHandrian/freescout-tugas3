#set document(title: "Laporan Final Project EPL - Evolusi FreeScout", author: "Kelompok 8")
#set page(
  paper: "a4",
  margin: (x: 2.5cm, top: 2.5cm, bottom: 2.5cm),
  footer: context {
    if counter(page).get().first() > 1 {
      align(center, text(size: 11pt, counter(page).display()))
    }
  },
)
#set text(font: "Times New Roman", lang: "id", size: 12pt)
#set par(leading: 0.6em, spacing: 1.1em, justify: true)
#set heading(numbering: "1.1")

#show heading.where(level: 1): it => {
  pagebreak(weak: true)
  v(0.4em)
  text(size: 14pt, weight: "bold", it)
  v(0.5em)
}
#show heading.where(level: 2): it => {
  v(0.6em)
  text(size: 12pt, weight: "bold", it)
  v(0.3em)
}
#show heading.where(level: 3): it => {
  v(0.4em)
  text(size: 12pt, weight: "bold", style: "italic", it)
  v(0.2em)
}
#show raw: set text(font: "Courier New", size: 9.5pt)
#show raw.where(block: true): set text(size: 8.5pt)
#show raw.where(block: true): it => block(
  stroke: 0.5pt + black, inset: 7pt, width: 100%,
  breakable: false, it,
)
#show figure: set block(breakable: true)
#show figure.caption: set text(size: 10.5pt)
#set table(stroke: 0.5pt + black, inset: 5pt, align: left)
#show table: set text(size: 10.5pt)
#show table: set par(justify: false)
#set table.cell(breakable: false)
#show table.cell.where(y: 0): set text(weight: "bold")

#let hdr = luma(235)
#let note(body) = block(stroke: 0.5pt + black, inset: 8pt, width: 100%, body)
#let shot(path, cap) = figure(
  kind: image,
  box(stroke: 0.5pt + luma(150), image(path, width: 100%)),
  caption: cap,
)

// ======================= COVER =======================
#page(footer: none)[
  #align(center)[
    #v(2cm)
    #text(size: 14pt)[Final Project · Evolusi Perangkat Lunak (IF)]
    #v(0.6cm)
    #text(size: 20pt, weight: "bold")[Evolusi Sistem Helpdesk FreeScout: \ Upgrade, Perbaikan Error, Fungsi Baru, \ dan Pembaruan Antarmuka]
    #v(0.5cm)
    #text(size: 13pt)[Kelanjutan Tugas 2 (_Program Understanding_) dan \ Tugas 3 (_Refactoring_ dan _Testing_)]
    #v(2.2cm)
    #text(size: 16pt, weight: "bold")[Kelompok 8]
    #v(0.5cm)
    #show table.cell: set text(weight: "regular")
    #table(
      columns: (7cm, 3.5cm),
      stroke: none,
      align: (left, right),
      inset: 6pt,
      [Daffa Rafif Hafidzuddin], [5025231121],
      [Luqman Al-Hakim Perkasa], [5025231122],
      [Muhammad Aditya Handrian], [5025231292],
    )
    #v(2.2cm)
    #text(size: 11pt)[
      Studi kasus: FreeScout v1.8.240 → v1.8.254 (PHP 8.2 · Laravel 5.5 · MySQL) \
      #link("https://github.com/freescout-helpdesk/freescout")[github.com/freescout-helpdesk/freescout] \
      Sistem sebelum: branch `tugas3-refactoring` · Sistem sesudah: branch `fp-evolusi`
    ]
    #v(1fr)
    #text(size: 11pt)[Desember 2026]
  ]
]

// ======================= RINGKASAN =======================
#heading(numbering: none, outlined: true)[Ringkasan]

Final project ini melanjutkan studi kasus yang sama dengan tugas-tugas sebelumnya, yaitu FreeScout, sebuah aplikasi _helpdesk_ berbasis email. Pada Tugas 3 kami me-_refactor_ method `FetchEmails::processMessage()`, sehingga _cyclomatic complexity_ (CC)-nya turun dari 139 menjadi 65, dan kami mengamankan perilakunya dengan _golden-master test_. Di akhir Tugas 3 tersisa beberapa rekomendasi. Selain itu, sistem tertinggal 14 rilis dari upstream, beberapa error belum diperbaiki, dan antarmukanya terlihat kuno.

Pada FP ini kami menjalankan satu siklus evolusi lengkap sesuai Materi 1: _change request → impact analysis → planning → implementation → test → release_. Hasilnya:

+ *Upgrade* FreeScout 1.8.240 → 1.8.254 (rilis terbaru). Upgrade ini di-_merge_ ke kode hasil refactor Tugas 3, dengan 8 area konflik yang diselesaikan secara manual.
+ *Perbaikan error*: celah SSRF lewat alamat IPv4 pendek (`127.0.1`), _crash_ `$user` null (temuan S31 Tugas 3), serta tiga perbaikan keamanan dan validasi email dari upstream yang ikut di-_port_.
+ *Tiga fungsi baru*: auto-prioritas dan tag otomatis, SLA beserta pengingat tiket, dan dashboard statistik _Insights_.
+ *Antarmuka modern*: tema baru, _badge_ prioritas, tag, dan SLA, serta panel tiket. Semuanya dipasang lewat _hook_ tanpa mengubah template inti.
+ *Refactor lanjutan*: _Extract Class_ `MessageIdResolver` dan `BounceDetector` dari `FetchEmails`.

#table(
  columns: (1fr, auto, auto),
  align: (left, center, center),
  fill: (_, y) => if y == 0 { hdr },
  [Indikator], [Sebelum], [Sesudah],
  [Versi FreeScout], [1.8.240], [1.8.254],
  [CC `processMessage()`], [65], [84 (upstream asli: 161)],
  [Jumlah test (assertion)], [50 (1 gagal)], [103 (405), semua lulus],
  [File test], [11], [23],
  [Celah SSRF `127.0.1`], [lolos], [diblokir],
  [Prioritas, tag, SLA, statistik], [tidak ada], [ada, otomatis],
)

Perilaku pengambilan email setelah upgrade dibuktikan sama dengan FreeScout 1.8.254 asli melalui golden master berisi 39 skenario. Empat skenario yang berubah sejak 1.8.240 semuanya merupakan perbaikan yang memang disengaja oleh upstream (Bab 5).

#outline(title: [Daftar Isi], indent: auto, depth: 2)

// ======================= BAB 1 =======================
= Pendahuluan

== Latar belakang

Pada Tugas 2 kami mempelajari struktur FreeScout dan menduga modul `FetchEmails` sebagai bagian paling kompleks. Pada Tugas 3 dugaan itu terbukti: `processMessage()` memiliki CC 139 dan 727 baris. Method tersebut kami refactor dalam delapan langkah sampai CC-nya menjadi 65, tanpa mengubah perilaku. Laporan Tugas 3 ditutup dengan tujuh rekomendasi. Tiga di antaranya berprioritas tinggi hingga sedang: memperbaiki _null dereference_ S31, memperbaiki SSRF di Windows, dan melakukan _Extract Class_ pada `FetchEmails`.

Final project meminta kami memperbaiki error, menambah fungsi, memperbarui antarmuka yang kuno, dan memperbarui studi kasus ke versi terbaru. Semua itu harus dilakukan di atas hasil tugas sebelumnya dan tanpa mengganti _environment_.

== Tujuan dan pemetaan ke ketentuan tugas

#figure(table(
  columns: (auto, 1fr, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [No], [Ketentuan], [Realisasi dalam proyek],
  [1], [Memperbaiki error], [SSRF `127.0.1`, _crash_ S31, celah Message-ID, validasi pengirim (Bab 4.2)],
  [2], [Menambahkan fungsi], [Auto-prioritas dan tag, SLA dan pengingat, dashboard Insights (Bab 4.4–4.6)],
  [3], [UI diperbarui], [Tema modern dan elemen UI baru lewat _hook_ (Bab 4.7)],
  [7], [Studi kasus terbaru], [Upgrade ke FreeScout 1.8.254 (Bab 4.1)],
  [8], [Demo dalam dan luar, sebelum dan sesudah], [Dua sistem berjalan paralel (:8000 dan :8001) dengan data demo identik (Lampiran A)],
  [9], [Memperbaiki tugas sebelumnya], [Rekomendasi #1–#3 Tugas 3 dikerjakan (Bab 4.1–4.3)],
  [10], [_Environment_ tidak diganti], [Tetap PHP 8.2, Laravel 5.5, MySQL XAMPP],
  [11], [Satu lembar arsitektur], [Dokumen terpisah `arsitektur.html`; diagramnya juga ada di Bab 2 dan 6],
), caption: [Pemetaan ketentuan FP ke pekerjaan yang dilakukan.])

== Kerangka kerja: proses evolusi perangkat lunak

Materi 1 menggambarkan evolusi sebagai siklus yang dipicu oleh _change request_, diikuti _impact analysis_, _planning_, _implementation_, _test_, _release_, dan _feedback_. Laporan ini disusun mengikuti siklus tersebut. Setiap perubahan juga kami klasifikasikan menurut empat jenis pemeliharaan dari materi yang sama.

#figure(table(
  columns: (auto, 1fr, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [Jenis], [Definisi (Materi 1)], [Perubahan di proyek ini],
  [_Corrective_], [Memperbaiki kesalahan yang ditemukan], [SSRF IPv4 pendek, _crash_ S31, pesan error alamat pengirim (S20)],
  [_Adaptive_], [Menyesuaikan dengan kebutuhan atau lingkungan baru], [Upgrade 1.8.254; normalisasi IPv4 yang berlaku di Windows maupun Linux],
  [_Perfective_], [Meningkatkan sistem walau tidak ada kesalahan], [Auto-prioritas dan tag, SLA dan pengingat, Insights, tema modern],
  [_Preventive_], [Mencegah penurunan kualitas di masa depan], [_Extract Class_, test baru, _mutation test_, fitur berbasis _hook_ agar inti tidak tersentuh],
), caption: [Klasifikasi perubahan menurut jenis pemeliharaan.])

== Lingkungan

#table(
  columns: (auto, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [Komponen], [Keterangan],
  [Bahasa dan _framework_], [PHP 8.2.4, Laravel 5.5 (tidak diubah dari Tugas 3)],
  [Basis data], [MySQL (XAMPP). DB demo: `freescout_fp_before` (sebelum) dan `freescout_fp` (sesudah); DB test terpisah: `freescout-fp-test`],
  [Test], [PHPUnit 10.5 (sesudah), PHPUnit 9.5 (sebelum)],
  [Manajemen versi], [Git: repo utama dengan branch `tugas3-refactoring`, _worktree_ kedua dengan branch `fp-evolusi`],
  [Alat bantu], [`cc.php` (penghitung CC berbasis _tokenizer_ PHP, divalidasi terhadap angka Tugas 3), skrip demo `demo.sh`, Claude Code sebagai asisten pemrograman],
)

// ======================= BAB 2 =======================
= Kondisi Sistem Sebelum Evolusi

== Arsitektur

Sistem sebelum evolusi adalah FreeScout 1.8.240 ditambah hasil refactor Tugas 3. Alurnya hanya satu jalur: email pelanggan diambil oleh `FetchEmails`, disimpan ke MySQL, lalu ditampilkan di Web UI. Kotak merah putus-putus pada @g-arsitektur-sebelum menandai kebutuhan yang belum terpenuhi.

#figure(image("img/arsitektur_sebelum.svg", width: 92%), caption: [Arsitektur sistem sebelum evolusi.]) <g-arsitektur-sebelum>

== Tampilan

#shot("img/sebelum_daftar.jpg", [Daftar tiket sistem sebelum. Tiket "URGENT" tidak dibedakan dari tiket lain, dan tidak ada prioritas, tag, maupun indikator waktu tunggu.]) <g-sebelum-daftar>

#shot("img/sebelum_tiket.jpg", [Halaman tiket sistem sebelum. Tidak ada informasi prioritas, tenggat, atau kategori.]) <g-sebelum-tiket>

== Masalah yang ditemukan (_change request_)

#figure(table(
  columns: (auto, 1fr, auto),
  fill: (_, y) => if y == 0 { hdr },
  [CR], [Masalah], [Sumber],
  [CR-01], [Tertinggal 14 rilis (1.8.240 vs 1.8.254), termasuk perbaikan keamanan pada pencocokan Message-ID.], [Changelog upstream],
  [CR-02], [_Null dereference_: membalas email notifikasi dari jalur pelanggan menghasilkan `Attempt to read property "id" on null` dan email tidak diimpor (S31).], [Rekomendasi #1 Tugas 3],
  [CR-03], [SSRF: alamat pendek `127.0.1` (= 127.0.0.1) lolos pemeriksaan host. `SsrfProtectionTest` gagal.], [Rekomendasi #2 Tugas 3],
  [CR-04], [`FetchEmails` masih memuat aturan Message-ID dan deteksi _bounce_ yang bukan tanggung jawab utamanya.], [Rekomendasi #3 Tugas 3],
  [CR-05], [Agen harus membaca tiket satu per satu untuk menentukan urgensi. Tidak ada prioritas dan kategori otomatis.], [Kebutuhan pengguna],
  [CR-06], [Tidak ada target waktu balas (SLA) maupun pengingat untuk tiket yang terlalu lama menunggu.], [Kebutuhan pengguna],
  [CR-07], [Tidak ada ringkasan statistik layanan (beban, tren, ketepatan waktu).], [Kebutuhan pengguna],
  [CR-08], [Tampilan Bootstrap 3 bawaan terlihat kuno.], [Ketentuan FP],
), caption: [Daftar _change request_.])

Bukti CR-03 pada sistem sebelum:

```
$ .\demo ssrf          (bagian SEBELUM)
127.0.1
--- Expected
-''
+'https://127.0.1'
FAILURES!
Tests: 1, Assertions: 3, Failures: 1.
```

// ======================= BAB 3 =======================
= Analisis Dampak dan Perencanaan

== _Impact analysis_

#figure(table(
  columns: (auto, 1fr, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [CR], [Bagian yang terdampak], [Risiko],
  [CR-01], [Seluruh aplikasi; titik paling rawan adalah `FetchEmails.php`, karena upstream mengubah `processMessage()` versi asli sedangkan versi kami sudah dipecah menjadi 14 method.], [Tinggi: konflik _merge_ dan perubahan perilaku tersembunyi],
  [CR-02], [Cabang "balasan ke notifikasi" pada jalur pelanggan.], [Rendah; sudah dikunci S31],
  [CR-03], [`Helper::checkUrlHost()`, dipakai oleh semua fitur yang mengambil URL dari luar.], [Sedang: salah normalisasi bisa memblokir alamat yang sah],
  [CR-04], [`FetchEmails` dan unit test yang memanggil method publiknya.], [Sedang: modul lain bisa memanggil method publik],
  [CR-05–07], [Tabel baru, _event listener_, _command_, _controller_, _view_. Inti tidak diubah.], [Rendah jika dipasang lewat _event_ dan _hook_],
  [CR-08], [Seluruh tampilan.], [Rendah: hanya CSS dan _partial view_],
), caption: [Analisis dampak per _change request_.])

== Strategi

*Migrasi versi.* Materi 9 membedakan strategi _big bang_ dan bertahap. Upgrade kode kami lakukan secara _big bang_ dalam satu commit _merge_, karena 14 rilis tersebut saling bergantung. Risikonya ditekan dengan dua cara. Pertama, golden master direkam ulang pada 1.8.254 *asli* lalu dibandingkan dengan hasil _merge_. Kedua, sistem lama dan baru dijalankan berdampingan dengan data yang sama, sehingga hasilnya bisa dibandingkan langsung. Fitur baru tetap bisa dimatikan per fitur (misalnya `FP_TRIAGE_ENABLED=false`).

*Go/no-go dan rollback (Materi 9).* Sistem baru hanya boleh dipakai jika empat syarat terpenuhi: golden master lulus, test fitur lulus, tidak ada migrasi tertunda, dan sistem lama masih bisa dijalankan sebagai jalur mundur. Pemeriksaan ini dijalankan dengan `.\demo gonogo`. Saat menyusun rencana rollback, kami menemukan bahwa dua migrasi upstream tidak bisa dibalik dengan `migrate:rollback`. `update_attachment_tokens_in_bodies` mengganti token lampiran lama tanpa menyimpan nilai aslinya, dan `adjust_channel_id_columns` menghapus kolom `customers.channel_id` tanpa mengembalikan isinya. Karena itu rollback data memakai _backup_ `mysqldump` yang dibuat sebelum migrasi, bukan `migrate:rollback`. Rollback kode cukup kembali ke branch `tugas3-refactoring`.

*Prinsip _open/closed_.* FreeScout menyediakan _event_ Laravel (`CustomerCreatedConversation`, `CustomerReplied`) dan _hook_ Eventy (`menu.append`, `conversations_table.before_subject`, `conversation.after_subject`, `stylesheets`). Semua fitur baru menempel di titik-titik tersebut sehingga _upgrade_ upstream berikutnya tidak berbenturan dengan kode kami.

*Manajemen repositori (Materi 7).* Sistem sebelum tetap ada di branch `tugas3-refactoring` di repo utama. Sistem sesudah dikerjakan di _git worktree_ terpisah (`freescout-fp`, branch `fp-evolusi`), sehingga keduanya bisa dijalankan bersamaan untuk demo. Setiap langkah dicatat sebagai satu commit (Lampiran B).

*Verifikasi (Materi 5).* Kami membedakan dua jenis pengujian:
- _Regression testing_: memastikan perubahan tidak merusak fungsi lain. Alatnya golden master dan seluruh _suite_.
- _Retesting_ (_confirmation testing_): memastikan bug yang diperbaiki benar-benar hilang. Contohnya test SSRF dan skenario S31.

// ======================= BAB 4 =======================
= Implementasi

== Upgrade ke FreeScout 1.8.254 (CR-01)

Branch `origin/dist` (1.8.254) di-_merge_ ke kode hasil refactor. Git melaporkan konflik di `FetchEmails.php`, karena upstream mengubah blok-blok yang di Tugas 3 sudah kami pindahkan ke method lain. Setiap perubahan upstream kami baca (_reverse engineering_, Materi 8) lalu kami pasang di method yang sekarang memegang logika tersebut.

#figure(table(
  columns: (auto, 1fr, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [No], [Perubahan upstream], [Tempat kami memasangnya],
  [1], [Hash Message-ID notifikasi kini HMAC dari ID thread *dan* ID agen (`getNotificationMessageIdHash`)], [Cabang notifikasi memanggil `getVerifiedThreadId($id, $hash, $expected)`],
  [2], [Perbandingan hash _constant-time_ (`hash_equals`)], [`getVerifiedThreadId()` memakai `MailHelper::checkMessageIdHash()`],
  [3], [Berhenti jika thread asal notifikasi tidak ditemukan], [`break` setelah log "Message from: User"],
  [4], [Balasan lintas mailbox hanya diterima dari peserta percakapan], [Blok lintas mailbox setelah `findPrevThreadInMailbox()`],
  [5], [`@fwd` hanya dari agen *aktif* (termasuk alamat alternatif)], [`getForwardedAsCustomer()`],
  [6–8], [Agen dengan alamat pengirim salah kini menerima email pemberitahuan (`SendEmailReplyError`), di tiga tempat], [Cabang agen di `processMessage()`],
), caption: [Area konflik _merge_ dan penyelesaiannya.])

Golden master Tugas 3 direkam di 1.8.240, sehingga tidak bisa langsung dipakai. Rekaman baru dibuat dengan menjalankan 39 skenario yang sama pada FreeScout 1.8.254 *asli* (tanpa refactor). Kode hasil _merge_ kemudian harus menghasilkan keluaran yang identik dan lulus. Rekaman lama disimpan (`..._1.8.240.json`) untuk analisis perubahan perilaku:

#figure(table(
  columns: (auto, 1fr, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [Skenario], [1.8.240], [1.8.254],
  [S05 Message-ID sama, header berbeda], [Diimpor ulang sebagai thread baru (duplikat)], [Ditolak: "has been fetched before"],
  [S20 Alamat pengirim agen tidak cocok], [Menyarankan menambah alamat yang *sudah* terdaftar], [Menyarankan alamat pengirim yang sebenarnya],
  [S29 Balasan lintas mailbox dari bukan peserta], [Diterima dan dilampirkan ke percakapan orang lain], [Dicatat "not a participant", tidak dilampirkan ke percakapan tersebut],
  [S31 Balasan ke notifikasi dari jalur pelanggan], [_Error_: `Attempt to read property "id" on null`], [Thread tersimpan],
), caption: [Empat skenario yang perilakunya berubah karena upgrade; selebihnya identik.])

Keempat perubahan ini memang perbaikan yang disengaja oleh upstream, dan S31 sekaligus menuntaskan rekomendasi #1 Tugas 3.

== Perbaikan SSRF (CR-03)

`gethostbyname()` di Linux memperluas `127.1` menjadi `127.0.0.1`, sedangkan di Windows alamat itu dikembalikan apa adanya. Akibatnya bentuk pendek, oktal, dan desimal lolos dari daftar blokir. Kami menambahkan normalisasi yang berlaku di semua platform, mengikuti aturan `inet_aton`:

```php
// Helper::normalizeIpv4(): "127.1" -> "127.0.0.1", "0x7f.1" -> "127.0.0.1"
$parts = explode('.', $host);
foreach ($parts as $part) {
    if (stripos($part, '0x') === 0) {
        $number = hexdec(substr($part, 2));          // heksadesimal
    } elseif (strlen($part) > 1 && $part[0] === '0') {
        $number = octdec($part);                     // oktal
    } else {
        $number = (float)$part;                      // desimal
    }
    $numbers[] = $number;
}
// Bagian terakhir mengisi semua byte sisa: 127.1 = 127.0.0.1.
$last = array_pop($numbers);
...
return long2ip($ip + (int)$last);

// Helper::checkUrlHost(): hasil normalisasi ikut diperiksa
$host_ipv4 = self::normalizeIpv4($host);
if ($host_ipv4 && !in_array($host_ipv4, $hosts_to_check)) {
    $hosts_to_check[] = $host_ipv4;
}
```

Nilai batas yang diuji antara lain `4294967295` → `255.255.255.255`, `4294967296` → ditolak, dan `1.255.255` → `1.255.0.255`. Test juga mencakup alamat baru `127.1`, `0x7f.1`, dan `10.1`.

== Refactor lanjutan: _Extract Class_ (CR-04)

Aturan Message-ID dipindahkan ke `App\Misc\Fetch\MessageIdResolver`, dan deteksi _bounce_ ke `App\Misc\Fetch\BounceDetector`. Kedua class ini tidak bergantung pada database maupun konsol, sehingga bisa di-_unit test_ langsung. Method lama di `FetchEmails` *tetap ada* sebagai delegasi. Alasannya Hyrum's Law: method publik bisa saja dipakai modul pihak ketiga, jadi kontraknya tidak boleh hilang.

```php
public function getThreadIdFromMessageId($prefix, $message_id)
{
    return $this->messageIds()->threadIdFromMessageId($prefix, $message_id);
}

public function detectBounce($message, $attachments, $message_header)
{
    $detector = new BounceDetector(
        function ($text) { $this->logInfo($text); },  // log via FetchEmails
        function ($list) { return $this->formatEmailList($list); }
    );
    return $detector->detect($message, $attachments, $message_header);
}
```

Urutan log `BounceDetector` dijaga persis sama, karena golden master juga membandingkan keluaran konsol.

== Auto-prioritas dan tag otomatis (CR-05)

`ApplyAutoTriage` mendengarkan _event_ `CustomerCreatedConversation` dan `CustomerReplied`. Email _spam_, _bounce_, dan _auto-responder_ dilewati. `TriageService` mencari kata kunci sebagai *kata utuh* (regex Unicode `(?<![\p{L}\p{N}])kata(?![\p{L}\p{N}])`), sehingga "kirim" tidak cocok dengan "pengiriman". Aturannya ada di `config/fp.php`:

#figure(table(
  columns: (auto, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [Prioritas], [Contoh kata kunci],
  [Urgent (4)], [urgent, darurat, segera, secepatnya, tidak bisa login, akun diretas, gagal bayar, saldo terpotong],
  [High (3)], [refund, komplain, kecewa, rusak, belum sampai, terlambat, salah kirim, tidak sesuai, batalkan],
  [Low (1)], [terima kasih atas, saran, masukan, testimoni],
  [Tag], [Pembayaran, Pengiriman, Akun, Keluhan, Garansi, Penjualan (masing-masing dengan daftar kata kunci)],
), caption: [Ringkasan aturan triage.])

```php
// TriageService::apply(): prioritas hanya NAIK, tidak pernah turun
if ($result['priority'] !== null) {
    $current = $conversation->priority !== null ? $conversation->getPriority() : null;
    if ($current === null || $result['priority'] > $current) {
        $conversation->setMeta(self::META_KEY, [            // disimpan untuk penjelasan di UI
            'priority' => $result['priority'], 'keywords' => $result['keywords'],
            'thread_id' => $thread->id,
        ]);
        $conversation->changePriority($result['priority']);  // API prioritas bawaan 1.8.254
    }
}
```

Fitur ini memakai kolom `priority` yang baru tersedia di 1.8.254, sehingga upgrade di Bab 4.1 juga menjadi prasyarat fitur. Tag disimpan di tabel baru `conversation_tags`. Selama uji coba kami menemukan satu _false positive_: kata "promo" membuat tiket "gagal bayar… promo berakhir" ikut diberi tag Penjualan. Kata tersebut dihapus dari aturan (commit `f005a9f1`).

== SLA dan pengingat (CR-06)

`SlaService` menghitung tenggat sejak balasan terakhir pelanggan yang belum dibalas agen. Targetnya Urgent 4 jam, High 8, Normal 24, dan Low 48 jam. Tiket berstatus:
- *aman* sebelum 75% waktu terpakai;
- *hampir* sejak 75% waktu terpakai sampai tepat di batas;
- *terlewati* setelah batas.

Perintah `php artisan fp:sla-remind`, yang dijadwalkan tiap 15 menit, mengirim email ke agen yang ditugaskan (atau ke semua agen mailbox jika tiket belum ditugaskan). Status yang sudah diingatkan dicatat di meta tiket, sehingga satu tiket hanya diingatkan sekali per status.

Keluaran `php artisan fp:sla-remind --dry-run` pada data demo:

#figure(table(
  columns: (auto, 1fr, auto, auto, auto, auto),
  fill: (_, y) => if y == 0 { hdr },
  [Tiket], [Subjek], [Prioritas], [SLA], [Waktu], [Agen],
  [\#24], [URGENT: tidak bisa bayar pakai virtual account], [Urgent], [TERLEWATI], [Lewat SLA 2j 22m], [–],
  [\#27], [Penawaran harga laptop untuk sekolah], [Normal], [TERLEWATI], [Lewat SLA 2j 22m], [–],
  [\#23], [Barang tidak sesuai deskripsi], [Urgent], [TERLEWATI], [Lewat SLA 1j 22m], [Rina Wulandari],
  [\#25], [Refund pesanan \#1250 belum diproses], [High], [HAMPIR], [SLA 38m], [–],
), caption: [Tiket yang akan diingatkan (mode _dry run_, tidak mengirim email).])

== Dashboard Insights (CR-07)

Halaman `/insights` (`InsightsController` dan `StatsService`) hanya menampilkan mailbox yang boleh dilihat pengguna. Isinya:
- KPI: tiket terbuka, SLA terlewati, tiket baru hari ini, rata-rata balasan pertama, dan persentase balasan pertama sesuai SLA;
- grafik tiket masuk vs selesai 14 hari;
- _donut_ status SLA;
- distribusi prioritas dan tag;
- beban kerja agen;
- tabel "Perlu segera dibalas".

Grafik digambar dengan SVG di sisi server, tanpa pustaka tambahan.

== Antarmuka modern (CR-08)

`FpServiceProvider` mendaftarkan semua elemen tampilan lewat _hook_:

#figure(table(
  columns: (auto, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [_Hook_], [Fungsi],
  [`stylesheets` (filter)], [Menambahkan `public/css/fp-theme.css`: navbar gelap, kartu, tipografi, warna tag],
  [`menu.append`, `menu.selected`], [Menu _Insights_ di navbar],
  [`conversations_table.preload_table_data`], [Memuat tag semua tiket di halaman dengan satu _query_ (menghindari N+1)],
  [`conversations_table.before_subject`], [_Badge_ prioritas, SLA, dan tag di daftar tiket],
  [`conversation.after_subject`], [Panel tiket: status SLA, alasan prioritas otomatis, tag],
), caption: [_Hook_ yang dipakai untuk antarmuka baru.])

Hasil `git diff --stat` menunjukkan bahwa di luar `FetchEmails` (hasil _merge_ dan _Extract Class_), file inti yang tersentuh hanya `Helper.php` (perbaikan SSRF), dua baris di `EventServiceProvider`, satu baris di `config/app.php`, lima baris di `Console/Kernel.php`, dan dua baris di `routes/web.php`. Sisanya 17 file baru.

// ======================= BAB 5 =======================
= Pengujian

== _Regression testing_: golden master

Golden master menjalankan 39 skenario email melalui `processMessage()` dan membandingkan baris database, keluaran konsol, dan pesan yang ditandai _seen_. Skenario mencakup email baru, balasan, notifikasi agen, _bounce_, `@fwd`, duplikat, lintas mailbox, dan jalur error. Rekaman dibuat pada 1.8.254 asli, lalu dijalankan pada kode kami setelah _merge_ dan setelah _Extract Class_. Keduanya lulus.

```
$ .\demo golden
OK (1 test, 2 assertions)          # 39 skenario identik dengan FreeScout 1.8.254 asli
```

Saat golden master dijalankan, fitur triage dimatikan (`fp.triage.enabled = false`). Dengan begitu, yang dibandingkan murni perilaku inti FreeScout, dan fitur baru diuji oleh test-nya sendiri.

== _Retesting_ perbaikan error

#figure(table(
  columns: (auto, 1fr, auto, auto),
  fill: (_, y) => if y == 0 { hdr },
  [Error], [Test], [Sebelum], [Sesudah],
  [SSRF `127.0.1`], [`SsrfProtectionTest` + kasus baru `127.1`, `0x7f.1`, `10.1`, dan nilai batas `normalizeIpv4`], [gagal], [lulus],
  [_Crash_ S31], [Skenario S31 di golden master], [_error_], [thread tersimpan],
  [Validasi pengirim], [S05, S20, S29 di golden master], [diterima / pesan salah], [ditolak / pesan benar],
), caption: [Hasil _retesting_.])

```
$ .\demo ssrf          (bagian SESUDAH)
..                                                                  2 / 2 (100%)
OK (2 tests, 50 assertions)
```

== Test untuk fitur baru dan class baru

#figure(table(
  columns: (auto, auto, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [File test], [Jenis], [Yang diuji],
  [`TriageServiceTest`], [unit], [Level tertinggi menang, frasa, kata utuh ("kirim" vs "pengiriman"), HTML dan huruf besar diabaikan, tanpa aturan = tanpa prioritas],
  [`SlaServiceTest`], [unit], [Nilai batas High 8 jam: 359 menit aman, 360 hampir (75%), 480 masih hampir, 481 terlewati; SLA per prioritas; label],
  [`AutoTriageFetchTest`], [integrasi], [Email lewat `processMessage()` sungguhan → _event_ → prioritas dan tag; balasan hanya menaikkan; fitur bisa dimatikan; halaman Insights],
  [`MessageIdResolverTest`], [unit], [Hash valid diterima (dengan dan tanpa awalan `FS_`), hash palsu ditolak, delegasi = class asli],
  [`SsrfProtectionTest`], [unit], [Bentuk IPv4 pendek, oktal, heksadesimal; nilai batas],
), caption: [Test baru.])

Untuk _test selection_ berbasis dampak (Materi 5), perintah `.\demo unit` hanya menjalankan test yang menyentuh bagian yang berubah. Seluruh _suite_ dijalankan sebelum setiap commit:

```
$ php vendor/bin/phpunit
OK (103 tests, 405 assertions)
```

== _Mutation testing_

Untuk memastikan test benar-benar menjaga nilai batas SLA, kami menyuntikkan mutan pada `SlaService`. Mutan ini membuat tiket yang tepat berada di batas waktu dianggap sudah terlewati:

```
-        if ($minutes < 0) {
+        if ($minutes <= 0) {

SlaServiceTest dengan mutan:
Failed asserting that two strings are identical.
C:\Users\DURIAN\freescout-fp\tests\Unit\SlaServiceTest.php:41
FAILURES!  Tests: 4, Assertions: 12, Failures: 1.
```

Mutan tertangkap oleh assertion nilai batas 480 menit. Setelah itu mutan dicabut otomatis oleh skrip demo.

== Evaluasi auto triage

Test unit hanya memastikan aturan berjalan sesuai yang ditulis. Test unit tidak menjawab seberapa tepat aturan itu untuk email sungguhan. Untuk itu kami mengikuti Materi 4. Sebanyak 36 email pelanggan dilabeli manual oleh kelompok sebelum skrip dijalankan, lalu dianalisis dengan `TriageService::analyze()` (`.\demo evaluasi`). Kelas positif adalah tiket yang perlu cepat ditangani (_High_ atau _Urgent_).

#figure(table(
  columns: (auto, auto, auto),
  fill: (_, y) => if y == 0 { hdr },
  [], [Diprediksi tinggi], [Diprediksi tidak],
  [Benar tinggi], [TP = 14], [FN = 4],
  [Benar tidak], [FP = 1], [TN = 17],
), caption: [_Confusion matrix_ prioritas. Precision 0,93, recall 0,78, F1 0,85.])

Kami tidak memakai _accuracy_ saja karena data seperti ini cenderung tidak seimbang. Precision yang tinggi berarti alarm "penting" jarang salah. Recall 0,78 berarti sekitar satu dari lima tiket penting belum terdeteksi, misalnya "Gelas yang datang pecah semua" (sinonim di luar daftar kata kunci) dan "lupa kata sandi". Satu-satunya FP adalah "Bukan urgent kok…", yaitu negasi yang tidak dipahami pencocokan kata kunci.

#figure(table(
  columns: (1fr, auto, auto, auto),
  align: (left, right, right, right),
  fill: (_, y) => if y == 0 { hdr },
  [Tag Penjualan], [Precision], [Recall], [F1],
  [Sebelum `f005a9f1` (ada "promo")], [0,75], [1,00], [0,86],
  [Sesudah], [1,00], [0,67], [0,80],
  [_Micro-average_ semua tag, sebelum → sesudah], [0,83 → 0,87], [0,85 → 0,79], [0,84 → 0,83],
), caption: [Dampak penghapusan kata "promo".])

Perbaikan `f005a9f1` ternyata adalah _trade-off_, bukan perbaikan murni. Precision naik, tetapi email yang memang menanyakan promo tidak lagi ditandai Penjualan. Kami mempertahankan perubahan ini karena tag yang sering salah membuat agen berhenti memercayai fitur. Keputusan ini sekarang didasarkan pada angka, bukan perkiraan. Label dibuat oleh kelompok dan datanya hanya 36 email, sehingga angka di atas adalah indikasi, bukan klaim umum.

// ======================= BAB 6 =======================
= Hasil: Sistem Sesudah Evolusi

== Arsitektur

#figure(image("img/arsitektur_sesudah.svg", width: 92%), caption: [Arsitektur sistem sesudah evolusi. Kotak dan panah biru adalah bagian baru.])

== Tampilan sebelum dan sesudah

#shot("img/sesudah_daftar.jpg", [Daftar tiket sistem sesudah (bandingkan dengan @g-sebelum-daftar). Setiap tiket memiliki _badge_ prioritas, tag berwarna, dan status SLA. Tiket \#31 dikirim saat uji dengan perintah `.\demo kirim`.])

Email yang sama dikirim ke kedua sistem dengan `.\demo kirim`:

```
== SEBELUM ==
Tiket #31 dibuat di mailbox Support
  Prioritas : - (sistem lama tidak punya prioritas otomatis)
  Tag       : -
== SESUDAH ==
Tiket #31 dibuat di mailbox Support
  Prioritas : Urgent
  Tag       : Akun, Pembayaran
```

#shot("img/sesudah_tiket.jpg", [Halaman tiket sistem sesudah (bandingkan dengan @g-sebelum-tiket). Panel menampilkan SLA yang terlewati, target 4 jam, prioritas otomatis beserta kata kunci penyebabnya, dan tag.])

#shot("img/sesudah_insights_1.jpg", [Dashboard Insights (bagian atas): KPI, tren tiket 14 hari, dan status SLA.])

#shot("img/sesudah_insights_2.jpg", [Dashboard Insights (bagian bawah): distribusi prioritas, topik dari tag otomatis, beban agen, dan tiket yang perlu segera dibalas.])

== Metrik

#figure(table(
  columns: (1fr, auto, auto),
  align: (left, right, right),
  fill: (_, y) => if y == 0 { hdr },
  [`processMessage()`], [CC], [Baris],
  [1.8.240 asli], [139], [727],
  [Tugas 3 (refactor)], [65], [371],
  [1.8.254 upstream asli], [161], [811],
  [*FP (merge + refactor)*], [*84*], [*462*],
), caption: [_Cyclomatic complexity_ `processMessage()`, dihitung dengan `cc.php`.])

`cc.php` menghasilkan angka 139 dan 65 yang sama persis dengan pengukuran Tugas 3, sehingga keempat angka di atas bisa dibandingkan satu sama lain.

Dalam 14 rilis, upstream menaikkan CC dari 139 menjadi 161. Ini contoh nyata kompleksitas yang terus bertambah ketika sistem terus berubah tanpa upaya aktif untuk menguranginya. Versi kami juga naik (65 → 84) karena memuat semua logika keamanan baru dari upstream, tetapi tetap sekitar setengah dari versi upstream.

#figure(table(
  columns: (1fr, auto, auto),
  align: (left, right, right),
  fill: (_, y) => if y == 0 { hdr },
  [File baru], [Baris], [Method],
  [`app/Misc/Fetch/MessageIdResolver.php`], [106], [4],
  [`app/Misc/Fetch/BounceDetector.php`], [108], [2],
  [`app/Fp/Triage/TriageService.php`], [148], [7],
  [`app/Fp/Sla/SlaService.php`], [162], [7],
  [`app/Fp/Insights/StatsService.php`], [242], [12],
  [`app/Providers/FpServiceProvider.php`], [75], [2],
), caption: [Ukuran komponen baru.])

// ======================= BAB 7 =======================
= Kesimpulan

== Kesimpulan

+ Siklus evolusi lengkap (_change request_ sampai _release_) berhasil dijalankan pada FreeScout. Delapan _change request_ diselesaikan, mencakup keempat jenis pemeliharaan.
+ Upgrade 14 rilis bisa di-_merge_ ke kode yang sudah di-_refactor_ berat tanpa kehilangan perilaku upstream. Golden master yang direkam ulang pada versi asli menjadi bukti bahwa 39 skenario identik. Empat perbedaan terhadap 1.8.240 semuanya adalah perbaikan yang disengaja.
+ Tiga rekomendasi teratas Tugas 3 selesai: S31 hilang lewat upgrade, SSRF diperbaiki dan test-nya lulus, dan _Extract Class_ dilakukan dengan delegasi.
+ Tiga fungsi baru dan tema modern dipasang lewat _event_ dan _hook_. Perubahan pada file inti hanya beberapa baris, sehingga upgrade berikutnya lebih mudah.
+ Jumlah test naik dari 50 (1 gagal) menjadi 103 yang semuanya lulus. _Mutation test_ menunjukkan nilai batas SLA benar-benar terjaga.

== Keterbatasan

- Triage berbasis kata kunci sehingga belum memahami konteks kalimat. Hasil evaluasi: recall prioritas 0,78; negasi ("bukan urgent") dan sinonim ("pecah") masih salah.
- SLA dihitung dengan jam kalender, belum jam kerja dan hari libur.
- Statistik Insights dihitung setiap kali halaman dibuka, belum di-_cache_.
- CC `processMessage()` masih 84. Blok pencarian thread lintas mailbox bisa diekstrak lebih lanjut.

== Rencana pengembangan berikutnya

#figure(table(
  columns: (auto, 1fr, auto),
  fill: (_, y) => if y == 0 { hdr },
  [No], [Rekomendasi], [Prioritas],
  [1], [Ekstrak pencarian thread sebelumnya ke `PrevThreadResolver` (sisa rekomendasi #3 Tugas 3) untuk menurunkan CC `processMessage()`.], [Sedang],
  [2], [Kalender jam kerja dan hari libur untuk SLA.], [Sedang],
  [3], [Aturan triage yang bisa diatur dari halaman pengaturan, bukan file konfigurasi.], [Sedang],
  [4], [Memindahkan fitur FP ke modul FreeScout (`Modules/`) agar bisa dipasang dan dilepas terpisah.], [Rendah],
  [5], [Menjalankan golden master, unit test, dan _mutation test_ di CI untuk setiap _pull request_.], [Sedang],
), caption: [Rekomendasi berikutnya.])

// ======================= LAMPIRAN =======================
#heading(numbering: none)[Lampiran A · Cara Menjalankan dan Demo]

Semua perintah dijalankan dari folder `FP EPL\demo` di PowerShell. Skrip `demo.cmd` memanggil Git Bash.

#table(
  columns: (auto, 1fr),
  fill: (_, y) => if y == 0 { hdr },
  [Perintah], [Fungsi],
  [`.\demo siap`], [Migrasi dan isi data demo yang sama di kedua sistem (waktu relatif terhadap sekarang)],
  [`.\demo sebelum`], [Server sistem sebelum: http://127.0.0.1:8000 (DB `freescout_fp_before`)],
  [`.\demo sesudah`], [Server sistem sesudah: http://127.0.0.1:8001 (DB `freescout_fp`)],
  [`.\demo kirim ["judul"] ["isi"]`], [Kirim satu email pelanggan ke kedua sistem lewat `processMessage()`],
  [`.\demo sla`], [Daftar tiket yang lewat atau hampir lewat SLA (_dry run_)],
  [`.\demo ssrf`], [Test SSRF di kedua sistem],
  [`.\demo golden` / `unit` / `semua`], [Golden master / test fitur baru / seluruh _suite_],
  [`.\demo mutan`], [_Mutation test_ batas SLA],
  [`.\demo metrik` / `log` / `merge`], [CC dan ukuran kode / riwayat commit / _diff_ `FetchEmails`],
)

Akun demo: `admin@demo.test`, `rina@tokokita.test`, `bayu@tokokita.test` (kata sandi `demo12345`). Sistem sebelum dijalankan dengan `SESSION_COOKIE` berbeda, sehingga login di kedua port bisa aktif bersamaan.

#heading(numbering: none)[Lampiran B · Riwayat Commit]

```
$ git log --oneline --first-parent tugas3-refactoring..fp-evolusi
f005a9f1 fix(triage): drop 'promo' from Penjualan tag (false positive)
850476e0 refactor: Extract Class MessageIdResolver and BounceDetector from FetchEmails
6e4f5973 feat: auto triage, SLA, insights dashboard and modern theme
bb0bd912 fix(ssrf): normalize short IPv4 forms on every platform
d5ae7645 test: re-record golden master on FreeScout 1.8.254
136d9f07 Merge FreeScout 1.8.254 (origin/dist) into fp-evolusi
```

#heading(numbering: none)[Lampiran C · Peran AI]

Claude Code digunakan sebagai asisten untuk membaca _diff_ upstream, menyusun penyelesaian konflik, menulis kode fitur dan test, serta menyiapkan skrip demo. Setiap perubahan diverifikasi kelompok dengan golden master, seluruh _suite_ test, dan pengecekan langsung di browser sebelum di-commit. Keputusan ruang lingkup (upgrade, tiga fitur, tema menyeluruh) diambil oleh kelompok.
