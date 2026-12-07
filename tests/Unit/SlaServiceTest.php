<?php

namespace Tests\Unit;

use App\Conversation;
use App\Fp\Sla\SlaService;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * FP EPL: SLA states and boundary values (no database).
 * SLA High = 8 hours, warning after 75% = 6 hours.
 */
class SlaServiceTest extends TestCase
{
    protected function conversation($priority, Carbon $last_reply_at, $from = Conversation::PERSON_CUSTOMER, $status = Conversation::STATUS_ACTIVE)
    {
        $c = new Conversation();
        $c->state = Conversation::STATE_PUBLISHED;
        $c->status = $status;
        $c->priority = $priority;
        $c->last_reply_from = $from;
        $c->last_reply_at = $last_reply_at;
        $c->created_at = $last_reply_at;

        return $c;
    }

    protected function state($minutes_ago, $priority = 3, $from = Conversation::PERSON_CUSTOMER, $status = Conversation::STATUS_ACTIVE)
    {
        $now = Carbon::create(2026, 12, 9, 12, 0, 0);
        $sla = new SlaService([4 => 4, 3 => 8, 2 => 24, 1 => 48], 0.75);

        return $sla->getStatus($this->conversation($priority, $now->copy()->subMinutes($minutes_ago), $from, $status), $now);
    }

    public function testBoundaries(): void
    {
        $this->assertSame(SlaService::STATE_OK, $this->state(359)['state']);       // 5:59
        $this->assertSame(SlaService::STATE_WARNING, $this->state(360)['state']);  // 6:00 = 75%
        $this->assertSame(SlaService::STATE_WARNING, $this->state(480)['state']);  // 8:00 exactly: still in time
        $this->assertSame(SlaService::STATE_BREACHED, $this->state(481)['state']); // 8:01
    }

    public function testHoursDependOnPriority(): void
    {
        $this->assertSame(SlaService::STATE_BREACHED, $this->state(300, 4)['state']); // Urgent 4h
        $this->assertSame(SlaService::STATE_OK, $this->state(300, 2)['state']);       // Normal 24h
        $this->assertSame(24, $this->state(10, null)['hours']);                       // no priority = default (Normal)
    }

    public function testNotWaitingForTeam(): void
    {
        $this->assertSame(SlaService::STATE_NONE, $this->state(999, 3, Conversation::PERSON_USER)['state']);
        $this->assertSame(SlaService::STATE_NONE, $this->state(999, 3, Conversation::PERSON_CUSTOMER, Conversation::STATUS_CLOSED)['state']);
    }

    public function testLabels(): void
    {
        $this->assertSame(-61, $this->state(541)['minutes']);
        $this->assertSame('Lewat SLA 1j 1m', $this->state(541)['label']);
        $this->assertSame('SLA 2j 0m', $this->state(360)['label']);
        $this->assertSame('2h 3j', SlaService::formatDuration(51 * 60));
    }
}
