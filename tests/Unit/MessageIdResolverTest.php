<?php

namespace Tests\Unit;

use App\Misc\Fetch\MessageIdResolver;
use Tests\TestCase;

/**
 * FP EPL: the extracted class is tested on its own (no FetchEmails, no database).
 */
class MessageIdResolverTest extends TestCase
{
    public function testValidHashGivesThreadId(): void
    {
        $r = new MessageIdResolver();
        $hash = \MailHelper::getMessageIdHash(42);

        $prefix = \MailHelper::MESSAGE_ID_PREFIX_REPLY_TO_CUSTOMER; // "FS_reply" ("FS_" optional)
        $short = substr($prefix, 3);

        $this->assertSame('42', $r->threadIdFromMessageId($prefix, "{$prefix}-42-{$hash}@toko.test"));
        $this->assertSame('42', $r->threadIdFromMessageId($prefix, "{$short}-42-{$hash}@toko.test"));
    }

    public function testForgedOrMissingHashIsRejected(): void
    {
        $r = new MessageIdResolver();

        $this->assertSame('', $r->threadIdFromMessageId('reply', 'reply-42-0123456789abcdef@toko.test'));
        $this->assertSame('', $r->threadIdFromMessageId('reply', 'reply-42@toko.test'));
        $this->assertSame('', $r->verifyThreadId('42', ''));
    }

    public function testDelegateGivesSameResult(): void
    {
        $cmd = new \App\Console\Commands\FetchEmails();
        $hash = \MailHelper::getMessageIdHash(7);
        $id = "reply-7-{$hash}@toko.test";

        $this->assertSame((new MessageIdResolver())->threadIdFromMessageId('reply', $id), $cmd->getThreadIdFromMessageId('reply', $id));
    }
}
