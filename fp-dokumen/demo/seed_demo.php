<?php
/**
 * FP EPL Kelompok 8: demo data, the same for the system BEFORE and AFTER.
 *
 * Usage:  php seed_demo.php <freescout_root>
 *   before: php seed_demo.php C:\Users\DURIAN\freescout     (FreeScout 1.8.240, Tugas 3)
 *   after:  php seed_demo.php C:\Users\DURIAN\freescout-fp  (FreeScout 1.8.254 + FP)
 *
 * The database is taken from DB_DATABASE (environment or .env of the root)
 * and is RESET. The script refuses databases whose name contains neither
 * "test" nor "fp".
 *
 * Customer emails go through FetchEmails::processMessage(), the real import
 * pipeline, so on the AFTER system the auto triage runs by itself.
 * Agent replies and closing are written directly (as the web UI would do).
 * All dates are relative to "now", so the dashboard looks alive on demo day.
 */

$root = rtrim($argv[1] ?? '', '\\/');
if (!$root || !is_file($root.'/artisan')) {
    fwrite(STDERR, "Usage: php seed_demo.php <freescout_root>\n");
    exit(1);
}
chdir($root);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$db_name = config('database.connections.'.config('database.default').'.database');
if (stripos($db_name, 'test') === false && stripos($db_name, 'fp') === false) {
    fwrite(STDERR, "Refusing to reset database '$db_name'.\n");
    exit(1);
}

use App\Console\Commands\FetchEmails;
use App\Conversation;
use App\Mailbox;
use App\Thread;
use App\User;
use Carbon\Carbon;
use Illuminate\Console\OutputStyle;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Webklex\PHPIMAP\Message;

config([
    'mail.driver' => 'log',
    'app.use_mail_date_on_fetching' => true,
    'queue.default' => 'sync',
    'broadcasting.default' => 'log',
]);
new \Webklex\PHPIMAP\ClientManager();

// 1. Reset database (keep migrations).
$db = \DB::connection();
$db->statement('SET FOREIGN_KEY_CHECKS=0');
foreach ($db->select('SHOW TABLES') as $row) {
    $table = array_values((array)$row)[0];
    if (!in_array($table, ['migrations', 'ltm_translations'])) {
        $db->statement('TRUNCATE TABLE `'.$table.'`');
    }
}
$db->statement('SET FOREIGN_KEY_CHECKS=1');
\Cache::flush();

// 2. Users and mailboxes.
$make_user = function ($first, $last, $email, $role) {
    $user = new User();
    $user->first_name = $first;
    $user->last_name = $last;
    $user->email = $email;
    $user->password = \Hash::make('demo12345');
    $user->role = $role;
    $user->save();

    return $user;
};
$admin = $make_user('Admin', 'Demo', 'admin@demo.test', User::ROLE_ADMIN);
$rina = $make_user('Rina', 'Wulandari', 'rina@tokokita.test', User::ROLE_USER);
$bayu = $make_user('Bayu', 'Pratama', 'bayu@tokokita.test', User::ROLE_USER);
$agents = [$admin, $rina, $bayu];

$make_mailbox = function ($name, $email) use ($agents) {
    $mailbox = new Mailbox();
    $mailbox->name = $name;
    $mailbox->email = $email;
    $mailbox->save();
    $mailbox->users()->sync(collect($agents)->pluck('id')->toArray());
    $mailbox->syncPersonalFolders();

    return $mailbox;
};
$support = $make_mailbox('Support', 'support@tokokita.test');
$sales = $make_mailbox('Penjualan', 'sales@tokokita.test');
$mailboxes = collect([$support, $sales]);

// 3. FetchEmails without IMAP.
$cmd = new class extends FetchEmails {
    public function __construct()
    {
        parent::__construct();
        $this->output = new OutputStyle(new ArrayInput([]), new NullOutput());
    }
    public function setSeen($message, $mailbox)
    {
    }
};

