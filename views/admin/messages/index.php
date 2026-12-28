<?php
use App\Helpers\MessageChannel;
$this->layout('layouts/admin');
$wa = $channel==='whatsapp';
$title = $wa?'WhatsApp':'SMS';
$base = url('/admin/'.$channel);
$ready = MessageChannel::ready($channel);
$prefill = (string)request()->get('msg','');
$templates = $wa ? [
    'Welcome'=>'Assalam-o-Alaikum! Thanks for reaching out to Creatsify. What would you like to build?',
    'Discovery call'=>'Could we schedule a 15-minute call to discuss your project? Which day works best for you?',
    'Software demo'=>'Here is our software catalog. Let me know which product you would like to see in action. https://creatsify.tech/software',
    'Proposal sent'=>'Our proposal and milestone breakdown are in your inbox. Please let us know if you have any questions.',
] : [
    'Inquiry received'=>'Thanks for reaching out to Creatsify. We received your brief and will follow up with the next steps.',
    'Quote sent'=>'Your Creatsify estimate is in your inbox. Please let us know if you have questions.',
    'Review request'=>'Your project is ready for review. Please reply with a convenient time for a walkthrough.',
];
?>
<link rel="stylesheet" href="<?= asset_v('css/conversations.css') ?>">
<header class="content-header conversation-title">
    <h1 class="page-title"><?= $title ?> inbox</h1>
    <nav class="conversation-tabs" aria-label="Inbox actions">
        <button type="button" data-show-list>Threads</button>
        <a href="<?= e($base) ?>?phone=">New message</a>
    </nav>
</header>
<div class="conversation-desk" data-channel="<?= $channel ?>">
    <nav class="conversation-list" aria-label="<?= $title ?> threads">
        <?php $this->partial('partials/admin/thread-search'); ?>
        <?php if (!$conversations): ?><p>No messages yet.</p><?php endif ?>
        <?php foreach ($conversations as $thread):
            $number = clean_phone_number($thread[$wa?'contact_phone':'phone_number'],true);
            $time = strtotime($thread['created_at']);
        ?>
            <a href="<?= e($base) ?>?phone=<?= rawurlencode($number) ?>" aria-current="<?= $selectedPhone===$number?'page':'false' ?>">
                <strong><?= e($number) ?></strong>
                <span><?= e(mb_substr($thread['message'],0,120)) ?></span>
                <small><?= e(MessageChannel::label($thread['status'])) ?> · <?= date('Y-m-d',$time)===date('Y-m-d')?date('H:i',$time):date('j M',$time) ?></small>
            </a>
        <?php endforeach ?>
    </nav>
    <section class="conversation-pane">
        <header>
            <div><h2><?= $selectedPhone?e($selectedPhone):'New message' ?></h2>
                <small><?= $blocked?'Opted out':($ready?($wa?'WhatsApp Business':e(ucfirst(setting('sms_gateway','twilio')))):'Sending unavailable') ?></small>
            </div>
            <?php if ($wa && $selectedPhone): ?>
                <a class="conversation-link" href="https://wa.me/<?= e(clean_phone_number($selectedPhone)) ?>" target="_blank" rel="noopener noreferrer">
                    Open WhatsApp<svg class="desk-external" aria-hidden="true" viewBox="0 0 16 16"><path d="M3 13 13 3M4 3h9v9"/></svg>
                </a>
            <?php endif ?>
        </header>
        <?php if (!$ready && !$blocked): ?>
            <div class="channel-note">
                <?= function_exists('curl_init')?'Complete the sender settings to enable delivery.':'PHP cURL is required to send messages.' ?>
                <?php if (has_role('super_admin')): ?><a href="/admin/settings?tab=<?= $channel ?>">Settings</a><?php endif ?>
            </div>
        <?php endif ?>
        <?php $this->partial('partials/admin/transcript',compact('channel','messages')); ?>
        <?php if ($blocked): ?>
            <p class="conversation-feedback">This recipient opted out. They can text START to resume.</p>
        <?php else: ?>
            <form class="conversation-compose <?= $wa?'wa':'sms' ?>-compose" action="<?= e($base) ?>/send" method="post">
                <?= csrf_field() ?>
                <div class="compose-tools">
                    <?php if (!$selectedPhone): ?>
                        <input type="tel" aria-label="Recipient" class="form-control" name="phone" placeholder="Phone with country code" required>
                    <?php else: ?>
                        <input type="hidden" name="phone" value="<?= e($selectedPhone) ?>">
                    <?php endif ?>
                    <select class="form-control" aria-label="Insert template">
                        <option value="">Insert template</option>
                        <?php foreach ($templates as $label=>$value): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach ?>
                    </select>
                    <output aria-live="polite"></output>
                </div>
                <div class="compose-line">
                    <textarea dir="auto" aria-label="<?= $title ?> message" required rows="1" name="message" maxlength="<?= $wa?4096:1600 ?>" placeholder="Write a message…"><?= e($prefill) ?></textarea>
                    <?php $this->partial('partials/admin/send-message',['label'=>'Send '.$title,'disabled'=>!$ready]); ?>
                </div>
            </form>
        <?php endif ?>
    </section>
</div>
<?php if (!$wa): ?><script src="<?= asset_v('js/sms.js') ?>" defer></script><?php endif ?>
<script src="<?= asset_v('js/inbox.js') ?>" defer></script>
