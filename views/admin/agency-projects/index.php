<?php
/** @var Core\View $this */
$this->layout('layouts/admin');
$statusLabels = [
    'planning' => 'Planning', 'active' => 'Active', 'on_hold' => 'On hold',
    'delivered' => 'Delivered', 'archived' => 'Archived',
];
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Delivery Workspace</h1>
        <p class="page-subtitle">Private project operations for your agency—separate from public products and client portals.</p>
    </div>
    <a href="<?= url('/admin/agency-projects/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; min-height: 40px;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span>Create Delivery Project</span>
    </a>
</div>

<?php $this->partial('partials/admin/metrics',['cards'=>[
    ['project','In delivery',$metrics['counts']['active'],'Active projects','/admin/agency-projects?status=active'],
    ['clock','Planning',$metrics['counts']['planning'],'Scope and staffing','/admin/agency-projects?status=planning'],
    ['tasks','Open tasks',$metrics['open_tasks'],$metrics['overdue_tasks'].' overdue'],
    ['done','Delivered',$metrics['counts']['delivered'],'Completed projects','/admin/agency-projects?status=delivered'],
]]); ?>

<div class="card">
    <div class="crm-filter-bar">
        <div class="crm-filter-pills">
            <a class="crm-filter-pill <?= empty($activeStatus) ? 'active' : '' ?>" href="<?= url('/admin/agency-projects') ?>">
                <span>All Projects</span>
                <span class="pill-count"><?= array_sum($metrics['counts']) ?></span>
            </a>
            <?php foreach ($statusLabels as $value => $label): ?>
                <a class="crm-filter-pill <?= $activeStatus === $value ? 'active' : '' ?>" href="<?= url('/admin/agency-projects?status=' . $value) ?>">
                    <span><?= e($label) ?></span>
                    <span class="pill-count"><?= (int)$metrics['counts'][$value] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <form action="<?= url('/admin/agency-projects') ?>" method="GET" class="crm-search-form">
            <?php if ($activeStatus): ?><input type="hidden" name="status" value="<?= e($activeStatus) ?>"><?php endif; ?>
            <input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search project or client...">
            <button class="btn btn-secondary" type="submit" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <span>Search</span>
            </button>
        </form>
    </div>

    <?php if (!$projects): ?>
        <div style="padding:52px 24px; text-align:center; color:var(--adm-muted);">
            <strong style="display:block; color:var(--adm-text); font-size:16px; margin-bottom:8px;">No delivery projects yet</strong>
            <span>Create one after a client accepts the scope; then add the delivery team, milestones, and tasks.</span>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Delivery project</th><th>Client</th><th>Team</th><th>Workload</th><th>Target</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($projects as $project): ?>
                    <tr>
                        <td><strong><?= e($project['title']) ?></strong><div style="font:11px monospace; color:var(--adm-muted); margin-top:4px;"><?= e($project['project_code']) ?> · <?= e($project['project_type']) ?></div></td>
                        <td><?= e($project['client_company'] ?: $project['client_name'] ?: 'Unlinked') ?></td>
                        <td><?= (int)$project['member_count'] ?> assigned</td>
                        <td><?= (int)$project['open_task_count'] ?> open task<?= (int)$project['open_task_count'] === 1 ? '' : 's' ?><div style="font-size:11px; color:var(--adm-muted); margin-top:3px;"><?= (int)$project['milestone_count'] ?> milestones</div></td>
                        <td style="white-space:nowrap;"><?= $project['target_date'] ? e(date('M j, Y', strtotime($project['target_date']))) : '—' ?></td>
                        <td><span style="display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; text-transform:uppercase; padding:3px 8px; border-radius:12px; background:color-mix(in srgb,var(--accent) 15%,transparent); color:var(--adm-accent); border:1px solid color-mix(in srgb,var(--accent) 30%,transparent);"><?= e($statusLabels[$project['status']] ?? $project['status']) ?></span></td>
                        <td style="text-align:right; white-space:nowrap;">
                            <a class="btn btn-secondary btn-sm" href="<?= url('/admin/agency-projects/' . $project['id']) ?>" style="display:inline-flex; align-items:center; gap:6px; min-height:36px; padding:6px 12px;">
                                <span>Open Workspace</span>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php $this->partial('partials/admin/pagination', [
    'path'=>'/admin/agency-projects', 'pager'=>$pager, 'filters'=>['status'=>$activeStatus,'search'=>$search],
]); ?>