$now = Carbon::now();
$n = 0;
$receive = function ($mailbox, $from, $subject, $body, Carbon $at, $in_reply_to = null) use ($cmd, $mailboxes, &$n) {
    $n++;
    $headers = [
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Date'         => $at->copy()->setTimezone('UTC')->format('D, d M Y H:i:s +0000'),
        'From'         => $from,
        'To'           => $mailbox->email,
        'Subject'      => $subject,
        'Message-ID'   => '<demo'.$n.'@pelanggan.test>',
    ];
    if ($in_reply_to) {
        $headers['In-Reply-To'] = $in_reply_to;
        $headers['References'] = $in_reply_to;
    }
    $raw = '';
    foreach ($headers as $k => $v) {
        $raw .= "$k: $v\r\n";
    }
    $raw .= "\r\n".str_replace("\n", "\r\n", $body)."\r\n";
    $message = Message::fromString($raw);
    \Closure::bind(function () use ($raw) { $this->raw_body = substr($raw, strpos($raw, "\r\n\r\n") + 4); }, $message, Message::class)();
    $cmd->mailbox = $mailbox;
    $cmd->processMessage($message, trim($headers['Message-ID'], '<>'), $mailbox, $mailboxes);

    return Thread::where('message_id', trim($headers['Message-ID'], '<>'))->first();
};

$reply = function ($thread, User $user, $body, Carbon $at, $status = Conversation::STATUS_PENDING) {
    $conversation = $thread->conversation;
    $conversation->user_id = $user->id;
    $conversation->status = $status;
    if ($status == Conversation::STATUS_CLOSED) {
        $conversation->closed_at = $at;
        $conversation->closed_by_user_id = $user->id;
    }
    $conversation->last_reply_at = $at;
    $conversation->last_reply_from = Conversation::PERSON_USER;
    $conversation->user_updated_at = $at;
    $conversation->threads_count++;
    $conversation->updateFolder();
    $conversation->save();

    $t = new Thread();
    $t->conversation_id = $conversation->id;
    $t->user_id = $user->id;
    $t->type = Thread::TYPE_MESSAGE;
    $t->status = $status;
    $t->state = Thread::STATE_PUBLISHED;
    $t->body = $body;
    $t->from = $conversation->mailbox->email;
    $t->setTo([$conversation->customer_email]);
    $t->source_via = Thread::PERSON_USER;
    $t->source_type = Thread::SOURCE_TYPE_EMAIL;
    $t->customer_id = $conversation->customer_id;
    $t->created_by_user_id = $user->id;
    $t->created_at = $at;
    $t->updated_at = $at;
    $t->save();
    Conversation::updatePreview($conversation->id);

    return $t;
};
$ago = function ($days, $hours = 0, $minutes = 0) use ($now) {
    return $now->copy()->subDays($days)->subHours($hours)->subMinutes($minutes);
};

