<?php
/**
 * FP EPL Kelompok 8: deliver ONE new customer email live, during the demo.
 *
 * Usage:  php kirim_email.php <freescout_root> "<subject>" "<body>" [from]
 *
 * The email goes through FetchEmails::processMessage() (the real import
 * pipeline, no IMAP needed) into the "Support" mailbox of the demo data.
 * Run it for the BEFORE and the AFTER system with the same text and compare.
 */

$root = rtrim($argv[1] ?? '', '\\/');
$subject = $argv[2] ?? '';
$body = $argv[3] ?? '';
$from = $argv[4] ?? 'Dewi Lestari <dewi@pelanggan.test>';
if (!$root || !is_file($root.'/artisan') || $subject === '') {
    fwrite(STDERR, "Usage: php kirim_email.php <freescout_root> \"<subject>\" \"<body>\" [from]\n");
    exit(1);
}
chdir($root);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Console\Commands\FetchEmails;
use App\Conversation;
use App\Mailbox;
use App\Thread;
use Illuminate\Console\OutputStyle;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Webklex\PHPIMAP\Message;

config(['mail.driver' => 'log', 'queue.default' => 'sync', 'broadcasting.default' => 'log']);
new \Webklex\PHPIMAP\ClientManager();

$mailbox = Mailbox::where('email', 'support@tokokita.test')->first();
if (!$mailbox) {
    fwrite(STDERR, "Mailbox support@tokokita.test not found. Run the seed first.\n");
    exit(1);
}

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
$cmd->mailbox = $mailbox;

$message_id = 'live'.time().rand(100, 999).'@pelanggan.test';
$raw = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
    .'Date: '.gmdate('D, d M Y H:i:s +0000')."\r\n"
    ."From: $from\r\nTo: {$mailbox->email}\r\nSubject: $subject\r\nMessage-ID: <$message_id>\r\n"
    ."\r\n".str_replace("\n", "\r\n", $body)."\r\n";
$message = Message::fromString($raw);
\Closure::bind(function () use ($raw) { $this->raw_body = substr($raw, strpos($raw, "\r\n\r\n") + 4); }, $message, Message::class)();
$cmd->processMessage($message, $message_id, $mailbox, Mailbox::all());

$thread = Thread::where('message_id', $message_id)->first();
if (!$thread) {
    fwrite(STDERR, "Email was not imported.\n");
    exit(1);
}
$conversation = $thread->conversation;
$priority = '- (sistem lama tidak punya prioritas otomatis)';
if (method_exists(Conversation::class, 'getPriorityLevels') && $conversation->priority) {
    $priority = Conversation::getPriorityLevels()[$conversation->getPriority()]['name'] ?? $conversation->getPriority();
}
$tags = class_exists(\App\Fp\Triage\ConversationTag::class)
    ? \App\Fp\Triage\ConversationTag::where('conversation_id', $conversation->id)->pluck('name')->implode(', ')
    : '';

echo "Tiket #{$conversation->number} dibuat di mailbox {$mailbox->name}\n";
echo "  Prioritas : $priority\n";
echo '  Tag       : '.($tags ?: '-')."\n";
echo '  Buka      : '.url('/conversation/'.$conversation->id)."\n";
