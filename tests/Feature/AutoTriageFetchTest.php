<?php

namespace Tests\Feature;

use App\Console\Commands\FetchEmails;
use App\Conversation;
use App\Fp\Triage\ConversationTag;
use App\Mailbox;
use App\Thread;
use App\User;
use Illuminate\Console\OutputStyle;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;
use Webklex\PHPIMAP\Message;

/**
 * FP EPL: integration of the auto triage with the real import pipeline
 * (FetchEmails::processMessage() -> events -> ApplyAutoTriage) and the
 * insights page.
 */
class AutoTriageFetchTest extends TestCase
{
    protected $mailbox;
    protected $user;
    protected $cmd;
    protected $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.driver' => 'log', 'broadcasting.default' => 'log', 'fp.triage.enabled' => true]);
        new \Webklex\PHPIMAP\ClientManager();

        $db = \DB::connection();
        if (stripos($db->getDatabaseName(), 'test') === false) {
            $this->fail('Not a test database.');
        }
        $db->statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($db->select('SHOW TABLES') as $row) {
            $table = array_values((array)$row)[0];
            if (!in_array($table, ['migrations', 'ltm_translations'])) {
                $db->statement('TRUNCATE TABLE `'.$table.'`');
            }
        }
        $db->statement('SET FOREIGN_KEY_CHECKS=1');
        \Cache::flush();

        $this->user = new User();
        $this->user->first_name = 'Agen';
        $this->user->last_name = 'Satu';
        $this->user->email = 'agent@agents.test';
        $this->user->password = bcrypt('secret-password');
        $this->user->role = User::ROLE_ADMIN;
        $this->user->save();

        $this->mailbox = new Mailbox();
        $this->mailbox->name = 'Support';
        $this->mailbox->email = 'support@toko.test';
        $this->mailbox->save();
        $this->mailbox->users()->sync([$this->user->id]);
        $this->mailbox->syncPersonalFolders();

        $this->cmd = new class extends FetchEmails {
            public function __construct()
            {
                parent::__construct();
                $this->output = new OutputStyle(new ArrayInput([]), new BufferedOutput());
            }
            public function setSeen($message, $mailbox)
            {
            }
        };
        $this->cmd->mailbox = $this->mailbox;
    }

    protected function receive($subject, $body, $in_reply_to = null)
    {
        $this->n++;
        $raw = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n"
            ."Date: ".date('D, d M Y H:i:s O')."\r\nFrom: Budi <budi@pelanggan.test>\r\nTo: support@toko.test\r\n"
            ."Subject: $subject\r\nMessage-ID: <t{$this->n}@pelanggan.test>\r\n"
            .($in_reply_to ? "In-Reply-To: <$in_reply_to>\r\n" : '')
            ."\r\n$body\r\n";
        $message = Message::fromString($raw);
        \Closure::bind(function () use ($raw) { $this->raw_body = substr($raw, strpos($raw, "\r\n\r\n") + 4); }, $message, Message::class)();
        $this->cmd->processMessage($message, "t{$this->n}@pelanggan.test", $this->mailbox, collect([$this->mailbox]));

        return Thread::where('message_id', "t{$this->n}@pelanggan.test")->first();
    }

    public function testNewEmailGetsPriorityAndTags(): void
    {
        $thread = $this->receive('Tidak bisa login', 'Saya tidak bisa login ke akun, mohon segera.');
        $conversation = $thread->conversation;

        $this->assertSame(4, $conversation->getPriority());
        $this->assertSame(['Akun'], ConversationTag::where('conversation_id', $conversation->id)->pluck('name')->toArray());
        $this->assertEqualsCanonicalizing(['tidak bisa login', 'segera'], $conversation->getMeta('fp.triage')['keywords']);
    }

    public function testCustomerReplyRaisesButNeverLowersPriority(): void
    {
        $first = $this->receive('Paket belum sampai', 'Paket saya belum sampai.');
        $conversation = $first->conversation;
        $this->assertSame(3, $conversation->getPriority());

        // A calm reply does not lower the priority.
        $this->receive('Re: Paket belum sampai', 'Saran saja, kabari ya.', $first->message_id);
        $this->assertSame(3, $conversation->fresh()->getPriority());

        // An urgent reply raises it.
        $this->receive('Re: Paket belum sampai', 'Tolong segera dicek!', $first->message_id);
        $this->assertSame(4, $conversation->fresh()->getPriority());
    }

    public function testEmailWithoutKeywordsKeepsDefaultPriority(): void
    {
        $thread = $this->receive('Jam buka', 'Jam berapa toko buka?');
        $this->assertNull($thread->conversation->priority);
        $this->assertSame(Conversation::getPriorityDefault(), $thread->conversation->getPriority());
    }

    public function testDisabledTriageDoesNothing(): void
    {
        config(['fp.triage.enabled' => false]);
        $thread = $this->receive('URGENT refund', 'Barang rusak, refund segera.');
        $this->assertNull($thread->conversation->priority);
        $this->assertSame(0, ConversationTag::count());
    }

    public function testInsightsPage(): void
    {
        $this->receive('URGENT', 'Tidak bisa bayar, segera!');
        $this->receive('Penawaran harga', 'Mohon penawaran harga grosir.');

        $response = $this->actingAs($this->user)->get('/insights');
        $response->assertStatus(200);
        $this->assertStringContainsString('Tiket terbuka', $response->getContent());
        $this->assertStringContainsString('Perlu segera dibalas', $response->getContent());
        $this->assertStringContainsString('Penjualan', $response->getContent());
    }
}
