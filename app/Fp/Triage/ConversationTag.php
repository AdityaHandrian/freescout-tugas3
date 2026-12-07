<?php

namespace App\Fp\Triage;

use Illuminate\Database\Eloquent\Model;

/**
 * Tag assigned to a conversation by the auto triage.
 */
class ConversationTag extends Model
{
    protected $table = 'conversation_tags';

    protected $fillable = ['conversation_id', 'name'];

    /**
     * Tag names of the conversations: [conversation_id => [name, ...]].
     *
     * @param array $conversation_ids
     */
    public static function namesByConversation(array $conversation_ids)
    {
        $result = [];
        if (!$conversation_ids) {
            return $result;
        }

        $rows = self::whereIn('conversation_id', $conversation_ids)
            ->orderBy('name')
            ->get(['conversation_id', 'name']);

        foreach ($rows as $row) {
            $result[$row->conversation_id][] = $row->name;
        }

        return $result;
    }
}
