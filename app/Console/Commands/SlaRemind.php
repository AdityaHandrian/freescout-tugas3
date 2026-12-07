<?php

namespace App\Console\Commands;

use App\Fp\Sla\SlaService;
use App\Mailbox;
use Illuminate\Console\Command;

/**
 * FP EPL: remind agents about conversations which are almost due or overdue.
 *
 * Every conversation is reminded once per SLA state (stored in the
 * conversation meta), so running the command every 15 minutes does not
 * spam the agents.
 */
class SlaRemind extends Command
{
    const META_KEY = 'fp.sla_reminded';

    protected $signature = 'fp:sla-remind {--dry-run : Only list the conversations}';

    protected $description = 'Remind agents about conversations which are almost due or overdue (SLA)';

    public function handle(SlaService $sla)
    {
        $mailbox_ids = Mailbox::pluck('id')->toArray();
        $items = $sla->getWaitingConversations($mailbox_ids, [SlaService::STATE_WARNING, SlaService::STATE_BREACHED]);

        if (!$items) {
            $this->info('Tidak ada tiket yang mendekati atau melewati SLA.');

            return 0;
        }

        $rows = [];
        $sent = 0;
        foreach ($items as $item) {
            $conversation = $item['conversation'];
            $state = $item['sla']['state'];
            $assignee = $conversation->user;

            $rows[] = [
                '#'.$conversation->number,
                mb_substr($conversation->subject, 0, 40),
                $conversation->getPriorityName(),
                $state == SlaService::STATE_BREACHED ? 'TERLEWATI' : 'HAMPIR',
                $item['sla']['label'],
                $assignee ? $assignee->getFullName() : '-',
            ];

            if ($this->option('dry-run') || $conversation->getMeta(self::META_KEY) == $state) {
                continue;
            }

            $this->remind($conversation, $item['sla'], $assignee);
            $conversation->setMeta(self::META_KEY, $state, true);
            $sent++;
        }

        $this->table(['Tiket', 'Subjek', 'Prioritas', 'SLA', 'Waktu', 'Agen'], $rows);
        $this->info('Pengingat dikirim: '.$sent);

        return 0;
    }

    /**
     * Notify the assignee, or all users of the mailbox when nobody is assigned.
     */
    protected function remind($conversation, array $sla, $assignee)
    {
        $users = $assignee ? collect([$assignee]) : $conversation->mailbox->usersAssignable();
        $subject = ($sla['state'] == SlaService::STATE_BREACHED ? '[SLA terlewati] ' : '[SLA hampir habis] ')
            .'#'.$conversation->number.' '.$conversation->subject;
        $text = $subject."\n".$sla['label'].'. '.$conversation->url();

        foreach ($users as $user) {
            try {
                \Mail::raw($text, function ($message) use ($user, $subject) {
                    $message->to($user->email)->subject($subject);
                });
            } catch (\Exception $e) {
                \Helper::logException($e, '[SLA reminder] ');
            }
        }

        \Helper::log('sla_reminders', $subject.' -> '.$users->pluck('email')->implode(', '));
    }
}
