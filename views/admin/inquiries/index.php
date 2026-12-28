<?php
use App\Models\Inquiry;
$this->layout('layouts/admin');
$archive = isset($filters['archive']);
$root = '/admin/inquiries';
$statusOptions = [''=>'All stages']+Inquiry::STATES;
$ownerOptions = [''=>'All owners','unassigned'=>'Unassigned']+$owners;
?>
<link rel="stylesheet" href="<?= asset_v('css/leads.css') ?>">
<section class="lead-desk">
    <header class="content-header">
        <h1 class="page-title"><?= $archive?'Archived inquiries':'Inquiries' ?></h1>
        <div class="lead-tools">
            <a href="<?= $archive?$root:$root.'?archive=1' ?>" class="btn btn-secondary"><?= $archive?'Back to inbox':'Archive' ?></a>
            <a href="<?= e($root.'/export?'.$context) ?>" class="btn btn-secondary">Export CSV</a>
            <a href="/admin/crm/clients" class="btn btn-primary">Clients</a>
        </div>
    </header>
    <form method="get" class="lead-filter" data-views="<?= auth_id() ?>">
        <?php if ($archive): ?><input type="hidden" name="archive" value="1"><?php endif ?>
        <input type="hidden" name="size" value="<?= $pager->size ?>">
        <label>Search<input type="search" class="form-control" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Client, email or project"></label>
        <?php foreach (['status'=>$statusOptions,'owner'=>$ownerOptions] as $key=>$choices): ?>
            <label><?= $key==='status'?'Stage':'Owner' ?>
                <select name="<?= $key ?>" class="form-control">
                    <?php foreach ($choices as $value=>$label): ?>
                        <option value="<?= e((string)$value) ?>" <?= ($filters[$key] ?? '')===(string)$value?'selected':'' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endforeach ?>
        <button class="btn btn-primary">Apply</button>
        <a href="<?= $archive?$root.'?archive=1':$root ?>">Reset</a>
    </form>
    <div class="lead-tools lead-views">
        <button type="button" data-save-view>Save stage and owner</button>
        <span role="status"></span>
    </div>
    <?php if (!$inquiries): ?>
        <div class="lead-empty">
            <h2>No matching inquiries</h2>
            <a href="<?= $root ?>">View all inquiries</a>
        </div>
    <?php else: ?>
        <?php if (!$archive): ?>
            <form id="lead-assign" class="lead-tools" action="<?= e($root.'/assign?'.$context) ?>" method="post">
                <?= csrf_field() ?>
                <label><input type="checkbox" data-all> Select page</label>
                <output aria-live="polite">0 selected</output>
                <select class="form-control" name="target" required aria-label="Assign owner">
                    <option value="">Choose owner</option>
                    <option value="0">Unassign</option>
                    <?php foreach ($owners as $id=>$owner): ?><option value="<?= (int)$id ?>"><?= e($owner) ?></option><?php endforeach ?>
                </select>
                <button type="submit" class="btn btn-secondary">Assign</button>
            </form>
        <?php endif ?>
        <div class="lead-row lead-head" aria-hidden="true">
            <span>Contact</span><span>Project</span><span>Stage and owner</span><span>Received</span><span>Actions</span>
        </div>
        <?php foreach ($inquiries as $row):
            $id = (int)$row['id'];
            $phone = clean_phone_number($row['phone'] ?? '');
            $detail = $root.'/'.$id.'?'.$context;
            $action = $archive?'restore':'delete';
        ?>
            <article class="lead-row">
                <div class="lead-contact">
                    <?php if (!$archive): ?>
                        <input form="lead-assign" type="checkbox" name="selected[<?= $id ?>]" value="<?= (int)$row['revision'] ?>"
                            aria-label="Select inquiry <?= $id ?>">
                    <?php endif ?>
                    <div>
                        <?php if ($archive): ?><strong><?= e($row['name']) ?></strong>
                        <?php else: ?><a href="<?= e($detail) ?>"><strong><?= e($row['name']) ?></strong></a><?php endif ?>
                        <small><?= e($row['email']) ?></small>
                    </div>
                </div>
                <div><?= e($row['project_type'] ?: 'General') ?><small><?= e($row['company'] ?? '') ?></small></div>
                <div><?= e(Inquiry::STATES[$row['status']] ?? 'New') ?><small><?= e($owners[$row['owner_id']] ?? ($row['owner_id']?'Inactive owner':'Unassigned')) ?></small></div>
                <time><?= date('j M Y',strtotime($row['created_at'])) ?></time>
                <div class="lead-tools">
                    <?php if (!$archive && $phone): ?><a href="/admin/whatsapp?phone=<?= rawurlencode($phone) ?>">WhatsApp</a><?php endif ?>
                    <form method="post" action="<?= e($root.'/'.$id.'/'.$action.'?'.$context) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
                        <button type="submit"><?= $archive?'Restore':'Archive' ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach ?>
    <?php endif ?>
</section>
<?php $this->partial('partials/admin/pagination',['path'=>$root,'pager'=>$pager,'filters'=>$filters]); ?>
<script src="<?= asset_v('js/leads.js') ?>" defer></script>
