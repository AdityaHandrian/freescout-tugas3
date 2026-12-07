<?php

namespace App\Fp\Triage;

use App\Conversation;
use App\Thread;

/**
 * Auto triage of incoming customer emails: priority and tags
 * from keyword rules (config/fp.php).
 *
 * analyze() is pure (no database), apply() stores the result.
 */
class TriageService
{
    const META_KEY = 'fp.triage';

    /** @var array */
    protected $priority_rules;
    /** @var array */
    protected $tag_rules;

    public function __construct(array $priority_rules = null, array $tag_rules = null)
    {
        $this->priority_rules = $priority_rules ?? (array)config('fp.triage.priority_rules', []);
        $this->tag_rules = $tag_rules ?? (array)config('fp.triage.tags', []);
    }

    public static function isEnabled()
    {
        return (bool)config('fp.triage.enabled');
    }

    /**
     * Analyze the text of an email.
     *
     * @return array [
     *     'priority' => int|null  Highest matching level, null if no rule matched,
     *     'keywords' => string[]  Keywords which decided the priority,
     *     'tags'     => string[]  Matching tags,
     * ]
     */
    public function analyze($subject, $body)
    {
        $text = $this->normalize($subject.' '.$body);

        $priority = null;
        $keywords = [];
        foreach ($this->priority_rules as $level => $level_keywords) {
            $found = $this->findKeywords($text, $level_keywords);
            if ($found && ($priority === null || (int)$level > $priority)) {
                $priority = (int)$level;
                $keywords = $found;
            }
        }

        $tags = [];
        foreach ($this->tag_rules as $tag => $tag_keywords) {
            if ($this->findKeywords($text, $tag_keywords)) {
                $tags[] = $tag;
            }
        }

        return [
            'priority' => $priority,
            'keywords' => $keywords,
            'tags'     => $tags,
        ];
    }

    /**
     * Apply the triage to a conversation created or replied by the customer.
     *
     * - Priority is set only when it was not set yet, or raised when the
     *   customer writes something more urgent. It is never lowered, so a
     *   priority chosen by an agent is not overwritten by a calmer reply.
     * - Tags are only added.
     *
     * @return array Result of analyze().
     */
    public function apply(Conversation $conversation, Thread $thread)
    {
        $result = $this->analyze($conversation->subject ?? '', $thread->body ?? '');

        if ($result['priority'] !== null) {
            $current = $conversation->priority !== null ? $conversation->getPriority() : null;
            if ($current === null || $result['priority'] > $current) {
                $conversation->setMeta(self::META_KEY, [
                    'priority' => $result['priority'],
                    'keywords' => $result['keywords'],
                    'thread_id' => $thread->id,
                ]);
                $conversation->changePriority($result['priority']);
            }
        }

        foreach ($result['tags'] as $tag) {
            ConversationTag::firstOrCreate([
                'conversation_id' => $conversation->id,
                'name'            => $tag,
            ]);
        }

        return $result;
    }

    /**
     * Explanation of the automatic priority for the conversation view.
     *
     * @return array|null ['priority' => int, 'keywords' => string[]]
     */
    public static function getExplanation(Conversation $conversation)
    {
        $meta = $conversation->getMeta(self::META_KEY);

        return is_array($meta) && !empty($meta['priority']) ? $meta : null;
    }

    /**
     * Plain lowercase text with single spaces.
     */
    protected function normalize($text)
    {
        $text = html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($text)));
    }

    /**
     * Keywords present in the text as whole words or phrases.
     */
    protected function findKeywords($text, array $keywords)
    {
        $found = [];
        foreach ($keywords as $keyword) {
            $keyword = trim(mb_strtolower($keyword));
            if ($keyword === '') {
                continue;
            }
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($keyword, '/').'(?![\p{L}\p{N}])/u';
            if (preg_match($pattern, $text)) {
                $found[] = $keyword;
            }
        }

        return $found;
    }
}
