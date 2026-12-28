<?php
use App\Models\ChatSession;
$this->layout('layouts/admin');
$mine = $active && (int)$active['owner_id']===auth_id();
$resolved = $active && $active['status']==='closed';
$states = ['assistant'=>'Fluffy','waiting'=>'Waiting','assigned'=>'Assigned','closed'=>'Resolved'];
?>
<link rel="stylesheet" href="<?= asset_v('css/conversations.css') ?>">
<header class="content-header conversation-title">
    <h1 class="page-title">Live chat</h1>
    <nav class="conversation-tabs" aria-label="Chat history">
        <button type="button" data-show-list>Threads</button>
        <a href="/admin/chat" aria-current="<?= $closed?'false':'page' ?>">Open</a>
        <a href="/admin/chat?view=closed" aria-current="<?= $closed?'page':'false' ?>">Resolved</a>
    </nav>
</header>
<div class="conversation-desk">
    <nav aria-label="Conversations" class="conversation-list">
        <?php $this->partial('partials/admin/thread-search'); ?>
        <?php if (!$sessions): ?><p>No <?= $closed?'resolved':'open' ?> conversations.</p><?php endif ?>
        <?php foreach ($sessions as $row):
            $state = ChatSession::state($row)['status'];
            $selected = $active && $active['id']===$row['id'];
            $minutes = $row['waiting_since'] ? max(0,(int)((time()-strtotime($row['waiting_since']))/60)) : 0; ?>
            <a aria-current="<?= $selected?'page':'false' ?>" href="/admin/chat?session_id=<?= (int)$row['id'] ?><?= $closed?'&amp;view=closed':'' ?>">
                <strong><?= e($row['visitor_name']) ?> #<?= (int)$row['id'] ?></strong>
                <span><?= e(mb_substr($row['last_message'],0,120)) ?></span>
                <small><?= e($row['owner'] ?: $states[$state]) ?>
                    <?= $state==='waiting' ? " · {$minutes} min" : '' ?>
                    <?= $row['unread_count']?' · '.(int)$row['unread_count'].' unread':'' ?>
                </small>
            </a>
        <?php endforeach ?>
    </nav>
    <?php if (!$active): ?>
        <section class="conversation-empty"><h2>Inbox clear</h2><p>New conversations appear after the first message.</p><a href="/admin/chat">Check for new chats</a></section>
    <?php else: ?>
        <section class="conversation-pane" data-chat="<?= (int)$active['id'] ?>" data-owner="<?= (int)$active['owner_id'] ?>"
            data-status="<?= e($active['status']) ?>" data-agent="<?= auth_id() ?>">
            <header>
                <div><h2><?= e($active['visitor_name']) ?> #<?= (int)$active['id'] ?></h2>
                    <small><?= e($states[ChatSession::state($active)['status']]) ?>
                    <?= $active['owner'] ? ' · '.e($active['owner']) : '' ?>
                    <?= $active['rating'] ? ' · Private rating '.(int)$active['rating'].'/5' : '' ?></small>
                </div>
                <?php if (!$resolved): ?>
                    <?php if (!$active['owner_id']): ?><button data-action="claim">Take chat</button><?php endif ?>
                    <?php if ($mine || ($active['owner_id'] && has_role('super_admin'))): ?><button data-action="release">Release</button><?php endif ?>
                    <?php if ($mine): ?><button data-action="close">Resolve</button><?php endif ?>
                <?php endif ?>
            </header>
            <?php $this->partial('partials/admin/transcript',['messages'=>$messages,'channel'=>'chat']); ?>
            <div class="conversation-feedback" role="status"></div>
            <?php if ($mine && !$resolved): ?>
                <form class="conversation-compose">
                    <div class="compose-tools">
                        <button type="button" data-draft="local">Suggest reply</button>
                    <?php if ($ai): ?><button type="button" data-draft="ai">AI rewrite</button><?php endif ?>
                    </div>
                    <div class="compose-line">
                        <textarea rows="1" dir="auto" required maxlength="2000" aria-label="Reply" placeholder="Write a reply…"></textarea>
                        <?php $this->partial('partials/admin/send-message',['label'=>'Send reply']); ?>
                    </div>
                </form>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>
<script defer src="<?= asset_v('js/inbox.js') ?>"></script>
<script defer src="<?= asset_v('js/conversations.js') ?>"></script>
