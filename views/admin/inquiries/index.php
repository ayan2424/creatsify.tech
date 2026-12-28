<?php
/** @var Core\View $this */
$this->layout('layouts/admin', ['page_title' => 'Inquiries & Leads', 'meta_title' => 'Inquiries | Creatsify Admin']);
$activeStatus = $activeStatus ?? null;
$counts = $counts ?? ['all' => 0, 'new' => 0, 'in_discussion' => 0, 'converted' => 0, 'closed' => 0];
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Client Inquiries & Leads</h1>
        <p class="page-subtitle">Inbound consultation requests, enterprise quotations, and direct client leads.</p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <a href="<?= url('/admin/crm/clients') ?>" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 40px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            <span>Clients Pipeline</span>
        </a>
    </div>
</div>

<div class="card">
    <div class="crm-filter-bar">
        <div class="crm-filter-pills">
            <?php foreach (['all'=>'All','new'=>'New','in_discussion'=>'In discussion','converted'=>'Converted','closed'=>'Closed'] as $key=>$label):
                $query = array_filter(['status'=>$key==='all'?null:$key,'search'=>$search,'size'=>$pager->size]); ?>
                <a href="<?= e(url('/admin/inquiries?'.http_build_query($query))) ?>" class="crm-filter-pill <?= ($activeStatus ?: 'all')===$key?'active':'' ?>">
                    <?= e($label) ?> <span class="pill-count"><?= (int)$counts[$key] ?></span>
                </a>
            <?php endforeach ?>
        </div>
        <form class="crm-search-form" method="get">
            <input type="hidden" name="status" value="<?= e((string)$activeStatus) ?>">
            <input type="hidden" name="size" value="<?= $pager->size ?>">
            <input type="search" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Client, email or project" aria-label="Search inquiries">
            <button class="btn btn-secondary">Search</button>
            <?php if ($search || $activeStatus): ?><a href="<?= e(url('/admin/inquiries')) ?>">Reset</a><?php endif ?>
        </form>
    </div>

    <?php if (empty($inquiries)): ?>
        <div style="padding: 48px 20px; text-align: center; color: var(--muted);">
            <div style="margin-bottom: 12px; display: flex; justify-content: center;">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--muted); opacity: 0.6;"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
            </div>
            <div style="font-size: 15px; font-weight: 600; color: var(--text);">No inquiries found</div>
            <p style="font-size: 13px; margin-top: 4px;">There are no client inquiries matching this filter tab.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Project Focus</th>
                        <th>Direct Contact</th>
                        <th>Status</th>
                        <th>Received</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inquiries as $inq): ?>
                        <?php
                        $status = $inq['status'] ?? 'new';
                        $badgeStyle = match($status) {
                            'new' => 'background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);',
                            'in_discussion' => 'background: rgba(245, 158, 11, 0.12); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);',
                            'converted' => 'background: color-mix(in srgb,var(--accent) 12%,transparent); color: var(--accent); border: 1px solid color-mix(in srgb,var(--accent) 30%,transparent);',
                            'closed' => 'background: rgba(163,178,199,0.12); color: #A3B2C7; border: 1px solid rgba(163,178,199,0.2);',
                            default => 'background: var(--surface-hover); color: var(--muted); border: 1px solid var(--line);',
                        };
                        $phoneClean = clean_phone_number($inq['phone'] ?? '', false);
                        ?>
                        <tr>
                            <td>
                                <strong style="color:var(--text); font-size: 14px;"><?= e($inq['name']) ?></strong>
                                <div style="font-size:12px; color:var(--muted); margin-top: 2px;">
                                    <a href="mailto:<?= e($inq['email']) ?>" style="color: var(--muted); text-decoration: none;"><?= e($inq['email']) ?></a>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 13px; font-weight: 500; color: var(--text); background: var(--bg); padding: 4px 10px; border-radius: 6px; border: 1px solid var(--line);">
                                    <?= e($inq['project_type']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($phoneClean)): ?>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="font-size: 12.5px; color: var(--text); font-weight: 600;"><?= e(format_phone_display($inq['phone'])) ?></span>
                                        <a href="<?= url('/admin/whatsapp?phone=' . urlencode($phoneClean)) ?>" title="Open WhatsApp Desk" style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: rgba(37, 211, 102, 0.15); color: #25D366; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 700;">
                                            WA
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--muted); font-size: 12px;">Email only</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; <?= $badgeStyle ?>">
                                    <?php if ($status === 'new'): ?>
                                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; animation: pulse 1.8s infinite;"></span>
                                    <?php endif; ?>
                                    <?= e(str_replace('_', ' ', $status)) ?>
                                </span>
                            </td>
                            <td style="font-size:12px; color:var(--muted); white-space: nowrap;">
                                <?= date('M j, Y', strtotime($inq['created_at'])) ?>
                                <div style="font-size: 11px; color: var(--muted); opacity: 0.7;"><?= date('H:i', strtotime($inq['created_at'])) ?></div>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; gap: 8px; justify-content: flex-end; align-items: center;">
                                    <a href="<?= url('/admin/inquiries/' . $inq['id']) ?>" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 6px 12px;">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <span>Inspect</span>
                                    </a>
                                    <form action="<?= url('/admin/inquiries/' . $inq['id'] . '/delete') ?>" method="POST" onsubmit="return confirm('Delete this inquiry?');" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 5px; color: #ef4444; min-height: 36px; padding: 6px 12px;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php $this->partial('partials/admin/pagination', [
    'path'=>'/admin/inquiries', 'pager'=>$pager, 'filters'=>['status'=>$activeStatus,'search'=>$search],
]); ?>
