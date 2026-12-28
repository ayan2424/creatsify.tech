<?php $this->layout('layouts/admin'); ?>
<header class="content-header">
    <div><h1 class="page-title">Homepage editor</h1>
    <p class="page-subtitle">Drag sections or use the arrow buttons. Blank text uses the original design.</p></div>
    <form method="get" class="desk-actions">
        <select class="form-control" name="revision" aria-label="Load revision">
            <option value="0">Current homepage</option>
            <?php foreach ($history as $item): ?>
                <option value="<?= (int)$item['id'] ?>" <?= $revision === (int)$item['id'] ? 'selected':'' ?>>
                    <?= e('#'.$item['id'].' · '.$item['kind'].' · '.$item['created_at']) ?>
                </option>
            <?php endforeach ?>
        </select>
        <button class="btn btn-secondary">Load version</button>
    </form>
</header>
<form method="post" action="<?= e(url('/admin/sections')) ?>" id="homeEditor">
    <?= csrf_field() ?>
    <input type="hidden" name="version" value="<?= (int)($history[0]['id'] ?? 0) ?>">
    <div class="desk-actions">
        <button class="btn btn-secondary" name="intent" value="draft">Save draft</button>
        <button class="btn btn-secondary" type="button" data-preview="390">Mobile preview</button>
        <button class="btn btn-secondary" type="button" data-preview="1280">Desktop preview</button>
        <button class="btn btn-primary" name="intent" value="publish">Publish layout</button>
    </div>
    <p role="status" id="moveStatus"></p>
    <div class="desk-block" id="blockOrder">
    <?php foreach ($rows as $row):
        $key = $row['key'];
        $label = App\Models\HomeLayout::BLOCKS[$key] ?? null;
        if (!$label) continue;
        $fixed = in_array($key,['hero','contact'],true); ?>
        <div class="editor-row" data-key="<?= e($key) ?>">
            <div class="desk-actions">
                <label><input type="checkbox" name="blocks[<?= e($key) ?>][active]" value="1" <?= $row['active']?'checked':'' ?>> <?= e($label) ?></label>
                <?php if (!$fixed): ?>
                    <span draggable="true" class="editor-grip">Move</span>
                    <?php foreach ([-1=>'Up',1=>'Down'] as $by=>$direction): ?>
                        <button type="button" data-move="<?= $by ?>" class="btn btn-secondary" aria-label="<?= e($label.' '.$direction) ?>"><?= $direction ?></button>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
            <input type="hidden" name="blocks[<?= e($key) ?>][key]" value="<?= e($key) ?>">
            <?php if ($key !== 'marquee_tech'): ?>
                <input class="form-control" name="blocks[<?= e($key) ?>][title]" maxlength="64" value="<?= e($row['title']) ?>" placeholder="Heading" aria-label="<?= e($label) ?> heading">
                <?php if ($key !== 'reviews'): ?>
                    <input class="form-control" name="blocks[<?= e($key) ?>][subtitle]" maxlength="180" value="<?= e($row['subtitle']) ?>" placeholder="Description" aria-label="<?= e($label) ?> description">
                <?php endif ?>
            <?php endif ?>
        </div>
    <?php endforeach ?>
    </div>
</form>
<dialog id="homePreview" aria-label="Homepage preview">
    <form method="dialog"><button class="btn btn-secondary">Close preview</button></form>
    <iframe title="Unpublished homepage" data-home="<?= e(url('/')) ?>" sandbox="allow-scripts allow-same-origin"></iframe>
</dialog>
<script src="<?= asset_v('js/home-editor.js') ?>" defer></script>
