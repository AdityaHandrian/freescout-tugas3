<?php
/**
 * FP EPL Kelompok 8: evaluasi auto triage dengan confusion matrix,
 * precision, recall, dan F1 (Materi 4, Software Defect).
 *
 * Usage:  php eval_triage.php <freescout_root>
 *
 * Dataset: 36 email pelanggan yang dilabeli manual oleh kelompok
 * (label = keputusan agen CS, ditetapkan SEBELUM skrip dijalankan).
 * Tidak menyentuh database: hanya TriageService::analyze().
 *
 * Dijalankan dua kali:
 *   - aturan SEBELUM perbaikan f005a9f1 (kata 'promo' masih di tag Penjualan)
 *   - aturan SESUDAH (config/fp.php saat ini)
 */

$root = rtrim($argv[1] ?? '', '\\/');
if (!$root || !is_file($root.'/artisan')) {
    fwrite(STDERR, "Usage: php eval_triage.php <freescout_root>\n");
    exit(1);
}
chdir($root);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Fp\Triage\TriageService;

// [subjek, isi, perlu cepat (High/Urgent)?, tag yang benar]
$dataset = [
    ['Tidak bisa login sejak pagi', 'Akun saya tidak bisa login, padahal harus bayar tagihan hari ini.', true, ['Akun', 'Pembayaran']],
    ['Paket belum sampai', 'Pesanan INV-1021 sudah 7 hari belum sampai, resi tidak bergerak.', true, ['Pengiriman']],
    ['Barang rusak', 'Blender yang saya terima rusak, tutupnya retak. Saya minta refund.', true, ['Keluhan', 'Pembayaran']],
    ['Tanya harga grosir', 'Berapa harga grosir untuk pembelian 50 pcs?', false, ['Penjualan']],
    ['Terima kasih', 'Terima kasih atas bantuannya kemarin, masalah sudah beres.', false, []],
    ['Saldo terpotong dua kali', 'Saldo saya terpotong dua kali untuk satu transaksi, mohon dicek.', true, ['Pembayaran']],
    ['Ada promo akhir tahun?', 'Halo, apakah ada promo akhir tahun untuk produk dapur?', false, ['Penjualan']],
    ['Kode promo ditolak', 'Kode promo yang saya dapat dari email ditolak saat pembayaran.', false, ['Pembayaran']],
    ['Berhenti langganan', 'Tolong berhenti kirim email promo ke saya.', false, []],
    ['Akun diretas', 'Sepertinya akun saya diretas, ada pesanan yang bukan saya buat.', true, ['Akun']],
    ['Klaim garansi setrika', 'Setrika baru 2 bulan sudah mati, bagaimana cara klaim garansi?', false, ['Garansi']],
    ['Salah kirim warna', 'Saya pesan warna hitam tapi yang dikirim putih.', true, ['Pengiriman', 'Keluhan']],
    ['Ganti alamat', 'Bisa ganti alamat pengiriman untuk pesanan yang belum dikirim?', false, ['Pengiriman']],
    ['Stok tersedia?', 'Apakah stok kursi lipat masih ada?', false, ['Penjualan']],
    ['Status masih menunggu', 'Saya sudah transfer lewat virtual account tapi status masih menunggu pembayaran.', true, ['Pembayaran']],
    ['Lupa kata sandi', 'Saya lupa kata sandi dan email reset tidak pernah masuk.', true, ['Akun']],
    ['Kurir kasar', 'Saya kecewa, kurirnya kasar dan paket dilempar ke pagar.', true, ['Pengiriman', 'Keluhan']],
    ['Saran fitur', 'Saran saya tambahkan fitur wishlist di aplikasi.', false, []],
    ['Mau jadi reseller', 'Bagaimana syarat menjadi reseller resmi?', false, ['Penjualan']],
    ['Error saat checkout', 'Setiap checkout muncul error 500, tidak bisa belanja.', true, ['Pembayaran']],
    ['Dana belum kembali', 'Pengembalian dana untuk pesanan yang dibatalkan belum masuk ke rekening.', true, ['Pembayaran']],
    ['Pesanan batal sendiri', 'Uang sudah saya kirim tapi pesanan tiba-tiba batal sendiri.', true, ['Pembayaran']],
    ['Gelas pecah', 'Gelas yang datang pecah semua.', true, ['Keluhan']],
    ['Bukan urgent', 'Bukan urgent kok, cuma mau tanya jam operasional CS.', false, []],
    ['Minta invoice', 'Bisa minta invoice atas nama PT untuk pembelian kemarin?', false, ['Pembayaran']],
    ['OTP tidak masuk', 'Kode OTP tidak pernah masuk ke HP saya, jadi tidak bisa masuk.', true, ['Akun']],
    ['Diskon member', 'Apakah member dapat diskon tambahan?', false, ['Penjualan']],
    ['Testimoni', 'Produk bagus, pengiriman cepat. Ini testimoni saya.', false, []],
    ['Pesanan terlambat', 'Pesanan saya terlambat, padahal dipakai untuk acara besok.', true, ['Pengiriman']],
    ['CS palsu?', 'Ada yang mengaku CS toko dan meminta transfer, apakah ini penipuan?', true, []],
    ['Jadwal servis', 'Kapan teknisi bisa datang untuk servis mesin cuci yang masih garansi?', false, ['Garansi']],
    ['Ongkir ke Jayapura', 'Berapa ongkir ke Jayapura?', false, ['Pengiriman']],
    ['Ukuran tidak sesuai', 'Sepatu yang datang ukurannya tidak sesuai pesanan, mau tukar.', true, ['Keluhan']],
    ['Batalkan pesanan', 'Tolong batalkan pesanan INV-1088, saya salah pilih.', true, []],
    ['Bukti transfer', 'Berikut bukti transfer untuk pesanan INV-1090.', false, ['Pembayaran']],
    ['Promo gratis ongkir', 'Promo gratis ongkir masih berlaku?', false, ['Penjualan', 'Pengiriman']],
];

