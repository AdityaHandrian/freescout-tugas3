<?php

namespace App\Misc\Fetch;

use App\Attachment;

/**
 * Detects bounces (delivery failure reports) among fetched emails.
 *
 * FP EPL (Tugas 3 recommendation #3): extracted from FetchEmails, which
 * still offers detectBounce() as a delegate. Logging and the email list
 * sanitizing of FetchEmails are passed in, so the console output stays
 * the same (golden master).
 */
class BounceDetector
{
    /** @var callable */
    protected $log;
    /** @var callable */
    protected $format_emails;

    public function __construct(callable $log, callable $format_emails)
    {
        $this->log = $log;
        $this->format_emails = $format_emails;
    }

    /**
     * Checks (in this order): delivery-status attachment, Content-Type header,
     * MAILER-DAEMON sender, empty Return-Path. Then tries to find Message-ID
     * of the original (bounced) email in the attached message.
     *
     * @return array [$is_bounce, $bounced_message_id]
     */
    public function detect($message, $attachments, $message_header)
    {
        $is_bounce = false;
        $bounced_message_id = null;

        if ($message->hasAttachments()) {
            // Detect bounce by attachment.
            // Check all attachments.
            foreach ($attachments as $attachment) {
                if (!empty(Attachment::$types[$attachment->getType()]) && Attachment::$types[$attachment->getType()] == Attachment::TYPE_MESSAGE
                ) {
                    if (
                        // Checking the name will lead to mistakes if someone attaches a file with such name.
                        // Dashes are converted to space.
                        //in_array(strtoupper($attachment->getName()), ['RFC822', 'DELIVERY STATUS', 'DELIVERY STATUS NOTIFICATION', 'UNDELIVERED MESSAGE'])
                        preg_match('/delivery-status/', strtolower($attachment->content_type))
                        // 7.3.1 The Message/rfc822 (primary) subtype. A Content-Type of "message/rfc822" indicates that the body contains an encapsulated message, with the syntax of an RFC 822 message
                        //|| $attachment->content_type == 'message/rfc822'
                    ) {
                        $is_bounce = true;

                        call_user_func($this->log, 'Bounce detected by attachment content-type: '.$attachment->content_type);

                        // Try to get Message-ID of the original email.
                        if (!$bounced_message_id) {
                            $bounced_message_id = \MailHelper::getHeader($attachment->getContent(), 'message_id');
                        }
                    }
                }
            }
        }

        // Check Content-Type header.
        if (!$is_bounce && $message_header) {
            if (\MailHelper::detectBounceByHeaders($message_header)) {
                $is_bounce = true;
            }
        }
        // Check message's From field.
        if (!$is_bounce) {
            if ($message->getFrom()) {
                $original_from = call_user_func($this->format_emails, $message->getFrom());
                $original_from = $original_from[0];
                $is_bounce = preg_match('/^mailer\-daemon@/i', $original_from);
                if ($is_bounce) {
                    call_user_func($this->log, 'Bounce detected by From header: '.$original_from);
                }
            }
        }
        // Check Return-Path header
        if (!$is_bounce && preg_match("/^Return\-Path: <>/i", $message_header)) {
            call_user_func($this->log, 'Bounce detected by Return-Path header.');
            $is_bounce = true;
        }

        if ($is_bounce && !$bounced_message_id) {
            foreach ($attachments as $attachment_msg) {
                // message/rfc822: 7.3.1 The Message/rfc822 (primary) subtype.
                // A Content-Type of "message/rfc822" indicates that the body contains an encapsulated message,
                // with the syntax of an RFC 822 message.
                //
                // text/rfc822-headers: https://github.com/freescout-help-desk/freescout/issues/5583
                if (in_array($attachment_msg->content_type, ['message/rfc822', 'text/rfc822-headers'])) {
                    $bounced_message_id = \MailHelper::getHeader($attachment_msg->getContent(), 'message_id');
                    if ($bounced_message_id) {
                        break;
                    }
                }
            }
        }

        return [$is_bounce, $bounced_message_id];
    }
}
