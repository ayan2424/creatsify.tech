<?php
use App\Helpers\MessageChannel;
$date = '';
?>
<div class="conversation-log" role="log" aria-label="Messages" tabindex="0">
    <?php if (!$messages): ?>
        <div class="conversation-empty">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H9l-6 4V5a1 1 0 0 1 1-1z M8 9h8m-8 4h5"/></svg>
            <h3>Start a conversation</h3><p>Write a message or choose a template below.</p>
        </div>
    <?php endif ?>
    <?php foreach ($messages as $row):
        $stamp = strtotime($row['created_at']);
        $day = date('Y-m-d',$stamp);
        $from = $row['sender_type'] ?? ($row['direction']==='outbound'?'admin':'visitor');
        $status = $row['status'] ?? '';
        $failed = in_array($status,['failed','credentials_missing','unknown','undelivered','canceled'],true);
        $text = (string)$row['message'];
        if ($from==='bot') $text = str_replace('**','',$text);
        if ($from==='admin' && $channel==='whatsapp') {
            $text = preg_replace('/\*([^*\n]{1,80})\*/u','$1',$text);
        }
        if ($day!==$date): $date=$day; ?>
            <time class="conversation-day" datetime="<?= e($date) ?>"><?= $day===date('Y-m-d')?'Today':e(date('j M Y',$stamp)) ?></time>
        <?php endif ?>
        <article data-from="<?= e($from) ?>" data-id="<?= (int)$row['id'] ?>">
            <p dir="auto"><?= e($text) ?></p>
            <small <?= $failed?'class="delivery-warning"':'' ?>>
                <?= e($row['sender_name'] ?? MessageChannel::label($status)) ?> · <?= date('H:i',$stamp) ?>
                <?php if ($from==='admin' && in_array($status,['read','delivered','sent'],true)): ?>
                    <svg class="receipt <?= $status==='read'?'is-read':'' ?>" aria-hidden="true" viewBox="0 0 21 14">
                        <path d="M1 7l4 4L14 2<?= $status!=='sent'?' M8 9l2 2 9-9':'' ?>"/>
                    </svg>
                <?php endif ?>
            </small>
        </article>
    <?php endforeach ?>
</div>