// 4. Customer emails. [mailbox, from, subject, body, received, reply: [agent, after hours, close?] or null]
$items = [
    // Older, resolved tickets (trend chart, first-reply time).
    [$support, 'Budi Santoso <budi@pelanggan.test>', 'Pesanan #1021 belum sampai', "Halo, pesanan #1021 belum sampai padahal sudah 5 hari. Nomor resi JNE88120.", $ago(13, 3), [$rina, 3, true]],
    [$sales, 'Citra Lestari <citra@pelanggan.test>', 'Minta penawaran harga grosir', "Selamat pagi, mohon penawaran harga grosir untuk 100 unit tumbler.", $ago(13, 1), [$bayu, 6, true]],
    [$support, 'Dodi Kurniawan <dodi@pelanggan.test>', 'Tidak bisa login ke akun', "Saya tidak bisa login, OTP tidak pernah masuk. Mohon segera dibantu.", $ago(12, 5), [$admin, 1, true]],
    [$support, 'Eka Putri <eka@pelanggan.test>', 'Refund belum masuk', "Pengembalian dana untuk pesanan #1002 belum masuk ke rekening saya.", $ago(12, 2), [$rina, 5, true]],
    [$sales, 'Fajar Nugroho <fajar@pelanggan.test>', 'Stok sepatu ukuran 42', "Apakah stok sepatu lari ukuran 42 masih ada? Saya mau beli 2 pasang.", $ago(11, 4), [$bayu, 2, true]],
    [$support, 'Gita Maharani <gita@pelanggan.test>', 'Barang datang rusak', "Kecewa sekali, blender yang saya terima rusak dan retak. Mohon solusinya.", $ago(11, 1), [$rina, 4, true]],
    [$support, 'Hendra Wijaya <hendra@pelanggan.test>', 'Cara ganti alamat pengiriman', "Bagaimana cara mengganti alamat pengiriman untuk pesanan berikutnya?", $ago(10, 6), [$admin, 9, true]],
    [$sales, 'Indah Sari <indah@pelanggan.test>', 'Diskon untuk pembelian kantor', "Apakah ada diskon untuk pembelian 20 kursi kantor?", $ago(10, 2), [$bayu, 3, true]],
    [$support, 'Joko Susilo <joko@pelanggan.test>', 'Salah kirim warna', "Saya pesan warna hitam tapi yang dikirim warna putih. Salah kirim.", $ago(9, 7), [$rina, 7, true]],
    [$support, 'Kartika Dewi <kartika@pelanggan.test>', 'Saran fitur wishlist', "Saran saja, alangkah baiknya ada fitur wishlist di aplikasi. Terima kasih atas layanannya.", $ago(9, 3), [$admin, 30, true]],
    [$support, 'Lukas Hartono <lukas@pelanggan.test>', 'Saldo terpotong dua kali', "Saldo terpotong dua kali saat checkout, tolong segera dicek!", $ago(8, 5), [$admin, 2, true]],
    [$sales, 'Maya Anggraini <maya@pelanggan.test>', 'Harga untuk reseller', "Saya ingin menjadi reseller, berapa harga khusus reseller?", $ago(8, 1), [$bayu, 12, true]],
    [$support, 'Nanda Prakoso <nanda@pelanggan.test>', 'Klaim garansi headset', "Headset saya mati sebelah, bagaimana cara klaim garansi?", $ago(7, 4), [$rina, 6, true]],
    [$support, 'Oki Firmansyah <oki@pelanggan.test>', 'Paket tertahan di kurir', "Paket saya tertahan di kurir sejak 3 hari. Resi SCP99120.", $ago(6, 6), [$rina, 10, true]],
    [$sales, 'Putri Ayu <putri@pelanggan.test>', 'Info promo akhir tahun', "Apakah ada info promo akhir tahun untuk elektronik?", $ago(6, 2), [$bayu, 20, true]],
    [$support, 'Rudi Hartanto <rudi@pelanggan.test>', 'Invoice untuk kantor', "Mohon dikirimkan invoice atas nama PT Maju Jaya untuk pesanan #1140.", $ago(5, 5), [$admin, 4, true]],
    [$support, 'Sinta Rahma <sinta@pelanggan.test>', 'Akun diretas', "Akun saya diretas, ada pesanan yang tidak saya buat. Darurat!", $ago(5, 1), [$admin, 1, true]],
    [$support, 'Teguh Santoso <teguh@pelanggan.test>', 'Pesanan terlambat', "Pesanan #1180 terlambat, estimasi seharusnya kemarin.", $ago(4, 6), [$rina, 30, true]],
    [$sales, 'Umar Said <umar@pelanggan.test>', 'Beli 50 unit power bank', "Kami ingin beli 50 unit power bank untuk souvenir, mohon penawaran.", $ago(4, 2), [$bayu, 5, true]],
    [$support, 'Vina Melati <vina@pelanggan.test>', 'Batalkan pesanan', "Tolong batalkan pesanan #1201, saya salah pilih ukuran.", $ago(3, 5), [$rina, 3, true]],
    [$support, 'Wawan Setiawan <wawan@pelanggan.test>', 'Kode verifikasi tidak masuk', "Kode verifikasi email tidak masuk saat daftar akun.", $ago(3, 2), [$admin, 2, false]],
    [$sales, 'Yuli Astuti <yuli@pelanggan.test>', 'Stok kamera mirrorless', "Kapan stok kamera mirrorless tersedia lagi?", $ago(2, 8), [$bayu, 4, false]],
    [$support, 'Zaki Ramadhan <zaki@pelanggan.test>', 'Barang tidak sesuai deskripsi', "Barang tidak sesuai deskripsi, ukurannya jauh lebih kecil. Saya komplain.", $ago(2, 3), [$rina, 2, false]],

    // Waiting for the team now: SLA ok / almost due / overdue.
    [$support, 'Andi Saputra <andi@pelanggan.test>', 'URGENT: tidak bisa bayar pakai virtual account', "Pembayaran via virtual account gagal terus, padahal promo berakhir hari ini. Mohon segera!", $ago(0, 6), null],
    [$support, 'Bella Kusuma <bella@pelanggan.test>', 'Refund pesanan #1250 belum diproses', "Sudah seminggu refund pesanan #1250 belum diproses. Saya kecewa.", $ago(0, 7), null],
    [$support, 'Cahyo Nugraha <cahyo@pelanggan.test>', 'Paket belum sampai', "Paket saya belum sampai, resi JNT55102. Mohon dicek.", $ago(0, 3), null],
    [$sales, 'Dian Permata <dian@pelanggan.test>', 'Penawaran harga laptop untuk sekolah', "Kami butuh 30 laptop untuk sekolah, mohon penawaran harga dan diskon.", $ago(1, 2), null],
    [$support, 'Erik Gunawan <erik@pelanggan.test>', 'Lupa password', "Saya lupa password akun, link reset tidak muncul di email.", $ago(0, 1), null],
    [$sales, 'Feby Andini <feby@pelanggan.test>', 'Saran kemasan ramah lingkungan', "Sekadar saran, kemasan sebaiknya ramah lingkungan. Terima kasih atas pelayanannya.", $ago(0, 2), null],
    [$support, 'Galih Pradana <galih@pelanggan.test>', 'Cara klaim garansi', "Mohon info cara klaim garansi untuk setrika yang saya beli bulan lalu.", $ago(0, 0, 25), null],
];

