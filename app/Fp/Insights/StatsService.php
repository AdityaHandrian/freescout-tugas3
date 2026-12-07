<?php

namespace App\Fp\Insights;

use App\Conversation;
use App\Fp\Sla\SlaService;
use App\Fp\Triage\ConversationTag;
use App\Mailbox;
use App\Thread;
use App\User;
use Carbon\Carbon;

/**
 * Numbers for the insights dashboard. All queries are limited to the
 * mailboxes the user can view.
 */
class StatsService
{
    /** @var SlaService */
    protected $sla;

    public function __construct(SlaService $sla)
    {
        $this->sla = $sla;
    }

    /**
     * Everything the dashboard shows.
     */
    public function getDashboard(array $mailbox_ids, Carbon $now = null)
    {
        $now = $now ?: Carbon::now();

        $open = $this->openQuery($mailbox_ids)->get();
        $waiting = $this->sla->getWaitingConversations($mailbox_ids, null, $now);

        $sla_counts = [SlaService::STATE_OK => 0, SlaService::STATE_WARNING => 0, SlaService::STATE_BREACHED => 0];
        foreach ($waiting as $item) {
            $sla_counts[$item['sla']['state']]++;
        }

        return [
            'kpi' => [
                'open'          => $open->count(),
                'unassigned'    => $open->whereStrict('user_id', null)->count(),
                'new_today'     => $this->publishedQuery($mailbox_ids)->where('created_at', '>=', $now->copy()->startOfDay())->count(),
                'closed_7d'     => $this->publishedQuery($mailbox_ids)->where('status', Conversation::STATUS_CLOSED)
                    ->where('closed_at', '>=', $now->copy()->subDays(7))->count(),
                'first_reply_minutes' => $this->getAverageFirstReplyMinutes($mailbox_ids, $now->copy()->subDays(30)),
                'sla_met_percent' => $this->getSlaMetPercent($mailbox_ids, $now->copy()->subDays(30), $now),
            ],
            'sla'        => $sla_counts,
            'overdue'    => array_slice(array_values(array_filter($waiting, function ($item) {
                return $item['sla']['state'] != SlaService::STATE_OK;
            })), 0, 8),
            'trend'      => $this->getTrend($mailbox_ids, 14, $now),
            'priorities' => $this->getPriorityDistribution($open),
            'tags'       => $this->getTagDistribution($mailbox_ids, $now->copy()->subDays(30)),
            'mailboxes'  => $this->getMailboxDistribution($open),
            'agents'     => $this->getAgentWorkload($open),
        ];
    }

    protected function publishedQuery(array $mailbox_ids)
    {
        return Conversation::whereIn('mailbox_id', $mailbox_ids)
            ->where('state', Conversation::STATE_PUBLISHED);
    }

