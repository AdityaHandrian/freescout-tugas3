<?php

/*
|--------------------------------------------------------------------------
| FP EPL Kelompok 8: auto triage, SLA and insights.
|--------------------------------------------------------------------------
|
| Keywords are matched case-insensitively as whole words/phrases in the
| subject and body of the first customer email (and of customer replies,
| which may only raise the priority).
|
| Priority keys are the levels of APP_PRIORITIES (default:
| 1 Low, 2 Normal, 3 High, 4 Urgent).
|
*/

return [

    'triage' => [
        'enabled' => env('FP_TRIAGE_ENABLED', true),

        // Level => keywords. The highest matching level wins.
        'priority_rules' => [
            4 => [
                'urgent', 'darurat', 'segera', 'asap', 'secepatnya',
                'tidak bisa login', 'tidak bisa masuk', 'akun diretas', 'diretas', 'hack',
                'penipuan', 'gagal bayar', 'saldo terpotong', 'uang hilang', 'down', 'error 500',
            ],
            3 => [
                'refund', 'pengembalian dana', 'komplain', 'kecewa', 'rusak', 'cacat',
                'belum sampai', 'terlambat', 'salah kirim', 'tidak sesuai', 'batalkan',
            ],
            1 => [
                'terima kasih atas', 'saran', 'masukan', 'testimoni', 'newsletter', 'info promo',
            ],
        ],

        // Tag => keywords. Every matching tag is added.
        'tags' => [
            'Pembayaran' => ['bayar', 'pembayaran', 'transfer', 'refund', 'invoice', 'tagihan', 'pengembalian dana', 'virtual account', 'saldo'],
            'Pengiriman' => ['kirim', 'dikirim', 'pengiriman', 'paket', 'resi', 'kurir', 'belum sampai', 'ongkir', 'salah kirim'],
            'Akun'       => ['login', 'password', 'kata sandi', 'akun', 'otp', 'verifikasi', 'diretas'],
            'Keluhan'    => ['kecewa', 'komplain', 'rusak', 'cacat', 'tidak sesuai', 'buruk'],
            'Garansi'    => ['garansi', 'servis', 'klaim'],
            'Penjualan'  => ['harga', 'penawaran', 'grosir', 'diskon', 'promo', 'stok', 'reseller'],
        ],
    ],

    'sla' => [
        // Hours to the first reply / next reply to the customer, per priority level.
        'hours' => [
            4 => 4,
            3 => 8,
            2 => 24,
            1 => 48,
        ],
        // Share of the SLA time after which the ticket is "almost due".
        'warning_ratio' => 0.75,
    ],
];
