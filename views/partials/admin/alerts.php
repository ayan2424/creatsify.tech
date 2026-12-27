<?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $tone): ?>
    <?php if ($message = flash($key)): ?>
        <div class="alert alert-<?= $tone ?>" role="<?= $key === 'error' ? 'alert' : 'status' ?>">
            <div class="alert-content"><?= e($message) ?></div>
            <button type="button" class="alert-dismiss-btn" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