$priority_rules = (array)config('fp.triage.priority_rules');
$tag_rules = (array)config('fp.triage.tags');
$tag_names = array_keys($tag_rules);

$old_tag_rules = $tag_rules;
$old_tag_rules['Penjualan'][] = 'promo';

$f = function ($x) { return $x === null ? '  -  ' : sprintf('%5.2f', $x); };
$ratio = function ($a, $b) { return $b ? $a / $b : null; };
$f1 = function ($p, $r) { return ($p === null || $r === null || $p + $r == 0) ? null : 2 * $p * $r / ($p + $r); };
$judul = function ($s) { printf("\n\033[1;33m== %s ==\033[0m\n", $s); };

$evaluate = function ($tag_rules) use ($dataset, $priority_rules, $tag_names) {
    $triage = new TriageService($priority_rules, $tag_rules);
    $cm = ['TP' => 0, 'FP' => 0, 'FN' => 0, 'TN' => 0];
    $tags = array_fill_keys($tag_names, ['TP' => 0, 'FP' => 0, 'FN' => 0]);
    $errors = [];
    foreach ($dataset as $i => list($subject, $body, $urgent, $truth)) {
        $r = $triage->analyze($subject, $body);
        $pred = $r['priority'] !== null && $r['priority'] >= 3;
        $cm[$pred ? ($urgent ? 'TP' : 'FP') : ($urgent ? 'FN' : 'TN')]++;
        if ($pred !== $urgent) {
            $errors[] = sprintf('#%-2d %s prioritas  "%s"%s', $i + 1, $pred ? 'FP' : 'FN', $subject,
                $r['keywords'] ? '  (kata kunci: '.implode(', ', $r['keywords']).')' : '');
        }
        foreach ($tag_names as $tag) {
            $p = in_array($tag, $r['tags']);
            $t = in_array($tag, $truth);
            if ($p && $t) $tags[$tag]['TP']++;
            elseif ($p) { $tags[$tag]['FP']++; $errors[] = sprintf('#%-2d FP tag %-10s "%s"', $i + 1, $tag, $subject); }
            elseif ($t) { $tags[$tag]['FN']++; $errors[] = sprintf('#%-2d FN tag %-10s "%s"', $i + 1, $tag, $subject); }
        }
    }

    return [$cm, $tags, $errors];
};

list($cm_old, $tags_old) = $evaluate($old_tag_rules);
list($cm, $tags, $errors) = $evaluate($tag_rules);

$n = count($dataset);
$judul("Dataset: $n email berlabel manual, positif = perlu cepat (High/Urgent)");
$p = $ratio($cm['TP'], $cm['TP'] + $cm['FP']);
$r = $ratio($cm['TP'], $cm['TP'] + $cm['FN']);
printf("                     diprediksi tinggi   diprediksi tidak\n");
printf("  benar tinggi       TP = %-3d           FN = %-3d\n", $cm['TP'], $cm['FN']);
printf("  benar tidak        FP = %-3d           TN = %-3d\n\n", $cm['FP'], $cm['TN']);
printf("  Precision %s   Recall %s   F1 %s   Accuracy %s\n", $f($p), $f($r), $f($f1($p, $r)),
    $f($ratio($cm['TP'] + $cm['TN'], $n)));

$judul('Tag: aturan SEBELUM perbaikan (ada "promo") vs SESUDAH');
printf("  %-11s  %-22s  %-22s\n", '', 'SEBELUM  P     R     F1', 'SESUDAH  P     R     F1');
$sum = ['old' => ['TP' => 0, 'FP' => 0, 'FN' => 0], 'new' => ['TP' => 0, 'FP' => 0, 'FN' => 0]];
foreach ($tag_names as $tag) {
    $row = '';
    foreach (['old' => $tags_old[$tag], 'new' => $tags[$tag]] as $k => $c) {
        foreach ($c as $m => $v) $sum[$k][$m] += $v;
        $tp = $ratio($c['TP'], $c['TP'] + $c['FP']);
        $tr = $ratio($c['TP'], $c['TP'] + $c['FN']);
        $row .= sprintf('       %s %s %s  ', $f($tp), $f($tr), $f($f1($tp, $tr)));
    }
    printf("  %-11s%s\n", $tag, $row);
}
$row = '';
foreach ($sum as $c) {
    $tp = $ratio($c['TP'], $c['TP'] + $c['FP']);
    $tr = $ratio($c['TP'], $c['TP'] + $c['FN']);
    $row .= sprintf('       %s %s %s  ', $f($tp), $f($tr), $f($f1($tp, $tr)));
}
printf("  %-11s%s\n", 'micro-avg', $row);

$judul('Kesalahan (aturan SESUDAH)');
foreach ($errors as $e) {
    echo '  '.$e."\n";
}
echo "\n  Catatan: label dibuat kelompok, 36 email saja; angka ini indikasi, bukan klaim umum.\n";
