<?php
declare(strict_types=1);

namespace App\Models;

/** One durable claim per provider event, including receipts arriving before the send response. */
final class WhatsAppEvents
{
    private const STATES = ['sent' => 1, 'failed' => 2, 'delivered' => 3, 'read' => 4];

    private static function ensureSchema(): void
    {
        try {
            db()->query('SELECT message_id FROM whatsapp_events LIMIT 0');
        } catch (\Throwable) {
            db()->query("CREATE TABLE IF NOT EXISTS whatsapp_events (
                message_id VARBINARY(150) NOT NULL,
                event_type VARCHAR(12) NOT NULL,
                occurred_at DATETIME NOT NULL,
                PRIMARY KEY (message_id, event_type)
            ) ENGINE=InnoDB");
        }
    }

    public static function templates(): array
    {
        return array_values(array_filter(array_unique(array_map('trim',explode(',',(string)env('WA_TEMPLATES','')))),
            static fn($name)=>preg_match('/^[a-z0-9_]{1,100}:[a-z]{2,3}(?:_[A-Z]{2})?$/D',$name)));
    }

    public static function policy(string $phone): array
    {
        self::ensureSchema();
        $source=" FROM whatsapp_messages m JOIN whatsapp_events e ON e.message_id=BINARY m.message_id
            WHERE m.direction='inbound' AND e.event_type='received' AND m.from_number IN (?,?)";
        $args=[$phone,'+'.$phone];
        $latest=db()->fetchValue("SELECT MAX(e.occurred_at) $source",$args);
        $choice=db()->fetchValue("SELECT UPPER(TRIM(m.message)) $source AND UPPER(TRIM(m.message)) IN ('STOP','UNSUBSCRIBE','START')
            ORDER BY e.occurred_at DESC, m.id DESC LIMIT 1",$args);
        $age=time()-strtotime($latest?:'1970-01-01');
        return ['windowOpen'=>$age>=0 && $age<86400,'blocked'=>in_array($choice,['STOP','UNSUBSCRIBE'],true)];
    }

    public static function reconcile(string $id): void
    {
        self::ensureSchema();
        $state = db()->fetchValue("SELECT event_type FROM whatsapp_events
            WHERE message_id = ? AND event_type <> 'received'
            ORDER BY FIELD(event_type, 'read','delivered','failed','sent') LIMIT 1", [$id]);
        if ($state) {
            db()->query("UPDATE whatsapp_messages SET status = ?
                WHERE message_id = ? AND BINARY message_id = ? AND direction = 'outbound'
                AND FIELD(status,'sent','failed','delivered','read') < ?", [$state, $id, $id, self::STATES[$state]]);
        }
    }

    /** Returns newly stored inbound messages only, so retries cannot repeat alerts. */
    public static function receive(array $payload, string $account): array
    {
        self::ensureSchema();
        $inbox = [];
        db()->beginTransaction();
        try {
            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    if ($account !== '' && ($value['metadata']['phone_number_id'] ?? '') !== $account) {
                        continue;
                    }
                    foreach ($value['statuses'] ?? [] as $receipt) {
                        $state = $receipt['status'] ?? '';
                        if (isset(self::STATES[$state]) && self::claim($receipt, $state)) {
                            self::reconcile($receipt['id']);
                        }
                    }
                    $names = [];
                    foreach ($value['contacts'] ?? [] as $contact) {
                        $names[$contact['wa_id'] ?? ''] = $contact['profile']['name'] ?? 'WhatsApp contact';
                    }
                    foreach ($value['messages'] ?? [] as $msg) {
                        $from = (string)($msg['from'] ?? '');
                        if (!$from || !self::claim($msg, 'received') || WhatsAppMessage::existsByMessageId($msg['id'])) {
                            continue;
                        }
                        $type = $msg['type'] ?? 'message';
                        $body = $msg['text']['body'] ?? $msg['button']['text']
                            ?? $msg['interactive']['button_reply']['title'] ?? $msg['interactive']['list_reply']['title']
                            ?? $msg[$type]['caption'] ?? "[$type]";
                        db()->insert('whatsapp_messages', [
                            'direction' => 'inbound', 'from_number' => $from,
                            'to_number' => $value['metadata']['display_phone_number'] ?? 'creatsify',
                            'message' => $body, 'message_id' => $msg['id'], 'status' => 'received',
                        ]);
                        $inbox[] = ['from' => $from, 'name' => $names[$from] ?? 'WhatsApp contact', 'message' => $body];
                    }
                }
            }
            db()->commit();
            return $inbox;
        } catch (\Throwable $error) {
            db()->rollback();
            throw $error;
        }
    }

    private static function claim(array $event, string $type): bool
    {
        $id = $event['id'] ?? '';
        if (!is_string($id) || $id === '' || strlen($id) > 150) return false;
        return db()->query('INSERT IGNORE INTO whatsapp_events (message_id,event_type,occurred_at) VALUES (?,?,?)',
            [$id, $type, date('Y-m-d H:i:s', (int)($event['timestamp'] ?? time()))])->rowCount() === 1;
    }
}
