<?php

namespace App\Fp\Sla;

use App\Conversation;
use Carbon\Carbon;

/**
 * SLA of the reply to the customer.
 *
 * A conversation is waiting for the support team when it is not closed
 * and the last reply came from the customer. The team has a number of
 * hours (config fp.sla.hours, per priority level) to answer, counted
 * from the last customer reply.
 */
class SlaService
{
    const STATE_NONE = 'none';         // nobody waits for us
    const STATE_OK = 'ok';
    const STATE_WARNING = 'warning';   // almost due
    const STATE_BREACHED = 'breached'; // overdue

    /** @var array */
    protected $hours;
    /** @var float */
    protected $warning_ratio;

    public function __construct(array $hours = null, $warning_ratio = null)
    {
        $this->hours = $hours ?? (array)config('fp.sla.hours', []);
        $this->warning_ratio = (float)($warning_ratio ?? config('fp.sla.warning_ratio', 0.75));
    }

    /**
     * Is the customer waiting for the reply of the support team.
     */
    public static function isWaitingForTeam(Conversation $conversation)
    {
        return $conversation->state == Conversation::STATE_PUBLISHED
            && in_array($conversation->status, [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
            && $conversation->last_reply_from == Conversation::PERSON_CUSTOMER;
    }

    /**
     * SLA hours of a priority level.
     */
    public function getHours($priority)
    {
        return (int)($this->hours[$priority] ?? $this->hours[Conversation::getPriorityDefault()] ?? 24);
    }

    /**
     * SLA status of the conversation.
     *
     * @return array [
     *     'state'     => none|ok|warning|breached,
     *     'hours'     => int SLA hours,
     *     'since'     => Carbon|null customer is waiting since,
     *     'due_at'    => Carbon|null,
     *     'minutes'   => int minutes left (negative: overdue),
     *     'label'     => string short text for badges,
     * ]
     */
    public function getStatus(Conversation $conversation, Carbon $now = null)
    {
        $now = $now ?: Carbon::now();
        $hours = $this->getHours($conversation->getPriority());

        if (!self::isWaitingForTeam($conversation)) {
            return [
                'state' => self::STATE_NONE, 'hours' => $hours, 'since' => null,
                'due_at' => null, 'minutes' => 0, 'label' => '',
            ];
        }

        $since = $conversation->last_reply_at ?: $conversation->created_at;
        $since = Carbon::instance($since);
        $due_at = $since->copy()->addHours($hours);
        $minutes = (int)floor(($due_at->getTimestamp() - $now->getTimestamp()) / 60);
        $elapsed = max(0, $now->getTimestamp() - $since->getTimestamp());

        if ($minutes < 0) {
            $state = self::STATE_BREACHED;
        } elseif ($elapsed >= $hours * 3600 * $this->warning_ratio) {
            $state = self::STATE_WARNING;
        } else {
            $state = self::STATE_OK;
        }

        return [
            'state'   => $state,
            'hours'   => $hours,
            'since'   => $since,
            'due_at'  => $due_at,
            'minutes' => $minutes,
            'label'   => self::formatLabel($state, $minutes),
        ];
    }

    /**
     * "SLA 2j 15m" or "Lewat SLA 3j".
     */
    public static function formatLabel($state, $minutes)
    {
        if ($state == self::STATE_NONE) {
            return '';
        }
        $duration = self::formatDuration(abs($minutes));

        return $state == self::STATE_BREACHED
            ? __('Lewat SLA :time', ['time' => $duration])
            : __('SLA :time', ['time' => $duration]);
    }

    public static function formatDuration($minutes)
    {
        $minutes = (int)$minutes;
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        if ($days) {
            return $days.'h '.$hours.'j';
        }
        if ($hours) {
            return $hours.'j '.$mins.'m';
        }

        return $mins.'m';
    }

    /**
     * Conversations of the mailboxes which wait for the team with their SLA status,
     * the most urgent first.
     *
     * @param array $mailbox_ids
     *
     * @return array [['conversation' => Conversation, 'sla' => array], ...]
     */
    public function getWaitingConversations(array $mailbox_ids, $states = null, Carbon $now = null)
    {
        $conversations = Conversation::whereIn('mailbox_id', $mailbox_ids)
            ->where('state', Conversation::STATE_PUBLISHED)
            ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
            ->where('last_reply_from', Conversation::PERSON_CUSTOMER)
            ->get();

        $result = [];
        foreach ($conversations as $conversation) {
            $sla = $this->getStatus($conversation, $now);
            if ($states === null || in_array($sla['state'], (array)$states)) {
                $result[] = ['conversation' => $conversation, 'sla' => $sla];
            }
        }

        usort($result, function ($a, $b) {
            return $a['sla']['minutes'] <=> $b['sla']['minutes'];
        });

        return $result;
    }
}