$threads = [];
foreach ($items as $i => $item) {
    list($mailbox, $from, $subject, $body, $at, $agent_reply) = $item;
    $thread = $receive($mailbox, $from, $subject, $body, $at);
    $threads[$i] = $thread;
    if ($thread && $agent_reply) {
        list($agent, $after_hours, $close) = $agent_reply;
        $reply_at = $at->copy()->addHours($after_hours);
        if ($reply_at->greaterThan($now)) {
            $reply_at = $now->copy()->subMinutes(5);
        }
        $reply($thread, $agent, "Halo, terima kasih sudah menghubungi TokoKita. Permintaan Anda sudah kami tindak lanjuti.", $reply_at,
            $close ? Conversation::STATUS_CLOSED : Conversation::STATUS_PENDING);
    }
}

// A customer replies to a pending ticket and becomes more urgent: priority is raised.
if (!empty($threads[22])) {
    $receive($support, 'Zaki Ramadhan <zaki@pelanggan.test>', 'Re: Barang tidak sesuai deskripsi',
        "Sudah dua hari tanpa kabar, tolong segera diproses refund saya.", $ago(0, 5), '<'.$threads[22]->message_id.'>');
}

foreach ($mailboxes as $mailbox) {
    $mailbox->updateFoldersCounters();
}

echo 'Database: '.$db_name.PHP_EOL;
echo 'Conversations: '.Conversation::count().', threads: '.Thread::count().PHP_EOL;
if (\Schema::hasTable('conversation_tags')) {
    echo 'Auto triage: '.Conversation::whereNotNull('priority')->count().' prioritas, '
        .\DB::table('conversation_tags')->count().' tag'.PHP_EOL;
}
echo 'Login: '.config('app.url').'/login  (admin@demo.test / demo12345)'.PHP_EOL;
