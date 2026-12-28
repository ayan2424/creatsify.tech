<?php
$this->layout('layouts/admin');
$prefill = (string)request()->get('msg','');
$templates = [
    'Inquiry received'=>'Thanks for reaching out to Creatsify. We received your brief and will follow up with the next steps.',
    'Quote sent'=>'Your Creatsify estimate is in your inbox. Please let us know if you have questions.',
    'Review request'=>'Your project is ready for review. Please reply with a convenient time for a walkthrough.',
];
?>
<link rel="stylesheet" href="<?= asset_v('css/conversations.css') ?>">
<header class="content-header">
    <h1 class="page-title">SMS inbox</h1>
    <nav class="conversation-tabs"><a href="/admin/sms?phone=">New message</a></nav>
</header>
<div class="conversation-desk">
    <nav class="conversation-list" aria-label="SMS threads">
        <?php if (!$conversations): ?><p>No messages yet.</p><?php endif ?>
        <?php foreach ($conversations as $thread): $number = $thread['phone_number']; ?>
            <a href="/admin/sms?phone=<?= rawurlencode($number) ?>" aria-current="<?= $selectedPhone===clean_phone_number($number,true)?'page':'false' ?>">
                <strong><?= e(format_phone_display($number)) ?></strong>
                <span><?= e($thread['message']) ?></span>
                <small><?= e(ucfirst($thread['status']).' · '.substr($thread['created_at'],0,16)) ?></small>
            </a>
        <?php endforeach ?>
    </nav>
    <section class="conversation-pane">
        <header><h2><?= $selectedPhone?e(format_phone_display($selectedPhone)):'New message' ?></h2>
            <small><?= $blocked?'Opted out':e(ucfirst(setting('sms_gateway','twilio'))) ?></small>
        </header>
        <div class="conversation-log" role="log" aria-label="Messages">
            <?php foreach ($messages as $row): ?>
                <article data-from="<?= $row['direction']==='outbound'?'admin':'visitor' ?>">
                    <small><?= e(ucfirst($row['status']).' · '.substr($row['created_at'],0,16)) ?></small>
                    <p><?= e($row['message']) ?></p>
                </article>
            <?php endforeach ?>
        </div>
        <?php if ($blocked): ?>
            <p class="conversation-feedback">This recipient opted out. They can text START to resume.</p>
        <?php else: ?>
            <form class="conversation-compose sms-compose" action="/admin/sms/send" method="post">
                <?= csrf_field() ?>
                <input type="tel" aria-label="Recipient" class="form-control" name="phone" placeholder="+923001234567" required value="<?= e($selectedPhone) ?>">
                <select class="form-control" aria-label="Insert template">
                    <option value="">Insert template</option>
                    <?php foreach ($templates as $label=>$value): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach ?>
                </select>
                <textarea aria-label="SMS message" required rows="3" name="message" maxlength="1600" placeholder="Write a message…"><?= e($prefill) ?></textarea>
                <output aria-live="polite"></output>
                <button type="submit">Send SMS</button>
            </form>
        <?php endif ?>
    </section>
</div>
<script src="<?= asset_v('js/sms.js') ?>" defer></script>
