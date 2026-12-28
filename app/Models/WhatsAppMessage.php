<?php

namespace App\Models;

/**
 * Creatsify Studio - WhatsApp Message Model
 */
class WhatsAppMessage
{
    public static function existsByMessageId(string $messageId): bool
    {
        if ($messageId === '') {
            return false;
        }

        return db()->fetchOne(
            'SELECT id FROM whatsapp_messages WHERE BINARY message_id = :message_id LIMIT 1',
            ['message_id' => $messageId]
        ) !== null;
    }

    public static function recentConversations(): array
    {
        return db()->fetchAll(
            "SELECT 
                CASE WHEN direction = 'inbound' THEN from_number ELSE to_number END as contact_phone,
                message,
                direction,
                status,
                created_at
             FROM whatsapp_messages
             WHERE id IN (
                 SELECT MAX(id) FROM whatsapp_messages 
                 GROUP BY TRIM(LEADING '+' FROM CASE WHEN direction = 'inbound' THEN from_number ELSE to_number END)
             )
             ORDER BY created_at DESC"
        );
    }

    public static function forContact(string $phone): array
    {
        $clean = clean_phone_number($phone, false);
        if (!preg_match('/^[1-9]\d{6,14}$/D',$clean)) return [];
        return db()->fetchAll("SELECT * FROM whatsapp_messages
            WHERE (direction='inbound' AND from_number IN (?,?))
               OR (direction='outbound' AND to_number IN (?,?))
            ORDER BY created_at,id",[$clean,'+'.$clean,$clean,'+'.$clean]);
    }
}
