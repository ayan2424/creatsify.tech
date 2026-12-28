<?php

namespace App\Models;

/**
 * Creatsify Studio - Live Chat Message Model (Cheetah Architecture)
 */
class ChatMessage
{
    public static function forSession(int $sessionId, int $limit = 50): array
    {
        return array_reverse(db()->fetchAll(
            "SELECT * FROM `chat_messages` WHERE `session_id` = :sid ORDER BY `id` DESC LIMIT {$limit}",
            ['sid' => $sessionId]
        ));
    }

    public static function alreadySaved(int $id, string $sender, ?string $key): bool
    {
        return $key !== null && (bool)db()->fetchValue(
            'SELECT 1 FROM chat_messages WHERE session_id=? AND sender_type=? AND request_id=? LIMIT 1',
            [$id,$sender,$key]
        );
    }

    public static function add(int $sessionId, string $senderType, string $senderName, string $message, ?string $key = null): int
    {
        return (int)db()->insert('chat_messages', [
            'request_id' => $key,
            'session_id' => $sessionId,
            'sender_type' => $senderType,
            'sender_name' => $senderName,
            'message' => $message,
            'is_read' => ($senderType === 'admin') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    public static function markReadForSession(int $sessionId, string $senderType = 'visitor'): void
    {
        db()->query(
            "UPDATE `chat_messages` SET `is_read` = 1 WHERE `session_id` = :sid AND `sender_type` = :st",
            ['sid' => $sessionId, 'st' => $senderType]
        );
    }

    public static function countUnread(): int
    {
        return (int)db()->fetchValue(
            "SELECT COUNT(*) FROM `chat_messages` WHERE `sender_type` = 'visitor' AND `is_read` = 0"
        );
    }
}
