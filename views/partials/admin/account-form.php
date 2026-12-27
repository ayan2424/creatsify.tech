<?php
$editing = $account !== null;
$destination = '/admin/users' . ($editing ? '/' . (int)$account['id'] : '');
?>
<div class="account-editor">
    <a class="desk-link" href="<?= url('/admin/users') ?>">← Team accounts</a>
    <h1 class="page-title"><?= $editing ? 'Edit account' : 'Create account' ?></h1>
    <form action="<?= url($destination) ?>" method="post" class="card">
        <?= csrf_field() ?>
        <fieldset>
            <legend>Contact details</legend>
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Full name</label>
                    <input id="name" name="name" class="form-control" value="<?= e($account['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input id="email" name="email" class="form-control" type="email" value="<?= e($account['email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="phone">Phone or WhatsApp (optional)</label>
                <input id="phone" name="phone" class="form-control" type="tel" value="<?= e($account['phone'] ?? '') ?>">
            </div>
        </fieldset>
        <fieldset>
            <legend>Workspace access</legend>
            <div class="form-row">
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" class="form-control" required>
                        <?php if (!$editing): ?><option value="">Choose a role</option><?php endif; ?>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= e($role['slug']) ?>" <?= ($account['role'] ?? '') === $role['slug'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($editing): ?>
                    <div class="form-group">
                        <label for="status">Account status</label>
                        <select id="status" name="status" class="form-control">
                            <?php foreach (['active','inactive','suspended'] as $status): ?>
                                <option value="<?= $status ?>" <?= $account['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <?php $this->partial('partials/admin/password', [
                'passwordLabel' => $editing ? 'New password' : 'Password', 'signIn' => false, 'optional' => $editing,
            ]); ?>
        </fieldset>
        <div class="desk-actions">
            <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create account' ?></button>
            <a href="<?= url('/admin/users') ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
