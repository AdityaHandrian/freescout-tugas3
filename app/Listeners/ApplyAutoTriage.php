<?php

namespace App\Listeners;

use App\Events\CustomerCreatedConversation;
use App\Events\CustomerReplied;
use App\Fp\Triage\TriageService;

/**
 * FP EPL: auto priority and tags for customer emails.
 *
 * Plugged in through the events fired by FetchEmails::saveCustomerThread(),
 * so the email fetching code itself is not changed.
 */
class ApplyAutoTriage
{
    /** @var TriageService */
    protected $triage;

    public function __construct(TriageService $triage)
    {
        $this->triage = $triage;
    }

    /**
     * @param CustomerCreatedConversation|CustomerReplied $event
     */
    public function handle($event)
    {
        if (!TriageService::isEnabled()) {
            return;
        }

        $conversation = $event->conversation;
        $thread = $event instanceof CustomerCreatedConversation ? $event->last_thread : $event->thread;

        if (!$conversation || !$thread || $conversation->isSpam()
            || $thread->isBounce() || $thread->isAutoResponder()
        ) {
            return;
        }

        try {
            $this->triage->apply($conversation, $thread);
        } catch (\Exception $e) {
            // Triage must never break email fetching.
            \Helper::logException($e, '[Auto triage] ');
        }
    }
}