    protected function openQuery(array $mailbox_ids)
    {
        return $this->publishedQuery($mailbox_ids)
            ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING]);
    }

    /**
     * New and closed conversations per day.
     *
     * @return array [['date' => 'Y-m-d', 'label' => 'd/m', 'new' => int, 'closed' => int], ...]
     */
    public function getTrend(array $mailbox_ids, $days, Carbon $now)
    {
        $from = $now->copy()->startOfDay()->subDays($days - 1);

        $new = $this->publishedQuery($mailbox_ids)->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
        $closed = $this->publishedQuery($mailbox_ids)->where('closed_at', '>=', $from)
            ->selectRaw('DATE(closed_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');

        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $result[] = [
                'date'   => $key,
                'label'  => $date->format('d/m'),
                'new'    => (int)($new[$key] ?? 0),
                'closed' => (int)($closed[$key] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Average minutes from the first customer email to the first reply of an agent.
     */
    public function getAverageFirstReplyMinutes(array $mailbox_ids, Carbon $from)
    {
        $rows = $this->getFirstReplies($mailbox_ids, $from);
        if (!count($rows)) {
            return null;
        }

        $total = 0;
        foreach ($rows as $row) {
            $total += max(0, strtotime($row->first_reply_at) - strtotime($row->created_at));
        }

        return (int)round($total / count($rows) / 60);
    }

    /**
     * Share of conversations whose first reply came within the SLA.
     */
    public function getSlaMetPercent(array $mailbox_ids, Carbon $from, Carbon $now)
    {
        $rows = $this->getFirstReplies($mailbox_ids, $from);
        if (!count($rows)) {
            return null;
        }

        $met = 0;
        foreach ($rows as $row) {
            $priority = $row->priority !== null ? (int)$row->priority : Conversation::getPriorityDefault();
            $limit = $this->sla->getHours($priority) * 3600;
            if (strtotime($row->first_reply_at) - strtotime($row->created_at) <= $limit) {
                $met++;
            }
        }

        return (int)round($met * 100 / count($rows));
    }

    /**
     * Conversations created by customers with the time of the first agent reply.
     */
    protected function getFirstReplies(array $mailbox_ids, Carbon $from)
    {
        return Conversation::whereIn('conversations.mailbox_id', $mailbox_ids)
            ->where('conversations.state', Conversation::STATE_PUBLISHED)
            ->where('conversations.source_via', Conversation::PERSON_CUSTOMER)
            ->where('conversations.created_at', '>=', $from)
            ->join('threads', 'threads.conversation_id', '=', 'conversations.id')
            ->where('threads.type', Thread::TYPE_MESSAGE)
            ->where('threads.state', Thread::STATE_PUBLISHED)
            ->groupBy('conversations.id', 'conversations.created_at', 'conversations.priority')
            ->selectRaw('conversations.id, conversations.created_at, conversations.priority, MIN(threads.created_at) as first_reply_at')
            ->get();
    }

    /**
     * Open conversations per priority level, the highest level first.
     */
    public function getPriorityDistribution($open)
    {
        $result = [];
        foreach (array_reverse(Conversation::getPriorityLevels(), true) as $key => $level) {
            $result[$key] = [
                'name'  => __($level['name']),
                'color' => $level['color'],
                'count' => 0,
            ];
        }
        foreach ($open as $conversation) {
            $result[$conversation->getPriority()]['count']++;
        }

        return $result;
    }

    /**
     * Tags of the conversations created since $from: [name => count].
     */
    public function getTagDistribution(array $mailbox_ids, Carbon $from)
    {
        return ConversationTag::join('conversations', 'conversations.id', '=', 'conversation_tags.conversation_id')
            ->whereIn('conversations.mailbox_id', $mailbox_ids)
            ->where('conversations.state', Conversation::STATE_PUBLISHED)
            ->where('conversations.created_at', '>=', $from)
            ->groupBy('conversation_tags.name')
            ->selectRaw('conversation_tags.name, COUNT(*) as c')
            ->orderBy('c', 'desc')
            ->pluck('c', 'conversation_tags.name')
            ->map(function ($c) {
                return (int)$c;
            })
            ->toArray();
    }

    /**
     * Open conversations per mailbox: [name => count].
     */
    public function getMailboxDistribution($open)
    {
        $names = Mailbox::whereIn('id', $open->pluck('mailbox_id')->unique())->pluck('name', 'id');
        $result = [];
        foreach ($open->groupBy('mailbox_id') as $mailbox_id => $items) {
            $result[$names[$mailbox_id] ?? '#'.$mailbox_id] = $items->count();
        }
        arsort($result);

        return $result;
    }

    /**
     * Open conversations per assignee: [name => count], unassigned last.
     */
    public function getAgentWorkload($open)
    {
        $names = User::whereIn('id', $open->pluck('user_id')->filter()->unique())->get()
            ->mapWithKeys(function ($user) {
                return [$user->id => $user->getFullName()];
            });

        $result = [];
        $unassigned = 0;
        foreach ($open->groupBy('user_id') as $user_id => $items) {
            if (!$user_id) {
                $unassigned = $items->count();
                continue;
            }
            $result[$names[$user_id] ?? '#'.$user_id] = $items->count();
        }
        arsort($result);
        if ($unassigned) {
            $result[__('Belum ditugaskan')] = $unassigned;
        }

        return $result;
    }
}
